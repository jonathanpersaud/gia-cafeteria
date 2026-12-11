<?php

namespace App\Http\Controllers\Counter;

use App\Enums\LedgerType;
use App\Exceptions\LedgerException;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Counter;
use App\Models\LedgerEntry;
use App\Models\QuickSaleItem;
use App\Models\Student;
use App\Models\VoidRequest;
use App\Services\LedgerService;
use App\Services\ParentNotifier;
use App\Support\CounterCart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The counter screen: scan or search a student, add quick-sale items (for
 * siblings too), confirm once. The open sale lives in the session.
 */
class CounterController extends Controller
{
    public function show(Request $request): View
    {
        $cart = CounterCart::fromSession($request);
        $students = $cart->students();
        $active = $students->firstWhere('id', $cart->activeId);
        $results = collect();

        if ($request->filled('q') && ! $active) {
            $results = Student::active()->search($request->string('q'))
                ->with('family')->orderBy('last_name')->orderBy('first_name')->limit(20)->get();
        }

        $family = $active?->family()->with(['students' => fn ($q) => $q->active()->orderBy('first_name')])->first();

        return view('counter.show', [
            'cart' => $cart,
            'students' => $students,
            'active' => $active,
            'family' => $family,
            'results' => $results,
            'items' => QuickSaleItem::where('vendor_id', $request->user()->vendor_id)
                ->where('is_active', true)->orderBy('sort_order')->get(),
            'lastSale' => $request->session()->get('counter.last_sale'),
            'recent' => $active ? $active->ledgerEntries()->latest('id')->limit(5)->get() : collect(),
            'shift' => LedgerEntry::where('user_id', $request->user()->id)->where('type', LedgerType::Sale)
                ->where('created_at', '>=', now()->startOfDay())->selectRaw('count(*) as n, coalesce(-sum(amount), 0) as total')->first(),
        ]);
    }

    /** Scan a badge or pick a search result: starts a new sale for that student. */
    public function start(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required_without:student_id', 'nullable', 'string', 'max:64'],
            'student_id' => ['nullable', 'integer']]);

        $student = $request->filled('student_id')
            ? Student::active()->find($request->integer('student_id'))
            : Student::active()->where('student_code', trim((string) $request->input('code')))->first();

        if (! $student) {
            $term = trim((string) $request->input('code'));

            return redirect()->route('counter.home', ['q' => $term])
                ->with('status', "No badge matches \"{$term}\". Showing name search instead.");
        }

        CounterCart::fromSession($request)->reset()->select($student->id)->save($request);
        $request->session()->forget('counter.last_sale');

        return redirect()->route('counter.home');
    }

    /** Tap a sibling's name: adds them to the sale or switches to them. */
    public function select(Request $request): RedirectResponse
    {
        $cart = CounterCart::fromSession($request);
        $current = Student::find($cart->activeId);
        $sibling = Student::active()->find($request->integer('student_id'));

        abort_unless($current && $sibling && $sibling->family_id === $current->family_id, 422);

        $cart->select($sibling->id)->save($request);

        return redirect()->route('counter.home');
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['nullable', 'integer'],
            'amount' => ['required_without:item_id', 'nullable', 'integer', 'min:1', 'max:100000'],
            'label' => ['nullable', 'string', 'max:40'],
        ]);

        $cart = CounterCart::fromSession($request);
        abort_unless($cart->activeId, 422);

        if (! empty($data['item_id'])) {
            $item = QuickSaleItem::where('vendor_id', $request->user()->vendor_id)->findOrFail($data['item_id']);
            $cart->add($item->label, $item->price);
        } else {
            $cart->add(trim($data['label'] ?? '') ?: 'Other', (int) $data['amount']);
        }

        $cart->save($request);

        return redirect()->route('counter.home');
    }

    public function remove(Request $request): RedirectResponse
    {
        $request->validate(['student_id' => ['required', 'integer'], 'index' => ['required', 'integer', 'min:0']]);

        CounterCart::fromSession($request)
            ->remove($request->integer('student_id'), $request->integer('index'))
            ->save($request);

        return redirect()->route('counter.home');
    }

    public function confirm(Request $request, LedgerService $ledger, ParentNotifier $notifier): RedirectResponse
    {
        $cart = CounterCart::fromSession($request);
        $before = $cart->students()->pluck('balance', 'id');

        try {
            $entries = $ledger->sell($cart->lines(), $request->user(), $this->counterId($request));
        } catch (LedgerException $e) {
            return redirect()->route('counter.home')->withErrors(['sale' => $e->getMessage()]);
        }

        $summary = [];

        foreach ($entries->groupBy('student_id') as $studentId => $rows) {
            $student = Student::with('family')->find($studentId);
            $notifier->balanceAlerts($student, (int) $before[$studentId]);
            $summary[] = [
                'name' => $student->first_name,
                'total' => -(int) $rows->sum('amount'),
                'balance' => $student->balance,
            ];
        }

        $request->session()->put('counter.last_sale', [
            'children' => $summary,
            'student_ids' => array_keys($cart->items),
            'active_id' => $cart->activeId,
        ]);

        $cart->reset()->save($request);

        return redirect()->route('counter.home');
    }

    /** After a sale: keep the same student (and served siblings) with an empty order. */
    public function same(Request $request): RedirectResponse
    {
        $last = $request->session()->pull('counter.last_sale');
        $cart = CounterCart::fromSession($request)->reset();

        foreach ($last['student_ids'] ?? [] as $id) {
            $cart->select((int) $id);
        }

        if (! empty($last['active_id'])) {
            $cart->select((int) $last['active_id']);
        }

        $cart->save($request);

        return redirect()->route('counter.home');
    }

    public function next(Request $request): RedirectResponse
    {
        $request->session()->forget('counter.last_sale');
        CounterCart::fromSession($request)->reset()->save($request);

        return redirect()->route('counter.home');
    }

    /** Today's sales rung up by this staff member, newest first, for void requests. */
    public function recent(Request $request): View
    {
        $sales = LedgerEntry::with(['student', 'voidRequest'])
            ->where('user_id', $request->user()->id)
            ->where('type', LedgerType::Sale)
            ->where('created_at', '>=', now(config('app.timezone'))->startOfDay()->utc())
            ->latest('id')->limit(50)->get();

        return view('counter.recent', ['sales' => $sales]);
    }

    public function requestVoid(Request $request, LedgerEntry $entry): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        abort_unless($entry->user_id === $request->user()->id && $entry->type === LedgerType::Sale, 403);

        if ($entry->voidRequest()->exists()) {
            return back()->withErrors(['void' => 'A void has already been requested for this sale.']);
        }

        $void = VoidRequest::create([
            'ledger_entry_id' => $entry->id,
            'vendor_id' => $entry->vendor_id,
            'requested_by' => $request->user()->id,
            'reason' => $data['reason'],
        ]);
        AuditLog::record('void.requested', $void);

        return back()->with('status', 'Void requested. The manager will approve it.');
    }

    private function counterId(Request $request): ?int
    {
        return Counter::where('vendor_id', $request->user()->vendor_id)
            ->where('is_active', true)->orderBy('id')->value('id');
    }
}
