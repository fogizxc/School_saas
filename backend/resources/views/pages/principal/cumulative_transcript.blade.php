@extends('layouts.master')
@section('page_title', 'Lifetime Cumulative Academic Transcript Studio')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap">
    <div>
        <div class="d-flex align-items-center">
            <span class="badge badge-gold-ring px-3 py-1 font-size-xs font-weight-bold mr-2">Official Institutional Record</span>
            <span class="badge badge-light text-muted font-size-xs">Verification Code: {{ $transcript['verification_code'] }}</span>
        </div>
        <h2 class="font-weight-bold text-dark mt-2 mb-1" style="font-size: 24px; letter-spacing: -0.5px;">
            Cumulative Academic Transcript & Lifetime Progression Dossier
        </h2>
        <p class="text-muted mb-0 font-size-sm">
            Official multi-year chronological record of scholastic performance, grade point averages, and promotion credentials.
        </p>
    </div>
    <div class="mt-2 mt-md-0 d-flex align-items-center" style="gap: 10px;">
        <button onclick="window.print()" class="btn btn-navy-student font-weight-bold px-3 py-2 shadow-sm" style="background: #10223D; color: #FFF; border-radius: 8px;">
            <i class="icon-printer mr-1 text-warning"></i> Print Official Transcript
        </button>
    </div>
</div>

<!-- Scholar Profile & Cumulative Metrics Summary -->
<div class="card shadow-sm mb-4 border-0" style="border-radius: 14px; background: linear-gradient(135deg, #0F172A 0%, #1E293B 100%); color: #fff;">
    <div class="card-body p-4">
        <div class="row align-items-center">
            <div class="col-md-7">
                <div class="d-flex align-items-center mb-3">
                    <div class="mr-3" style="width: 60px; height: 60px; border-radius: 50%; background: #3B82F6; display: flex; align-items: center; justify-content: center; font-size: 24px; font-weight: bold; color: #fff;">
                        {{ substr($transcript['student']->user ? $transcript['student']->user->name : 'S', 0, 1) }}
                    </div>
                    <div>
                        <h4 class="mb-0 font-weight-bold text-white">{{ $transcript['student']->user ? $transcript['student']->user->name : 'Scholar' }}</h4>
                        <div class="font-size-sm text-white-50 mt-1">
                            Admission No: <strong class="text-warning">{{ $transcript['student']->adm_no }}</strong> | Current Grade: <strong class="text-white">{{ $transcript['student']->my_class ? $transcript['student']->my_class->name : 'Graduated' }}</strong>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-5 text-md-right">
                <div class="d-inline-flex" style="gap: 20px;">
                    <div class="text-center p-3" style="background: rgba(255,255,255,0.06); border-radius: 10px; border: 1px solid rgba(255,255,255,0.1);">
                        <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Cumulative GPA</div>
                        <div class="font-size-2xl font-weight-bold text-warning mt-1">{{ number_format($transcript['cumulative_gpa'], 2) }} / 4.0</div>
                    </div>
                    <div class="text-center p-3" style="background: rgba(255,255,255,0.06); border-radius: 10px; border: 1px solid rgba(255,255,255,0.1);">
                        <div class="font-size-xs text-white-50 text-uppercase font-weight-bold">Lifetime Average</div>
                        <div class="font-size-2xl font-weight-bold text-success mt-1">{{ $transcript['cumulative_average'] }}%</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Multi-Year Session Timeline -->
@forelse($transcript['history'] as $record)
    <div class="card shadow-sm mb-4" style="border-radius: 14px; border: 1px solid #E2E8F0;">
        <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap" style="padding: 16px 22px;">
            <div class="d-flex align-items-center">
                <span class="badge badge-primary font-size-xs px-2 py-1 mr-2 font-weight-bold">Session {{ $record['session'] }}</span>
                <h6 class="mb-0 font-weight-bold text-dark">{{ $record['class_name'] }}</h6>
            </div>
            <div class="d-flex align-items-center" style="gap: 15px;">
                <span class="font-size-sm text-muted">Term Average: <strong class="text-dark">{{ $record['average'] }}%</strong></span>
                <span class="badge {{ $record['status'] === 'Promoted' ? 'badge-success' : ($record['status'] === 'Graduated' ? 'badge-primary' : 'badge-warning') }} font-size-xs px-2 py-1 font-weight-bold">
                    {{ $record['status'] }}
                </span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-sm table-striped mb-0">
                <thead class="bg-light">
                    <tr>
                        <th class="font-weight-bold font-size-xs text-uppercase" style="width: 50%;">Curricular Subject</th>
                        <th class="font-weight-bold font-size-xs text-uppercase text-center" style="width: 25%;">Terminal Score</th>
                        <th class="font-weight-bold font-size-xs text-uppercase text-center" style="width: 25%;">Letter Grade</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($record['subjects'] as $sub)
                        <tr>
                            <td class="font-weight-semibold text-dark">{{ $sub['subject'] }}</td>
                            <td class="text-center font-weight-bold">{{ $sub['score'] }}%</td>
                            <td class="text-center">
                                <span class="badge badge-light border font-weight-bold font-size-xs">{{ $sub['grade'] }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-2 font-size-xs">Standard baseline curriculum recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@empty
    <div class="card p-4 text-center text-muted" style="border-radius: 12px; border: 1px dashed #CBD5E1;">
        No prior historical examination transcripts recorded for this scholar.
    </div>
@endforelse

<!-- Cryptographic Verification Footer -->
<div class="card p-3 bg-light border-0 text-center" style="border-radius: 12px;">
    <div class="font-size-xs text-muted">
        This document is an authentic electronic certified transcript issued by the Head of School. 
        Tamper-evident verification hash: <code class="font-weight-bold text-dark">{{ $transcript['verification_code'] }}</code>.
    </div>
</div>
@endsection
