@extends('layouts.app')
@section('title', 'Counter')
@section('compact', '1')
@section('content')
    @error('sale')<p class="notice err">{{ $message }}</p>@enderror
    <div class="pos">
        <div>
            <div class="card">
                <div class="row" style="justify-content:space-between">
                    <label class="f" for="scan">Scan badge</label>
                    <span class="small muted">My shift: {{ $shift->n }} {{ Str::plural('sale', $shift->n) }} · @money($shift->total)</span>
                </div>
                <form method="POST" action="{{ route('counter.start') }}" class="scan" style="margin-top:6px">
                    @csrf
                    <input class="i" id="scan" name="code" autocomplete="off" value="{{ $active ? '' : request('q') }}" placeholder="Scan badge, or type an ID or name" aria-label="Scan badge, or type a student ID or name" @if (! $lastSale) autofocus @endif>
                    <button class="btn pri" type="submit">Go</button>
                </form>
                @if (request()->filled('q') && ! $active)
                    <div class="list" style="margin-top:8px;max-height:240px;overflow:auto">
                        @forelse ($results as $r)
                            <form method="POST" action="{{ route('counter.start') }}">
                                @csrf
                                <input type="hidden" name="student_id" value="{{ $r->id }}">
                                <button type="submit" class="mi" style="width:100%;text-align:left;display:flex;justify-content:space-between;gap:8px;padding:10px;border:0;border-bottom:1px solid var(--line);background:none">
                                    <span><b>{{ $r->full_name }}</b> <span class="muted small">{{ $r->class_name }} · {{ $r->student_code }}</span></span>
                                    <span class="tag">{{ $r->family->code }}</span>
                                </button>
                            </form>
                        @empty
                            <p class="muted small">No active students match "{{ request('q') }}".</p>
                        @endforelse
                    </div>
                @endif
            </div>

            <div class="card" style="margin-top:16px">
                @if (! $active)
                    <p class="muted" style="text-align:center;padding:40px 0">Scan a badge or search to start a sale.</p>
                @else
                    <div class="stu">
                        <x-initials :student="$active" />
                        <div>
                            <h2 style="font-size:24px">{{ $active->full_name }}</h2>
                            <p class="muted" style="margin:4px 0">{{ $active->class_name }} · {{ $active->student_code }} · <button type="button" class="link" data-open="famModal">Family details</button></p>
                            <div class="bal {{ $active->balance < 0 ? 'neg' : '' }}">@money($active->balance)</div>
                        </div>
                    </div>
                    <div class="grid" style="margin-top:14px;gap:8px">
                        {{-- Counter staff only need to know there is an allergy; details stay with the clinic. --}}
                        @if ($active->allergies)<p class="band b-all" style="margin:0;font-size:18px;letter-spacing:.06em;text-align:center"><b>ALLERGY</b></p>@endif
                        @if ($active->food_preference)<p class="band b-pref" style="margin:0"><b>Preference:</b> {{ $active->food_preference }}</p>@endif
                        @if ($active->isOnHold())<p class="band b-hold" style="margin:0"><b>On hold:</b> {{ $active->hold_reason }}. No sales until the manager releases it.</p>@endif
                    </div>
                    @php($siblings = $family->students->reject(fn ($s) => $s->is($active)))
                    <div class="row" style="margin-top:10px;border-top:1px solid var(--line);padding-top:10px;justify-content:space-between">
                        <div class="row" style="gap:8px">
                            <b>{{ $family->code }}</b>
                            @forelse ($siblings as $sib)
                                <form method="POST" action="{{ route('counter.select') }}" class="inline">
                                    @csrf
                                    <input type="hidden" name="student_id" value="{{ $sib->id }}">
                                    <button type="submit" class="chip sib" aria-pressed="{{ array_key_exists($sib->id, $cart->items) ? 'true' : 'false' }}" aria-label="Add sibling {{ $sib->first_name }} to this sale">+ {{ $sib->first_name }}</button>
                                </form>
                            @empty
                                <span class="small muted">No siblings</span>
                            @endforelse
                        </div>
                    </div>
                    @if ($recent->isNotEmpty())
                        <div class="counter-recent"><h3 style="margin-top:12px">Recent</h3>
                        <table><tbody>
                            @foreach ($recent->take(3) as $e)
                                <tr><td class="small">{{ $e->created_at->format('j M g:i A') }}</td><td class="small">{{ $e->activityLabel() }}</td><td class="num small {{ $e->amount > 0 ? 'posv' : '' }}">@money(abs($e->amount))</td></tr>
                            @endforeach
                        </tbody></table></div>
                    @endif
                @endif
            </div>
            <div class="card order-card" style="margin-top:12px">
                <h3>Order</h3>
                <div class="cart-area">
                @if ($cart->total() > 0)
                    <ul class="cart">
                        @foreach ($students as $s)
                            @php($lines = $cart->items[$s->id] ?? [])
                            @continue(empty($lines))
                            @foreach ($lines as $i => $line)
                                <li><span><b>{{ $s->first_name }}</b> · {{ $line['item'] }}</span><span class="row" style="flex-wrap:nowrap"><b class="num">@money($line['amount'])</b>
                                    <form method="POST" action="{{ route('counter.remove') }}" class="inline">@csrf
                                        <input type="hidden" name="student_id" value="{{ $s->id }}"><input type="hidden" name="index" value="{{ $i }}">
                                        <button type="submit" class="btn ghost" style="min-height:44px;min-width:44px" aria-label="Remove {{ $line['item'] }} for {{ $s->first_name }}">✕</button>
                                    </form></span></li>
                            @endforeach
                            @php($after = $s->balance - $cart->subtotal($s->id))
                            @if ($after < 0)<li class="band b-all" style="margin:4px 0;display:block">{{ $s->first_name }} will go to @money($after). Sale allowed; parent will be notified.</li>@endif
                        @endforeach
                    </ul>
                @else
                    <p class="muted small" style="margin:6px 0 0">{{ $active ? 'Tap a quick-sale button or enter an amount.' : 'No items yet.' }}</p>
                @endif
                @if ($students->count() > 1 && $cart->total() === 0)<p class="small muted" style="margin:6px 0 0">Serving {{ $students->pluck('first_name')->implode(', ') }}</p>@endif
                </div>
                <div class="row" style="margin-top:12px;flex-wrap:nowrap">
                @if ($active)
                    <form method="POST" action="{{ route('counter.next') }}" style="flex:none">@csrf<button type="submit" class="btn" style="min-height:56px">Cancel</button></form>
                @endif
                <form method="POST" action="{{ route('counter.confirm') }}" style="flex:1">
                    @csrf
                    <button type="submit" class="btn pri confirm" @disabled($cart->total() === 0)>
                        {{ $cart->total() ? 'Confirm '.\App\Support\Money::format($cart->total()).($cart->childCount() > 1 ? ' · '.$cart->childCount().' children' : '') : 'Confirm sale' }}
                    </button>
                </form>
                </div>
            </div>
        </div>

        <div>
            <div class="card sale-card">
                <h3>Quick sale</h3>
                <div class="qgrid" style="margin-top:10px">
                    @foreach ($items as $item)
                        <form method="POST" action="{{ route('counter.add') }}">
                            @csrf
                            <input type="hidden" name="item_id" value="{{ $item->id }}">
                            <button type="submit" class="qbtn" style="width:100%" @disabled(! $active || $active->isOnHold())>{{ $item->label }}<small>@money($item->price)</small></button>
                        </form>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('counter.add') }}" id="customForm">
                    @csrf
                    <div class="row" style="justify-content:space-between;margin:12px 0 8px;flex-wrap:nowrap">
                        <h3>Custom amount</h3>
                        <span class="row" style="flex-wrap:nowrap">
                            <output class="num" id="customOut" style="font-size:24px;font-weight:800">G$0</output>
                            <button type="submit" class="btn pri" id="customAdd" hidden>Add</button>
                        </span>
                    </div>
                    <input type="hidden" name="amount" id="customAmount">
                    <input type="hidden" name="label" value="Custom">
                    <div class="keys">
                        @foreach (['7', '8', '9', '⌫', '4', '5', '6', '00', '1', '2', '3', '0'] as $k)
                            <button type="button" data-key="{{ $k }}" aria-label="{{ $k === '⌫' ? 'Delete' : $k }}" @disabled(! $active || $active->isOnHold())>{{ $k }}</button>
                        @endforeach
                    </div>
                </form>

            </div>
        </div>
    </div>

    @if ($active && $family)
        <div class="modalw" id="famModal" hidden role="dialog" aria-modal="true" aria-labelledby="famTitle">
            <div class="modal">
                <h2 id="famTitle">Family {{ $family->code }}</h2>
                <p class="muted small">{{ $family->guardians->pluck('name')->implode(', ') }}</p>
                <table style="margin-top:10px"><thead><tr><th>Child</th><th>Class</th><th>Allergies / preferences</th><th class="num">Balance</th></tr></thead><tbody>
                    @foreach ($family->students as $kid)
                        <tr><td><b>{{ $kid->full_name }}</b></td><td>{{ $kid->class_name }}</td>
                            <td class="small">@if ($kid->allergies)<span class="pill p-bad">Allergy</span> @endif{{ $kid->food_preference ?: ($kid->allergies ? '' : '—') }}</td>
                            <td class="num {{ $kid->balance < 0 ? 'neg' : '' }}">@money($kid->balance)</td></tr>
                    @endforeach
                </tbody></table>
                <div class="row" style="justify-content:flex-end;margin-top:14px"><button type="button" class="btn pri" data-close>Close</button></div>
            </div>
        </div>
    @endif

    @if ($lastSale)
        <div class="success" role="dialog" aria-modal="true" aria-labelledby="saleDone">
            <div class="card">
                <div class="tick" aria-hidden="true" style="color:#fff;font-size:32px;font-weight:800">✓</div>
                <h2 id="saleDone">Sale complete</h2>
                <table style="margin-top:10px"><tbody>
                    @foreach ($lastSale['children'] as $c)
                        <tr><td>{{ $c['name'] }}</td><td class="num">@money($c['total'])</td>
                            <td class="num {{ $c['balance'] < 0 ? 'neg' : '' }}">New balance @money($c['balance'])</td></tr>
                    @endforeach
                </tbody></table>
                <div class="row" style="justify-content:center;gap:8px;margin-top:16px">
                    <form method="POST" action="{{ route('counter.same') }}">@csrf<button type="submit" class="btn">{{ count($lastSale['student_ids']) > 1 ? 'Same students' : 'Same student / sibling' }}</button></form>
                    <form method="POST" action="{{ route('counter.next') }}">@csrf<button type="submit" class="btn pri" autofocus>Next student</button></form>
                </div>
            </div>
        </div>
    @endif
@endsection
@push('scripts')
<script>
(() => {
    let v = '';
    const out = document.getElementById('customOut'), amt = document.getElementById('customAmount'), add = document.getElementById('customAdd');
    const fmt = n => 'G$' + Number(n || 0).toLocaleString('en-US');
    document.querySelectorAll('[data-key]').forEach(b => b.addEventListener('click', () => {
        const k = b.dataset.key;
        v = k === '⌫' ? v.slice(0, -1) : (v + k).replace(/^0+/, '').slice(0, 7);
        out.textContent = fmt(v); amt.value = v; add.hidden = !v;
    }));
    document.querySelectorAll('[data-open]').forEach(b => b.addEventListener('click', () => document.getElementById(b.dataset.open).hidden = false));
    document.querySelectorAll('[data-close]').forEach(b => b.addEventListener('click', () => b.closest('.modalw').hidden = true));
})();
</script>
@endpush
