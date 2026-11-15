@extends('layouts.master')
@section('page_title', 'Student Onboarding & Bulk Import')

@section('content')
<style>
    :root {
        --lumora-navy: #14243A;
        --lumora-cream: #F5F0E6;
        --lumora-burgundy: #762E42;
        --lumora-grey: #D8DCE2;
        --lumora-champagne: #C5A880;
    }

    .lumora-header-card {
        background: linear-gradient(135deg, var(--lumora-navy) 0%, #1e3654 100%);
        color: #ffffff;
        border-radius: 12px;
        border: none;
    }

    .btn-lumora-primary {
        background-color: var(--lumora-navy);
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
        border: none;
    }

    .btn-lumora-primary:hover {
        background-color: #0d1927;
        color: #ffffff;
    }

    .btn-lumora-burgundy {
        background-color: var(--lumora-burgundy);
        color: #ffffff;
        font-weight: 600;
        border-radius: 8px;
        border: none;
    }

    .btn-lumora-burgundy:hover {
        background-color: #5b2232;
        color: #ffffff;
    }

    .upload-dropzone {
        border: 2px dashed var(--lumora-grey);
        border-radius: 12px;
        background: #fdfdfd;
        padding: 30px;
        text-align: center;
        transition: all 0.2s ease;
    }

    .upload-dropzone:hover {
        border-color: var(--lumora-navy);
        background: #f8fafc;
    }

    .status-badge-valid {
        background-color: #e8f5e9;
        color: #2e7d32;
        font-weight: 600;
        border-radius: 6px;
        padding: 4px 10px;
    }

    .status-badge-error {
        background-color: #ffebee;
        color: #c62828;
        font-weight: 600;
        border-radius: 6px;
        padding: 4px 10px;
    }
</style>

<div class="card lumora-header-card p-4 mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center">
        <div>
            <h2 class="font-weight-bold mb-1" style="color: #ffffff;">Student Onboarding & Bulk Import</h2>
            <p class="mb-0 text-white-50">Admit students via one-sheet spreadsheet (CSV/XLSX) with 39 attributes, photo matching, and automatic guardian linking.</p>
        </div>
        <div class="mt-3 mt-md-0 d-flex flex-wrap">
            <a href="{{ route('students.import.template', 'xlsx') }}" class="btn btn-light font-weight-bold mr-2 mb-2">
                <i class="icon-file-excel mr-1 text-success"></i> Download Template (.xlsx)
            </a>
            <a href="{{ route('students.import.template', 'csv') }}" class="btn btn-outline-light mr-2 mb-2">
                <i class="icon-file-text2 mr-1"></i> Download Template (.csv)
            </a>
            <a href="{{ route('students.create') }}" class="btn btn-lumora-burgundy mb-2">
                <i class="icon-user-plus mr-1"></i> Individual Admission
            </a>
        </div>
    </div>
</div>

@php
    $previewData = session('import_preview') ?? session('lumora_staged_import_data');
@endphp

@if(!$previewData)
    {{-- Upload Form --}}
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title font-weight-bold mb-0" style="color: var(--lumora-navy);">
                        <i class="icon-upload mr-2" style="color: var(--lumora-burgundy);"></i> Step 1: Upload Student Spreadsheet & Photos
                    </h5>
                </div>
                <div class="card-body p-4">
                    <form action="{{ route('students.import.preview') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <div class="upload-dropzone mb-4">
                            <i class="icon-file-spreadsheet text-muted mb-2" style="font-size: 48px; color: var(--lumora-navy) !important;"></i>
                            <h5 class="font-weight-bold mb-1">Select Student Data File</h5>
                            <p class="text-muted font-size-sm mb-3">Upload your filled CSV or XLSX file conforming to the 39-field Lumora standard.</p>
                            <input type="file" name="spreadsheet" class="form-control-file mx-auto" style="max-width: 320px;" required accept=".xlsx,.xls,.csv,.txt">
                        </div>

                        <div class="p-3 rounded mb-4" style="background: #f8fafc; border: 1px solid var(--lumora-grey);">
                            <div class="d-flex align-items-center mb-2">
                                <i class="icon-images2 mr-2 text-primary" style="font-size: 20px;"></i>
                                <span class="font-weight-bold text-dark">Optional Student Photos (ZIP Archive)</span>
                            </div>
                            <p class="font-size-xs text-muted mb-2">
                                Compress your student JPEG/PNG photos into a single `.zip` file. Filenames must match the `photo_filename` column in your spreadsheet (e.g. `ADM-2026-001.jpg`).
                            </p>
                            <input type="file" name="photos_zip" class="form-control-file" accept=".zip">
                        </div>

                        <div class="text-right">
                            <button type="submit" class="btn btn-lumora-primary px-4 py-2" style="font-size: 15px;">
                                <i class="icon-eye mr-2"></i> Inspect & Validate Spreadsheet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
                <div class="card-header bg-white py-3 border-bottom">
                    <h6 class="card-title font-weight-bold mb-0 text-uppercase font-size-xs text-muted">
                        <i class="icon-shield-check mr-1" style="color: #2e7d32;"></i> 39-Column Standard Checklist
                    </h6>
                </div>
                <div class="card-body p-3 font-size-sm">
                    <ul class="pl-3 mb-0 text-muted" style="line-height: 1.8;">
                        <li><strong>Admission Number:</strong> Unique identifier for each student (used as username).</li>
                        <li><strong>Student Name:</strong> First, middle, and last name fields.</li>
                        <li><strong>Class & Section:</strong> Must match existing classes/sections configured for your school.</li>
                        <li><strong>Guardian Linking:</strong> Existing guardians with matching phone numbers are linked automatically (siblings supported).</li>
                        <li><strong>Initial Credentials:</strong> Student accounts receive a secure hashed password and are prompted to change password on first login.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
@else
    {{-- Validation Preview Screen --}}
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-header bg-white py-3 border-bottom d-flex flex-column flex-md-row justify-content-between align-items-md-center">
            <div>
                <h5 class="card-title font-weight-bold mb-1" style="color: var(--lumora-navy);">
                    <i class="icon-table2 mr-2" style="color: var(--lumora-burgundy);"></i> Step 2: Spreadsheet Validation Preview
                </h5>
                <p class="text-muted font-size-xs mb-0">Review the validated rows before final database enrollment.</p>
            </div>
            <div class="mt-3 mt-md-0 d-flex align-items-center">
                <span class="badge badge-success px-3 py-2 mr-2 font-size-sm">
                    <i class="icon-checkmark mr-1"></i> {{ $previewData['valid_count'] ?? 0 }} Valid
                </span>
                @if(($previewData['error_count'] ?? 0) > 0)
                    <span class="badge badge-danger px-3 py-2 mr-3 font-size-sm">
                        <i class="icon-cross mr-1"></i> {{ $previewData['error_count'] }} Errors
                    </span>
                @endif
                <form action="{{ route('students.import.cancel') }}" method="POST" class="d-inline mr-2">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary btn-sm">
                        <i class="icon-cross2 mr-1"></i> Cancel & Re-upload
                    </button>
                </form>
                @if(($previewData['error_count'] ?? 0) == 0)
                    <form action="{{ route('students.import.commit') }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-lumora-burgundy btn-sm font-weight-bold px-3">
                            <i class="icon-check mr-1"></i> Confirm & Admit {{ $previewData['valid_count'] }} Students
                        </button>
                    </form>
                @else
                    <button class="btn btn-secondary btn-sm" disabled title="Fix validation errors before committing">
                        <i class="icon-blocked mr-1"></i> Resolve Errors to Commit
                    </button>
                @endif
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover table-striped mb-0">
                <thead class="thead-light">
                    <tr>
                        <th>Row</th>
                        <th>Status</th>
                        <th>Adm No</th>
                        <th>Student Name</th>
                        <th>Class & Section</th>
                        <th>DOB & Gender</th>
                        <th>Guardian</th>
                        <th>Validation Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($previewData['preview'] as $rec)
                        <tr class="{{ $rec['is_valid'] ? '' : 'table-danger' }}">
                            <td class="font-weight-semibold">#{{ $rec['row_number'] }}</td>
                            <td>
                                @if($rec['is_valid'])
                                    <span class="status-badge-valid"><i class="icon-checkmark-circle mr-1"></i> Ready</span>
                                @else
                                    <span class="status-badge-error"><i class="icon-cancel-circle2 mr-1"></i> Error</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge badge-light border font-weight-bold">{{ $rec['admission_no'] }}</span>
                            </td>
                            <td>
                                <div class="font-weight-bold">{{ $rec['full_name'] }}</div>
                                <small class="text-muted">{{ $rec['student_email'] ?? 'No email' }}</small>
                            </td>
                            <td>
                                <div class="font-weight-semibold">{{ $rec['class_name'] }}</div>
                                <span class="badge badge-info">Sec {{ $rec['section_name'] }}</span>
                            </td>
                            <td>
                                <div>{{ $rec['dob'] }}</div>
                                <small class="text-muted">{{ $rec['gender'] }}</small>
                            </td>
                            <td>
                                <div>{{ $rec['guardian_name'] }} ({{ $rec['guardian_relation'] }})</div>
                                <small class="text-muted"><i class="icon-phone2 mr-1 font-size-xs"></i>{{ $rec['guardian_phone'] }}</small>
                            </td>
                            <td>
                                @if($rec['is_valid'])
                                    <span class="text-success font-size-xs"><i class="icon-check mr-1"></i> All 39 fields verified.</span>
                                @else
                                    <ul class="text-danger font-size-xs pl-3 mb-0">
                                        @foreach($rec['errors'] as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
