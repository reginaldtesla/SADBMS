@extends('layouts.admin')

@section('title', 'Export Personnel - Admin')

@section('vite')
    @vite(['resources/css/import-export.css'])
@endsection

@section('content')
    <div class="content">
        <h2>Export Personnel</h2>
        <p>Download personnel records as a CSV file. You can filter by personnel type or export everyone.</p>

        <div class="card import-export-card">
            <div class="import-export-stat">
                <span class="material-symbols-outlined" aria-hidden="true">database</span>
                <div>
                    <strong>{{ number_format($total) }}</strong>
                    <span>records available</span>
                </div>
            </div>

            <form method="POST" action="{{ url('/export') }}" class="import-export-form">
                @csrf
                <div class="form-group">
                    <label for="personnel_type">Personnel type</label>
                    <select id="personnel_type" name="personnel_type">
                        <option value="all">All personnel</option>
                        <option value="Service">Service only</option>
                        <option value="Attachment">Attachment only</option>
                    </select>
                </div>

                <button type="submit" class="import-export-btn">
                    <span class="material-symbols-outlined" aria-hidden="true">download</span>
                    Download CSV
                </button>
            </form>
        </div>
    </div>
@endsection
