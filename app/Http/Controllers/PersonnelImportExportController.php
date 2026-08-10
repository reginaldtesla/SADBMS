<?php

namespace App\Http\Controllers;

use App\Models\Personel;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonnelImportExportController extends Controller
{
    /** @var list<string> */
    private const CSV_COLUMNS = [
        'name',
        'email',
        'phone',
        'age',
        'gender',
        'personnel_type',
        'department',
        'supervision_name',
        'assigned_role',
        'institution_name',
        'company_location',
        'remarks',
        'duration',
        'start_date',
        'end_date',
        'address',
        'bio',
        'program',
    ];

    public function exportPage()
    {
        $total = Personel::count();

        return view('export', compact('total'));
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $request->input('personnel_type', 'all');

        $query = Personel::query()->orderBy('id');

        if (in_array($type, ['Service', 'Attachment'], true)) {
            $query->where('personnel_type', $type);
        }

        $filename = 'personnels_'.now()->format('Y-m-d_His').'.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM so Excel opens accents correctly
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::CSV_COLUMNS);

            $query->chunk(200, function ($rows) use ($handle) {
                foreach ($rows as $personel) {
                    $line = [];
                    foreach (self::CSV_COLUMNS as $column) {
                        $line[] = $personel->{$column} ?? '';
                    }
                    fputcsv($handle, $line);
                }
            });

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importPage()
    {
        return view('import');
    }

    public function downloadTemplate(): StreamedResponse
    {
        $filename = 'personnel_import_template.csv';

        return response()->streamDownload(function () {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::CSV_COLUMNS);
            fputcsv($handle, [
                'Jane Doe',
                'jane.doe@example.com',
                '+233241234567',
                '28',
                'Female',
                'Service',
                'engineering',
                'John Supervisor',
                'Intern',
                'University of Ghana',
                'Tema',
                '',
                '6 months',
                '2026-01-01',
                '2026-06-30',
                '123 Main St, Accra',
                '',
                '',
            ]);
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|max:5120',
        ]);

        $file = $request->file('csv_file');
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, ['csv', 'txt'], true)) {
            return back()->withErrors(['csv_file' => 'Please upload a .csv file.']);
        }
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->with('error', 'Could not read the uploaded file.');
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);

            return back()->with('error', 'The CSV file is empty.');
        }

        $header = array_map(fn ($col) => strtolower(trim($this->stripBom((string) $col))), $header);
        $missing = array_diff(self::CSV_COLUMNS, $header);

        if ($missing !== []) {
            fclose($handle);

            return back()->with(
                'error',
                'CSV header is missing required columns: '.implode(', ', $missing).'. Download the template and try again.'
            );
        }

        $created = 0;
        $updated = 0;
        $failed = [];
        $rowNumber = 1;
        $adminId = auth()->id();

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $data = [];
            foreach ($header as $index => $column) {
                if (in_array($column, self::CSV_COLUMNS, true)) {
                    $data[$column] = isset($row[$index]) ? trim((string) $row[$index]) : '';
                }
            }

            foreach (self::CSV_COLUMNS as $column) {
                if (! array_key_exists($column, $data)) {
                    $data[$column] = '';
                }
            }

            $validator = Validator::make($data, [
                'name' => 'required|string|max:255',
                'email' => 'required|email|max:255',
                'phone' => 'required|string|max:30',
                'age' => 'required|integer|min:1|max:120',
                'gender' => 'required|in:male,female,other,Male,Female,Other',
                'personnel_type' => 'required|in:Service,Attachment',
                'department' => 'required|string|max:255',
                'supervision_name' => 'required|string|max:255',
                'assigned_role' => 'nullable|string|max:255',
                'institution_name' => 'required|string|max:255',
                'company_location' => ['required', Rule::in(Personel::COMPANY_LOCATIONS)],
                'remarks' => 'nullable|string',
                'duration' => 'required|string|max:255',
                'start_date' => 'required|date',
                'end_date' => 'required|date|after_or_equal:start_date',
                'address' => 'required|string',
                'bio' => 'nullable|string',
                'program' => 'nullable|string|max:255',
            ]);

            if ($validator->fails()) {
                $failed[] = [
                    'row' => $rowNumber,
                    'email' => $data['email'] ?: '(no email)',
                    'errors' => $validator->errors()->all(),
                ];

                continue;
            }

            $payload = $validator->validated();
            $payload['gender'] = ucfirst(strtolower($payload['gender']));
            $payload['assigned_role'] = $payload['assigned_role'] ?: null;
            $payload['remarks'] = $payload['remarks'] ?: null;
            $payload['bio'] = $payload['bio'] ?: null;
            $payload['program'] = $payload['program'] ?: null;

            $existing = Personel::where('email', $payload['email'])->first();

            if ($existing) {
                $existing->update($payload);
                $updated++;
            } else {
                $payload['user_id'] = $adminId;
                Personel::create($payload);
                $created++;
            }
        }

        fclose($handle);

        return redirect('/import')->with([
            'status' => "Import finished: {$created} created, {$updated} updated, ".count($failed).' failed.',
            'import_failures' => $failed,
        ]);
    }

    private function stripBom(string $value): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $value) ?? $value;
    }

    /** @param list<string|null> $row */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
