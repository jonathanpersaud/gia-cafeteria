<?php

namespace App\Http\Controllers\Records;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Student;
use App\Services\PhotoService;
use App\Services\StudentImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

/**
 * Students from a CSV (Super Admin) and photos named by student ID (Super Admin and clinic).
 */
class BulkUploadController extends Controller
{
    public function index(Request $request, StudentImport $import): View
    {
        $rows = $request->session()->get('bulk_students');

        return view('records.bulk', [
            'plan' => $rows ? $import->plan($rows) : null,
            'canImportStudents' => $request->user()->role->canManageRecords(),
        ]);
    }

    public function template(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, StudentImport::COLUMNS);
            fputcsv($out, ['Maya', 'Persaud', 'Grade 4B', 'PERSAUD-F01', '', '', '', '', '', '']);
            fputcsv($out, ['Aisha', 'Mohamed', 'Grade 2A', '', 'Omar Mohamed', 'omar@example.com', '+592 600 1234', '', '', 'Peanuts']);
            fputcsv($out, ['Zain', 'Mohamed', 'Grade 5C', '', 'Omar Mohamed', 'omar@example.com', '', '', '', '']);
            fclose($out);
        }, 'gia-students-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function preview(Request $request, StudentImport $import): RedirectResponse
    {
        abort_unless($request->user()->role->canManageRecords(), 403);
        $request->validate(['csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120']]);

        $rows = $import->read($request->file('csv')->getRealPath());
        if ($rows === []) {
            return back()->withErrors(['csv' => 'That file has no rows under the header line.']);
        }
        if (count($rows) > StudentImport::MAX_ROWS) {
            return back()->withErrors(['csv' => 'Split the file: at most '.StudentImport::MAX_ROWS.' students per upload.']);
        }
        if (! array_key_exists('first_name', $rows[0]) || ! array_key_exists('last_name', $rows[0])) {
            return back()->withErrors(['csv' => 'The first line must be the column names. Download the template to see them.']);
        }

        $request->session()->put('bulk_students', $rows);

        return redirect()->route('bulk.index');
    }

    public function import(Request $request, StudentImport $import): RedirectResponse
    {
        abort_unless($request->user()->role->canManageRecords(), 403);
        $rows = $request->session()->pull('bulk_students');
        abort_if(! $rows, 404);

        $result = $import->import($rows);

        return redirect()->route('bulk.index')->with('status', "Added {$result['students']} students and {$result['families']} new families. Print their barcode labels next.");
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('bulk_students');

        return redirect()->route('bulk.index');
    }

    /** Photos named by student ID (GIA-1017.jpg), as separate files or one ZIP. */
    public function photos(Request $request, PhotoService $photos): RedirectResponse
    {
        abort_unless($request->user()->role->canUploadPhotos(), 403);
        $request->validate([
            'photos' => ['required', 'array', 'max:'.max(1, (int) ini_get('max_file_uploads'))],
            'photos.*' => ['file', 'mimes:jpg,jpeg,png,webp,zip', 'max:51200'],
        ], ['photos.*.mimes' => 'Upload JPG, PNG or WebP pictures, or one ZIP of them.']);

        $files = [];
        foreach ($request->file('photos') as $upload) {
            if (strtolower($upload->getClientOriginalExtension()) === 'zip') {
                $zip = new ZipArchive;
                if ($zip->open($upload->getRealPath()) !== true) {
                    return back()->withErrors(['photos' => "Couldn't open {$upload->getClientOriginalName()}."]);
                }
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $name = $zip->getNameIndex($i);
                    if (! str_ends_with($name, '/') && ! str_starts_with(basename($name), '.') && preg_match('/\.(jpe?g|png|webp)$/i', $name)) {
                        $files[basename($name)] = fn () => (string) $zip->getFromIndex($i);
                    }
                }
            } else {
                $files[$upload->getClientOriginalName()] = fn () => (string) file_get_contents($upload->getRealPath());
            }
        }

        $saved = 0;
        $unmatched = [];
        $unreadable = [];
        foreach ($files as $name => $bytes) {
            $code = strtoupper(pathinfo($name, PATHINFO_FILENAME));
            $student = Student::where('student_code', $code)->first();
            if (! $student) {
                $unmatched[] = $name;

                continue;
            }
            try {
                $student->update(['photo_path' => $photos->storeContents($student, $bytes())]);
                $saved++;
            } catch (RuntimeException) {
                $unreadable[] = $name;
            }
        }

        AuditLog::record('bulk.photos_uploaded', null, ['saved' => $saved, 'unmatched' => count($unmatched)]);

        return back()->with('photo_result', compact('saved', 'unmatched', 'unreadable'));
    }
}
