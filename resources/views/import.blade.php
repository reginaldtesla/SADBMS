@extends('layouts.admin')

@section('title', 'Import Personnel - Admin')

@section('vite')
    @vite(['resources/css/import-export.css'])
@endsection

@section('content')
    <div class="content">
        <h2>Import Personnel</h2>
        <p>
            Upload a CSV to create or update personnel profiles. Matching is done by
            <strong>email</strong> — existing emails are updated, new emails are created.
        </p>

        <div class="card import-export-card">
            @if (session('status'))
                <div class="notice success">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="notice error">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="notice error">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <div class="import-export-actions">
                <a href="{{ url('/import/template') }}" class="import-export-btn import-export-btn--secondary">
                    <span class="material-symbols-outlined" aria-hidden="true">description</span>
                    Download template
                </a>
            </div>

            <form method="POST" action="{{ url('/import') }}" enctype="multipart/form-data" class="import-export-form">
                @csrf
                <div class="form-group">
                    <label for="csv_file">CSV file</label>
                    <input type="file" id="csv_file" name="csv_file" accept=".csv,text/csv" required />
                    <p class="field-hint">Max 5 MB. Use the template headers exactly.</p>
                </div>

                <button type="submit" class="import-export-btn">
                    <span class="material-symbols-outlined" aria-hidden="true">upload</span>
                    Import CSV
                </button>
            </form>

            @if (session()->has('import_failures') && count(session('import_failures')) > 0)
                <div class="import-failures">
                    <h3>Failed rows</h3>
                    <ul>
                        @foreach (session('import_failures') as $failure)
                            <li>
                                <strong>Row {{ $failure['row'] }}</strong>
                                ({{ $failure['email'] }}):
                                {{ implode('; ', $failure['errors']) }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="import-help">
                <h3>Required columns</h3>
                <p>
                    name, email, phone, age, gender, personnel_type, department,
                    supervision_name, assigned_role, institution_name, company_location,
                    remarks, duration, start_date, end_date, address, bio, program
                </p>
                <ul>
                    <li><strong>gender:</strong> Male, Female, or Other</li>
                    <li><strong>personnel_type:</strong> Service or Attachment</li>
                    <li><strong>company_location:</strong> Akosombo, Akuse, or Tema</li>
                    <li><strong>dates:</strong> YYYY-MM-DD (end_date on or after start_date)</li>
                </ul>
            </div>
        </div>
    </div>
@endsection
