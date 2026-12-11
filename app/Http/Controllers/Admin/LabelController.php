<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StudentStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * Printable A4 sheets of Code 128 student labels for Avery sheets.
 * The browser's Print > Save as PDF gives the PDF; print at 100% scale.
 */
class LabelController extends Controller
{
    /** Avery A4 layouts, all sizes in mm. */
    public const LAYOUTS = [
        'L7160' => ['name' => 'Avery L7160 (21 per sheet, 63.5 × 38.1)', 'cols' => 3, 'rows' => 7, 'w' => 63.5, 'h' => 38.1, 'top' => 15.15, 'left' => 7.25, 'gapX' => 2.54, 'gapY' => 0],
        'L7159' => ['name' => 'Avery L7159 (24 per sheet, 63.5 × 33.9)', 'cols' => 3, 'rows' => 8, 'w' => 63.5, 'h' => 33.9, 'top' => 12.9, 'left' => 6.45, 'gapX' => 2.5, 'gapY' => 0],
        'L7163' => ['name' => 'Avery L7163 (14 per sheet, 99.1 × 38.1)', 'cols' => 2, 'rows' => 7, 'w' => 99.1, 'h' => 38.1, 'top' => 15.15, 'left' => 4.65, 'gapX' => 2.5, 'gapY' => 0],
    ];

    public function index(Request $request): View
    {
        return view('admin.labels.index', [
            'layouts' => self::LAYOUTS,
            'classes' => Student::active()->whereNotNull('class_name')->distinct()->orderBy('class_name')->pluck('class_name'),
            'noSticker' => Student::active()->whereNull('sticker_issued_at')->count(),
        ]);
    }

    public function sheet(Request $request): View
    {
        $data = $request->validate([
            'layout' => ['required', 'in:'.implode(',', array_keys(self::LAYOUTS))],
            'which' => ['required', 'in:no_sticker,class,codes,all'],
            'class' => ['nullable', 'string', 'max:32'],
            'codes' => ['nullable', 'string', 'max:5000'],
            'skip' => ['nullable', 'integer', 'min:0', 'max:100'],
            'copies' => ['nullable', 'integer', 'min:1', 'max:5'],
        ]);

        $students = $this->students($data);
        $layout = self::LAYOUTS[$data['layout']];
        $perPage = $layout['cols'] * $layout['rows'];
        $skip = min((int) ($data['skip'] ?? 0), $perPage - 1);
        $copies = (int) ($data['copies'] ?? 1);

        $labels = collect(array_fill(0, $skip, null))
            ->concat($students->flatMap(fn ($s) => array_fill(0, $copies, $s)));

        return view('admin.labels.sheet', [
            'layout' => $layout,
            'pages' => $labels->chunk($perPage),
            'students' => $students,
            'query' => $request->query(),
        ]);
    }

    public function markIssued(Request $request): RedirectResponse
    {
        $ids = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        $count = Student::whereIn('id', $ids)->whereNull('sticker_issued_at')->update(['sticker_issued_at' => now()]);
        AuditLog::record('labels.marked_issued', null, ['students' => $count]);

        return redirect()->route('labels.index')->with('status', "{$count} students marked as having their sticker.");
    }

    private function students(array $data): Collection
    {
        $q = Student::with('family')->where('status', StudentStatus::Active)->orderBy('class_name')->orderBy('last_name')->orderBy('first_name');

        return match ($data['which']) {
            'no_sticker' => $q->whereNull('sticker_issued_at')->get(),
            'class' => $q->where('class_name', $data['class'] ?? '')->get(),
            'codes' => $q->whereIn('student_code', collect(preg_split('/[\s,;]+/', strtoupper($data['codes'] ?? '')))->filter()->all())->get(),
            'all' => $q->get(),
        };
    }
}
