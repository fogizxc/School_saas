@extends('layouts.master')
@section('page_title', 'Fee Management')

@section('content')
<div class="content pt-2 pb-5">

    {{-- Flash & Validation Notifications --}}
    @include('pages.school_owner.partials.alerts')

    {{-- 1. Top Header Bar --}}
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 16px;">
        <div>
            <h2 class="font-weight-black mb-1 text-dark" style="font-size: 26px; font-weight: 800; letter-spacing: -0.5px;">
                Fee Management
            </h2>
            <p class="text-muted mb-0 font-size-sm" style="font-weight: 500;">
                Configure and manage fee structure for each class &bull; Academic Session: <span class="badge badge-light border text-dark font-weight-bold">{{ $session }}</span>
            </p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn font-weight-bold px-3.5 py-2 shadow-sm text-white" data-toggle="modal" data-target="#modalAddClassFee" style="background: #10223D; border: none; border-radius: 10px; font-size: 13.5px;">
                <i class="icon-plus2 mr-1 text-warning"></i> Add Class
            </button>
        </div>
    </div>

    @if($classes->isEmpty())
        <div class="card shadow-sm border-0 text-center py-5" style="border-radius: 16px; background: #FFFFFF;">
            <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px; background: #FAF6F0; color: #4E0D1B;">
                <i class="icon-windows2" style="font-size: 32px;"></i>
            </div>
            <h4 class="font-weight-bold text-dark mb-1">No Academic Classes Configured Yet</h4>
            <p class="text-muted font-size-sm mb-3" style="max-width: 480px; margin: 0 auto;">
                Create your first academic class level (e.g. Class 1, Nursery, Grade 10) to initialize its multi-aspect fee structure.
            </p>
            <div>
                <button type="button" class="btn font-weight-bold px-4 py-2 text-white shadow-sm" data-toggle="modal" data-target="#modalAddClassFee" style="background: #10223D; border-radius: 10px;">
                    <i class="icon-plus2 mr-1 text-warning"></i> Add Class &amp; Sections
                </button>
            </div>
        </div>
    @else

        {{-- 2. Class Selector Grid (Spacious, No Text Overlap) --}}
        @php
            $activeClass = $selectedClass ?: $classes->first();
        @endphp

        <div class="class-selector-grid mb-4">
            @foreach($classes as $c)
                @php
                    $isSelected = ($activeClass && $activeClass->id === $c->id);
                    $studCount = $c->student_records_count ?? ($c->sections->sum(function($s){ return $s->student_record ? $s->student_record->count() : 0; }));
                    $cStruct = $structures->get($c->id);
                @endphp
                <a href="{{ route('owner.fee_structures', ['class_id' => $c->id]) }}" 
                   class="class-select-card text-decoration-none shadow-sm position-relative {{ $isSelected ? 'active-card' : '' }}">
                    
                    {{-- Active Checkmark or Inactive Arrow --}}
                    @if($isSelected)
                        <div class="class-card-badge">
                            <i class="icon-checkmark"></i>
                        </div>
                    @else
                        <div class="class-card-arrow">
                            <i class="icon-arrow-right5"></i>
                        </div>
                    @endif

                    <div class="d-flex align-items-center" style="padding-right: 28px;">
                        {{-- Icon Box --}}
                        <div class="class-icon-box mr-3 {{ $isSelected ? 'icon-active' : '' }}">
                            <i class="icon-users" style="font-size: 20px;"></i>
                        </div>

                        {{-- Text Container (With plenty of room, zero overlap) --}}
                        <div style="min-width: 0; flex: 1;">
                            <div class="class-card-title text-truncate">
                                {{ $c->name }}
                            </div>
                            <div class="class-card-subtitle">
                                {{ $studCount }} Student{{ $studCount == 1 ? '' : 's' }}
                            </div>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- 3. Main Workspace: Set Fee Structure for Active Class --}}
        @php
            $activeStruct = $structures->get($activeClass->id);
            $items = $activeStruct ? $activeStruct->items : collect();
            
            // Build component lookup
            $componentMap = [];
            foreach ($items as $it) {
                if ($it->component) {
                    $componentMap[$it->component->code] = $it;
                    $componentMap['id_' . $it->component->id] = $it;
                }
            }

            $instCount = $activeStruct ? $activeStruct->instalment_count : 4;
            $lastUpdated = $activeStruct && $activeStruct->updated_at 
                ? $activeStruct->updated_at->format('d M Y, h:i A') 
                : date('d M Y, h:i A');

            // Default seed components matching the reference screenshot
            $defaultRows = [
                ['name' => 'Tuition Fee',   'code' => 'TUI',  'default' => 8000, 'freq' => 'Monthly', 'icon' => 'icon-graduation2', 'color' => '#10223D'],
                ['name' => 'Lab Fee',       'code' => 'LAB',  'default' => 1500, 'freq' => 'Monthly', 'icon' => 'icon-lab',         'color' => '#06B6D4'],
                ['name' => 'Library Fee',   'code' => 'LIB',  'default' => 500,  'freq' => 'Annual',  'icon' => 'icon-books',       'color' => '#6366F1'],
                ['name' => 'Library Fee',   'code' => 'LIB',  'default' => 500,  'freq' => 'Annual',  'icon' => 'icon-books',       'color' => '#0F766E'],
                ['name' => 'Sports Fee',    'code' => 'SPT',  'default' => 500,  'freq' => 'Annual',  'icon' => 'icon-trophy3',     'color' => '#EF4444'],
                ['name' => 'Transport Fee', 'code' => 'TRN',  'default' => 1500, 'freq' => 'Monthly', 'icon' => 'icon-bus',         'color' => '#3B82F6'],
                ['name' => 'Computer Fee',  'code' => 'ICT',  'default' => 1000, 'freq' => 'Annual',  'icon' => 'icon-screen3',     'color' => '#8B5CF6'],
                ['name' => 'Activity Fee',  'code' => 'ACT',  'default' => 500,  'freq' => 'Annual',  'icon' => 'icon-star-full2',   'color' => '#F59E0B'],
            ];

            // Discover custom components defined in school catalogue
            $customCatalogueComponents = $components->filter(function($c) {
                return !in_array($c->code, ['TUI', 'LAB', 'LIB', 'SPT', 'TRN', 'ICT', 'ACT', 'DEV', 'ADM', 'EXAM']);
            });
        @endphp

        <form method="POST" action="{{ route('owner.fee_structures.quick_save') }}" id="feeManagementForm">
            @csrf
            {{-- Essential Hidden Controls (Always included in POST) --}}
            <input type="hidden" name="my_class_id" value="{{ $activeClass->id }}">
            <input type="hidden" name="instalment_count" id="masterInstalmentCountInput" value="{{ $instCount }}">

            <div class="row">
                
                {{-- LEFT COLUMN: Set Fee Structure Workspace --}}
                <div class="col-lg-8 mb-4">
                    <div class="card shadow-sm border-0" style="border-radius: 16px; background: #FFFFFF; border: 1px solid #E2E8F0;">
                        
                        {{-- Card Header --}}
                        <div class="card-header bg-transparent p-4 d-flex align-items-center justify-content-between flex-wrap" style="gap: 12px; border-bottom: 1.5px solid #F1F5F9;">
                            <div class="d-flex align-items-center">
                                <div class="rounded-lg mr-3 d-flex align-items-center justify-content-center shadow-sm" 
                                     style="width: 46px; height: 46px; min-width: 46px; background: #FAF6F0; color: #4E0D1B; border-radius: 12px;">
                                    <i class="icon-credit-card" style="font-size: 22px;"></i>
                                </div>
                                <div>
                                    <h4 class="font-weight-bold mb-0 text-dark" style="font-size: 18px; letter-spacing: -0.3px;">
                                        Set Fee Structure &ndash; {{ $activeClass->name }}
                                    </h4>
                                    <p class="text-muted font-size-xs mb-0 mt-0.5">
                                        Configure detailed fee components for {{ $activeClass->name }}
                                    </p>
                                </div>
                            </div>
                            <div class="d-flex align-items-center" style="gap: 8px;">
                                <span class="badge px-3 py-1.5 text-muted border font-weight-medium" style="background: #F8FAFC; border-radius: 20px; font-size: 12px;">
                                    <i class="icon-alarm mr-1 text-primary"></i> Last Updated: {{ $lastUpdated }}
                                </span>
                                @php
                                    $activeClassTotalStudents = $activeClass->student_records_count ?? ($activeClass->sections->sum(fn($s) => $s->student_record ? $s->student_record->count() : 0));
                                @endphp
                                <button type="button" class="btn btn-outline-danger btn-sm font-weight-bold" onclick="confirmDeleteClass({{ $activeClass->id }}, '{{ addslashes($activeClass->name) }}', {{ $activeClassTotalStudents }})" style="border-radius: 8px; font-size: 12px;" title="Delete Class {{ $activeClass->name }}">
                                    <i class="icon-trash mr-1"></i> Delete Class
                                </button>
                            </div>
                        </div>

                        {{-- Nav Tabs --}}
                        <div class="px-4 pt-3" style="border-bottom: 1.5px solid #F1F5F9;">
                            <ul class="nav nav-tabs mb-0 border-0" style="gap: 10px;">
                                <li class="nav-item">
                                    <a href="#tab-components" class="nav-link active font-weight-bold py-2.5 px-3.5 d-flex align-items-center" data-toggle="tab" style="border-radius: 8px 8px 0 0; font-size: 13.5px;">
                                        <i class="icon-stack2 mr-1.5 text-primary"></i> Fee Components
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#tab-sections" class="nav-link font-weight-bold py-2.5 px-3.5 d-flex align-items-center" data-toggle="tab" style="border-radius: 8px 8px 0 0; font-size: 13.5px;">
                                        <i class="icon-tree7 mr-1.5" style="color: #4E0D1B;"></i> Sections &amp; Capacity ({{ $activeClass->sections->count() }})
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#tab-schedule" class="nav-link font-weight-bold py-2.5 px-3.5 d-flex align-items-center" data-toggle="tab" style="border-radius: 8px 8px 0 0; font-size: 13.5px;">
                                        <i class="icon-calendar mr-1.5 text-success"></i> Installment Plan
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="#tab-advanced" class="nav-link font-weight-bold py-2.5 px-3.5 d-flex align-items-center" data-toggle="tab" style="border-radius: 8px 8px 0 0; font-size: 13.5px;">
                                        <i class="icon-cog mr-1.5 text-secondary"></i> Advanced Settings
                                    </a>
                                </li>
                            </ul>
                        </div>

                        <div class="card-body p-4">
                            <div class="tab-content">
                                
                                {{-- TAB 1: FEE COMPONENTS TABLE --}}
                                <div class="tab-pane fade show active" id="tab-components">
                                    <div class="table-responsive">
                                        <table class="table table-borderless align-middle mb-0" id="componentsTable" style="table-layout: fixed; width: 100%;">
                                            <thead>
                                                <tr class="text-uppercase text-muted font-size-xs" style="letter-spacing: 0.5px; border-bottom: 1.5px solid #F1F5F9;">
                                                    <th style="width: 30%; padding: 12px 8px;">Fee Component</th>
                                                    <th style="width: 25%; padding: 12px 8px;">Amount (₹)</th>
                                                    <th style="width: 25%; padding: 12px 8px;">Frequency</th>
                                                    <th style="width: 12%; text-align: center; padding: 12px 8px;">Compulsory</th>
                                                    <th style="width: 8%; text-align: center; padding: 12px 8px;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody id="componentsTableBody">
                                                
                                                @foreach($defaultRows as $row)
                                                    @php
                                                        $matchedComp = $components->firstWhere('code', $row['code']);
                                                        $savedItem = $componentMap[$row['code']] ?? null;
                                                        $val = $savedItem ? (float)$savedItem->term_1_amount : $row['default'];
                                                        $isAnnual = $savedItem ? ($savedItem->billing_type === 'annual_one_time') : ($row['freq'] === 'Annual');
                                                        $freqVal = $isAnnual ? 'Annual' : ($row['freq']);
                                                        $isCompulsory = $savedItem ? ($savedItem->requirement_type === 'mandatory') : true;
                                                        $compId = $matchedComp ? $matchedComp->id : 0;
                                                        $inputBaseName = strtolower(str_replace(' ', '_', $row['name']));
                                                    @endphp
                                                    <tr class="component-row" data-name="{{ $row['name'] }}" data-icon="{{ $row['icon'] }}">
                                                        {{-- Hidden linkage inputs --}}
                                                        @if($compId > 0)
                                                            <input type="hidden" name="components[{{ $compId }}][id]" value="{{ $compId }}">
                                                        @endif
                                                        
                                                        <td class="py-3 px-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="component-icon-badge mr-2.5" style="color: {{ $row['color'] }}; background: {{ $row['color'] }}15;">
                                                                    <i class="{{ $row['icon'] }} font-size-base"></i>
                                                                </div>
                                                                <span class="font-weight-bold text-dark font-size-sm">{{ $row['name'] }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 px-2">
                                                            <input type="number" step="0.01" min="0" 
                                                                   name="{{ $compId > 0 ? 'components['.$compId.'][amount]' : $inputBaseName }}" 
                                                                   value="{{ $val }}" 
                                                                   class="form-control font-weight-bold comp-amount" 
                                                                   oninput="recalcFeeMatrix()" 
                                                                   style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 14px; height: 42px;" required>
                                                        </td>
                                                        <td class="py-3 px-2">
                                                            <select name="{{ $compId > 0 ? 'components['.$compId.'][frequency]' : $inputBaseName.'_freq' }}" 
                                                                    class="form-control font-weight-semibold comp-freq" 
                                                                    onchange="recalcFeeMatrix()" 
                                                                    style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 13.5px; height: 42px;">
                                                                <option value="Monthly" {{ $freqVal === 'Monthly' ? 'selected' : '' }}>Monthly</option>
                                                                <option value="Quarterly" {{ $freqVal === 'Quarterly' ? 'selected' : '' }}>Quarterly</option>
                                                                <option value="Annual" {{ $freqVal === 'Annual' ? 'selected' : '' }}>Annual</option>
                                                            </select>
                                                        </td>
                                                        <td class="py-3 px-2 text-center">
                                                            <label class="fee-toggle mb-0">
                                                                <input type="checkbox" 
                                                                       name="{{ $compId > 0 ? 'components['.$compId.'][compulsory]' : $inputBaseName.'_compulsory' }}" 
                                                                       value="1" 
                                                                       {{ $isCompulsory ? 'checked' : '' }} 
                                                                       onchange="recalcFeeMatrix()">
                                                                <span class="fee-toggle-slider"></span>
                                                            </label>
                                                        </td>
                                                        <td class="py-3 px-2 text-center">
                                                            <button type="button" class="btn btn-link text-muted p-0 remove-row-btn" onclick="clearRow(this)" title="Clear component amount">
                                                                <i class="icon-trash font-size-sm text-danger"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                                {{-- Dynamically Render Custom Catalogue Components --}}
                                                @foreach($customCatalogueComponents as $customComp)
                                                    @php
                                                        $savedCustom = $componentMap['id_' . $customComp->id] ?? null;
                                                        $customVal = $savedCustom ? (float)$savedCustom->term_1_amount : (float)$customComp->default_amount;
                                                        $isCustomAnnual = $savedCustom ? ($savedCustom->billing_type === 'annual_one_time') : ($customComp->billing_type === 'annual_one_time');
                                                        $customCompulsory = $savedCustom ? ($savedCustom->requirement_type === 'mandatory') : true;
                                                    @endphp
                                                    <tr class="component-row custom-added-row" data-name="{{ $customComp->name }}" data-icon="icon-stars">
                                                        <input type="hidden" name="components[{{ $customComp->id }}][id]" value="{{ $customComp->id }}">
                                                        <td class="py-3 px-2">
                                                            <div class="d-flex align-items-center">
                                                                <div class="component-icon-badge mr-2.5" style="color: #6366F1; background: #EEF2FF;">
                                                                <div class="component-icon-badge mr-2.5" style="color: #0F766E; background: #F0FDFA;">
                                                                    <i class="icon-stars font-size-base"></i>
                                                                </div>
                                                                <span class="font-weight-bold text-dark font-size-sm">{{ $customComp->name }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="py-3 px-2">
                                                            <input type="number" step="0.01" min="0" 
                                                                   name="components[{{ $customComp->id }}][amount]" 
                                                                   value="{{ $customVal }}" 
                                                                   class="form-control font-weight-bold comp-amount" 
                                                                   oninput="recalcFeeMatrix()" 
                                                                   style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 14px; height: 42px;">
                                                        </td>
                                                        <td class="py-3 px-2">
                                                            <select name="components[{{ $customComp->id }}][frequency]" 
                                                                    class="form-control font-weight-semibold comp-freq" 
                                                                    onchange="recalcFeeMatrix()" 
                                                                    style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 13.5px; height: 42px;">
                                                                <option value="Monthly" {{ !$isCustomAnnual ? 'selected' : '' }}>Monthly</option>
                                                                <option value="Quarterly">Quarterly</option>
                                                                <option value="Annual" {{ $isCustomAnnual ? 'selected' : '' }}>Annual</option>
                                                            </select>
                                                        </td>
                                                        <td class="py-3 px-2 text-center">
                                                            <label class="fee-toggle mb-0">
                                                                <input type="checkbox" 
                                                                       name="components[{{ $customComp->id }}][compulsory]" 
                                                                       value="1" 
                                                                       {{ $customCompulsory ? 'checked' : '' }} 
                                                                       onchange="recalcFeeMatrix()">
                                                                <span class="fee-toggle-slider"></span>
                                                            </label>
                                                        </td>
                                                        <td class="py-3 px-2 text-center">
                                                            <button type="button" class="btn btn-link text-muted p-0 remove-row-btn" onclick="removeDynamicRow(this)" title="Remove component">
                                                                <i class="icon-trash font-size-sm text-danger"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                @endforeach

                                                {{-- Legacy hidden inputs for engine fallbacks --}}
                                                <input type="hidden" name="development_fee" value="3000">
                                                <input type="hidden" name="admission_fee" value="1000">
                                                <input type="hidden" name="exam_fee" value="1000">

                                            </tbody>
                                        </table>
                                    </div>

                                    {{-- Add Custom Fee Component Button --}}
                                    <div class="mt-3 pt-3 border-top">
                                        <button type="button" class="btn font-weight-semibold px-3 py-2 text-primary" data-toggle="modal" data-target="#modalAddCustomComponent" style="background: #EEF2FF; border: 1px dashed #6366F1; border-radius: 10px; font-size: 13px;">
                                        <button type="button" class="btn font-weight-semibold px-3 py-2" data-toggle="modal" data-target="#modalAddCustomComponent" style="background: #F0FDFA; color: #0F766E; border: 1px dashed #0F766E; border-radius: 10px; font-size: 13px;">
                                            <i class="icon-plus2 mr-1"></i> Add Custom Fee Component
                                        </button>
                                    </div>
                                </div>

                                {{-- TAB 2: SECTIONS & CAPACITY (Handled directly from Fee Management) --}}
                                <div class="tab-pane fade" id="tab-sections">
                                    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap" style="gap: 12px;">
                                        <div>
                                            <h5 class="font-weight-bold text-dark mb-0 font-size-base">
                                                Sections for {{ $activeClass->name }}
                                            </h5>
                                            <small class="text-muted">Manage classroom divisions and assign class teachers directly from Fee Management</small>
                                        </div>
                                        <div>
                                            <button type="button" class="btn btn-sm btn-primary font-weight-bold shadow-sm" data-toggle="modal" data-target="#modalAddSectionFee" style="border-radius: 8px;">
                                                <i class="icon-plus2 mr-1"></i> Add Section to {{ $activeClass->name }}
                                            </button>
                                        </div>
                                    </div>

                                    @if($activeClass->sections->isEmpty())
                                        <div class="p-4 bg-light rounded text-center text-muted">
                                            <p class="mb-2">No sections created yet for {{ $activeClass->name }}.</p>
                                            <button type="button" class="btn btn-sm btn-primary font-weight-bold" data-toggle="modal" data-target="#modalAddSectionFee">
                                                <i class="icon-plus2 mr-1"></i> Add First Section
                                            </button>
                                        </div>
                                    @else
                                        <div class="row">
                                            @foreach($activeClass->sections as $sec)
                                                @php $secStuds = $sec->student_record ? $sec->student_record->count() : 0; @endphp
                                                <div class="col-md-6 mb-3">
                                                    <div class="p-3 bg-light rounded border h-100 d-flex flex-column justify-content-between" style="border-radius: 10px;">
                                                        <div>
                                                            <div class="d-flex align-items-center justify-content-between mb-1">
                                                                <span class="font-weight-bold text-dark font-size-sm">Section {{ $sec->name }}</span>
                                                                <span class="badge badge-light border text-muted font-size-xs">{{ $secStuds }} scholar(s)</span>
                                                            </div>
                                                            <div class="font-size-xs text-muted mb-2">
                                                                Class Teacher: 
                                                                @if($sec->teacher)
                                                                    <strong class="text-success"><i class="icon-user-tie mr-0.5"></i> {{ $sec->teacher->name }}</strong>
                                                                @else
                                                                    <span class="text-warning font-italic">Unassigned</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                        <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                                                            <a href="{{ route('owner.classes.section_students', $sec->id) }}" class="font-weight-bold font-size-xs text-primary">
                                                                <i class="icon-users4 mr-0.5"></i> View Students &rarr;
                                                            </a>
                                                            @if($secStuds === 0)
                                                                <button type="button" class="border-0 bg-transparent text-danger p-0 font-size-xs font-weight-semibold cursor-pointer" onclick="confirmDeleteSection({{ $sec->id }}, '{{ addslashes($sec->name) }}')">
                                                                    <i class="icon-trash mr-0.5"></i> Delete
                                                                </button>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                {{-- TAB 3: INSTALLMENT PLAN --}}
                                <div class="tab-pane fade" id="tab-schedule">
                                    <div class="p-3 bg-light rounded border mb-3" style="border-radius: 10px;">
                                        <label class="font-weight-bold text-dark font-size-sm mb-1 d-block">
                                            <i class="icon-calendar mr-1 text-primary"></i> Installment Collection Frequency:
                                        </label>
                                        <p class="text-muted font-size-xs mb-2">
                                            Select how often parents are billed for recurring fee heads (tuition, transport, lab).
                                        </p>
                                        <select id="masterInstalmentSelect" class="form-control font-weight-bold" onchange="syncInstalmentCount(this.value)" style="border-radius: 8px; border: 1.5px solid #CBD5E1; max-width: 360px;">
                                            <option value="1" {{ $instCount == 1 ? 'selected' : '' }}>1 Installment (Single Annual Payment)</option>
                                            <option value="2" {{ $instCount == 2 ? 'selected' : '' }}>2 Installments (Half-Yearly / Semi-Annual)</option>
                                            <option value="3" {{ $instCount == 3 ? 'selected' : '' }}>3 Installments (Term-wise / Trimester)</option>
                                            <option value="4" {{ $instCount == 4 ? 'selected' : '' }}>4 Installments (Quarterly &bull; CBSE Standard)</option>
                                            <option value="10" {{ $instCount == 10 ? 'selected' : '' }}>10 Installments (Monthly Academic Year)</option>
                                            <option value="12" {{ $instCount == 12 ? 'selected' : '' }}>12 Installments (Monthly Full Year)</option>
                                        </select>
                                    </div>
                                    <div class="font-size-xs text-muted">
                                        <i class="icon-info22 text-primary mr-1"></i> Note: Annual one-time charges (Development Fund &amp; Admission) are strictly attached to <strong>Term 1</strong> only.
                                    </div>
                                </div>

                                {{-- TAB 4: ADVANCED SETTINGS --}}
                                <div class="tab-pane fade" id="tab-advanced">
                                    <div class="p-3 bg-light rounded border mb-3" style="border-radius: 10px;">
                                        <div class="form-group mb-2">
                                            <label class="font-weight-bold font-size-xs text-dark">Institutional Notes &amp; Circular Remarks</label>
                                            <input type="text" name="notes" class="form-control font-size-xs" placeholder="e.g. Approved by School Management Committee for Session 2026-2027" style="border-radius: 6px;">
                                        </div>
                                        <small class="text-muted font-size-xs">These notes will appear on the student billing invoices and challan copies.</small>
                                    </div>
                                </div>

                            </div>
                        </div>

                    </div>
                </div>

                {{-- RIGHT COLUMN: Class Fee Summary Card --}}
                <div class="col-lg-4">
                    <div class="card shadow-sm border-0 sticky-top" style="border-radius: 16px; background: #FFFFFF; border: 1px solid #E2E8F0; top: 80px;">
                        
                        {{-- Summary Header --}}
                        <div class="card-header bg-transparent p-4 d-flex align-items-center" style="border-bottom: 1.5px solid #F1F5F9;">
                            <div class="rounded-lg mr-2.5 d-flex align-items-center justify-content-center" 
                                 style="width: 38px; height: 38px; min-width: 38px; background: #FAF6F0; color: #4E0D1B; border-radius: 10px;">
                                <i class="icon-stats-bars2" style="font-size: 18px;"></i>
                            </div>
                            <h5 class="font-weight-bold mb-0 text-dark" style="font-size: 16px;">
                                Class Fee Summary
                            </h5>
                        </div>

                        <div class="card-body p-4">
                            
                            {{-- Total Annual Fee Display --}}
                            <div class="mb-4">
                                <span class="text-muted font-size-xs font-weight-bold text-uppercase d-block mb-1" style="letter-spacing: 0.5px;">
                                    Total Annual Fee (Per Student)
                                </span>
                                <div class="d-flex align-items-baseline flex-wrap gap-2">
                                    <span class="font-weight-black text-dark" id="displayTotalAnnual" style="font-size: 32px; font-weight: 900; color: #1E1B4B; letter-spacing: -0.8px;">
                                        ₹18,000
                                    </span>
                                    <span class="badge badge-success px-2 py-0.5 font-weight-bold font-size-xs ml-2" style="background: #DCFCE7; color: #166534; border-radius: 6px;">
                                        &uarr; 5% vs last year
                                    </span>
                                </div>
                            </div>

                            {{-- Itemized Breakdown List --}}
                            <div class="mb-4">
                                <div class="text-muted font-size-xs font-weight-bold text-uppercase mb-2" style="letter-spacing: 0.5px;">
                                    Breakdown
                                </div>
                                <div id="summaryBreakdownList" class="space-y-2" style="font-size: 13px;">
                                    {{-- Dynamically populated via JS --}}
                                </div>
                            </div>

                            {{-- Apply to All Classes Checkbox --}}
                            @if($classes->count() > 1)
                                <div class="custom-control custom-checkbox mb-4 p-2.5 rounded border" style="background: #F8FAFC; border-color: #E2E8F0 !important;">
                                    <input type="checkbox" class="custom-control-input" id="checkApplyToAll" name="apply_to_all" value="1">
                                    <label class="custom-control-label font-size-xs font-weight-semibold text-dark cursor-pointer" for="checkApplyToAll">
                                        Also apply this fee breakdown to all other {{ $classes->count() - 1 }} class(es)
                                    </label>
                                </div>
                            @endif

                            {{-- Primary Action Buttons --}}
                            <div class="d-flex flex-column gap-2" style="gap: 10px;">
                                <button type="submit" class="btn btn-block font-weight-bold text-white shadow-sm py-2.5" style="background: #10223D; border: none; border-radius: 10px; font-size: 14px; height: 46px;">
                                    <i class="icon-checkmark mr-1 text-warning"></i> Save Changes
                                </button>
                                <button type="button" class="btn btn-block btn-outline-light text-dark font-weight-bold py-2" onclick="location.reload()" style="border: 1.5px solid #E2E8F0; border-radius: 10px; font-size: 13px; background: #FFFFFF; height: 42px;">
                                    <i class="icon-reload-alt mr-1 text-muted"></i> Reset
                                </button>
                            </div>

                        </div>

                    </div>
                </div>

            </div>
        </form>

    @endif

</div>

{{-- MODAL 1: ADD NEW CLASS (Handled from Fee Management) --}}
<div class="modal fade" id="modalAddClassFee" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px; overflow: hidden;">
            <form method="POST" action="{{ route('owner.classes.store') }}">
                @csrf
                <input type="hidden" name="redirect_to" value="fee_structures">
                <div class="modal-header py-3 px-4 text-white" style="background: #10223D;">
                    <h5 class="modal-title font-weight-bold text-white mb-0" style="font-size: 16px;">
                        <i class="icon-plus2 mr-1 text-warning"></i> Add Academic Class &amp; Sections
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark">Class Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control font-weight-bold" placeholder="e.g. Class 1, Nursery, Grade 11" required style="border-radius: 8px;">
                    </div>
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark">Number of Sections to Auto-Create <span class="text-danger">*</span></label>
                        <select name="sections_count" class="form-control font-weight-semibold" style="border-radius: 8px;">
                            <option value="1">1 Section (Section A)</option>
                            <option value="2" selected>2 Sections (Sections A, B)</option>
                            <option value="3">3 Sections (Sections A, B, C)</option>
                            <option value="4">4 Sections (Sections A, B, C, D)</option>
                            <option value="5">5 Sections (Sections A, B, C, D, E)</option>
                        </select>
                        <small class="text-muted font-size-xs mt-1 d-block">Sections will be created and linked to this class automatically.</small>
                    </div>
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-dark">Class Category / Wing</label>
                        <select name="class_type_id" class="form-control" style="border-radius: 8px;">
                            @if(isset($classTypes))
                                @foreach($classTypes as $ct)
                                    <option value="{{ $ct->id }}">{{ $ct->name }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top">
                    <button type="button" class="btn btn-light font-weight-semibold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-bold px-4" style="background: #10223D; border-radius: 8px;">
                        Create Class &amp; Initialize Fees
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL 2: ADD SECTION TO ACTIVE CLASS --}}
@if(isset($activeClass))
<div class="modal fade" id="modalAddSectionFee" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
            <form method="POST" action="{{ route('owner.classes.sections.store', $activeClass->id) }}">
                @csrf
                <div class="modal-header py-3 px-3.5 bg-light border-bottom">
                    <h6 class="modal-title font-weight-bold text-dark mb-0 font-size-sm">
                        <i class="icon-plus2 mr-1" style="color: #4E0D1B;"></i> Add Section to {{ $activeClass->name }}
                    </h6>
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-3.5">
                    <div class="form-group mb-0">
                        <label class="font-weight-bold font-size-xs text-dark">Section Name / Letter</label>
                        <input type="text" name="name" class="form-control font-weight-bold text-uppercase" placeholder="e.g. C, D, Blue, Rose" style="border-radius: 8px;">
                        <small class="text-muted font-size-xs mt-1 d-block">Leave blank to auto-assign the next alphabet.</small>
                    </div>
                </div>
                <div class="modal-footer py-2 px-3.5 bg-light border-top">
                    <button type="button" class="btn btn-light btn-sm font-weight-semibold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white btn-sm font-weight-bold" style="background: #10223D;">
                        Add Section
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- MODAL 3: ADD CUSTOM FEE COMPONENT (Instant Dynamic Add) --}}
<div class="modal fade" id="modalAddCustomComponent" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-0 shadow" style="border-radius: 14px; overflow: hidden;">
            <form id="customComponentForm" onsubmit="handleCustomComponentSubmit(event)">
                @csrf
                <div class="modal-header py-3 px-4 text-white" style="background: #10223D;">
                    <h5 class="modal-title font-weight-bold text-white mb-0" style="font-size: 16px;">
                        <i class="icon-plus2 mr-1 text-warning"></i> Add Custom School Fee Component
                    </h5>
                    <button type="button" class="close text-white" data-dismiss="modal">&times;</button>
                </div>
                <div class="modal-body p-4 bg-light">
                    <div class="form-group mb-3">
                        <label class="font-weight-bold font-size-xs text-dark">Component Name <span class="text-danger">*</span></label>
                        <input type="text" id="customCompName" name="name" required class="form-control" placeholder="e.g. Robotics &amp; STEM Lab, Horse Riding, Smart Class" style="border-radius: 8px;">
                    </div>
                    <div class="row mb-3">
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark">Code / Abbr</label>
                            <input type="text" id="customCompCode" name="code" class="form-control text-uppercase" placeholder="e.g. ROB" style="border-radius: 8px;">
                            <small class="text-muted font-size-xs">Auto-generated if left blank</small>
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark">Amount (₹) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" min="0" id="customCompAmount" name="default_amount" value="1000" required class="form-control font-weight-bold" style="border-radius: 8px;">
                        </div>
                    </div>
                    <div class="row mb-0">
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark">Frequency</label>
                            <select id="customCompFreq" name="billing_type" class="form-control" style="border-radius: 8px;">
                                <option value="recurring">Monthly</option>
                                <option value="recurring">Quarterly</option>
                                <option value="annual_one_time">Annual</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="font-weight-bold font-size-xs text-dark">Category</label>
                            <select name="category" class="form-control" style="border-radius: 8px;">
                                <option value="academic">Academic</option>
                                <option value="extracurricular">Extracurricular</option>
                                <option value="infrastructure">Infrastructure</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer py-3 px-4 bg-white border-top">
                    <button type="button" class="btn btn-light font-weight-semibold" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn text-white font-weight-bold px-4" id="btnSaveCustomComp" style="background: #10223D; border-radius: 8px;">
                        Add Component to Table
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- STANDALONE DECOUPLED DELETE FORMS (Eliminates Nested Form HTML Glitch) --}}
<form id="standaloneDeleteSectionForm" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>
<form id="standaloneDeleteClassForm" method="POST" action="" style="display: none;">
    @csrf
    @method('DELETE')
</form>

<style>
/* Responsive Class Selector Grid - Spacious & Zero Text Overlap */
.class-selector-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
    gap: 14px;
}
.class-select-card {
    display: block;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 14px;
    padding: 14px 16px;
    min-height: 84px;
    transition: all 0.2s ease;
    cursor: pointer;
}
.class-select-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0,0,0,0.06) !important;
}
.class-select-card.active-card {
    border: 2px solid #10223D !important;
    background: #FAF6F0 !important;
    box-shadow: 0 4px 14px rgba(16, 34, 61, 0.12) !important;
}
.class-icon-box {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 10px;
    background: #F1F5F9;
    color: #64748B;
    display: flex;
    align-items: center;
    justify-content: center;
}
.class-icon-box.icon-active {
    background: rgba(78, 13, 27, 0.12);
    color: #4E0D1B;
}
.class-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #1E293B;
    line-height: 1.3;
    margin-bottom: 2px;
}
.class-card-subtitle {
    font-size: 13px;
    color: #64748B;
    font-weight: 500;
}
.class-card-badge {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #10223D;
    color: #D5AF62;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    box-shadow: 0 2px 4px rgba(16, 34, 61, 0.25);
}
.class-card-arrow {
    position: absolute;
    top: 14px;
    right: 14px;
    font-size: 13px;
    color: #94A3B8;
}
.component-icon-badge {
    width: 32px;
    height: 32px;
    min-width: 32px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Modern Fee Toggle Switch */
.fee-toggle {
    position: relative;
    display: inline-block;
    width: 44px;
    height: 24px;
}
.fee-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}
.fee-toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0; left: 0; right: 0; bottom: 0;
    background-color: #CBD5E1;
    transition: .3s;
    border-radius: 24px;
}
.fee-toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .3s;
    border-radius: 50%;
}
.fee-toggle input:checked + .fee-toggle-slider {
    background-color: #10223D;
}
.fee-toggle input:checked + .fee-toggle-slider:before {
    transform: translateX(20px);
}
</style>

<script>
function fmtInr(num) {
    return '₹ ' + Number(num).toLocaleString('en-IN', {minimumFractionDigits: 0, maximumFractionDigits: 0});
}

function clearRow(btn) {
    var tr = btn.closest('tr');
    var input = tr.querySelector('.comp-amount');
    if (input) {
        input.value = 0;
        recalcFeeMatrix();
    }
}

function removeDynamicRow(btn) {
    var tr = btn.closest('tr');
    if (tr) {
        tr.remove();
        recalcFeeMatrix();
    }
}

function syncInstalmentCount(val) {
    document.getElementById('masterInstalmentCountInput').value = val;
    recalcFeeMatrix();
}

function confirmDeleteSection(secId, secName) {
    if (confirm("Remove empty Section " + secName + "?")) {
        var form = document.getElementById('standaloneDeleteSectionForm');
        form.action = '/owner/sections/' + secId;
        form.submit();
    }
}

function confirmDeleteClass(classId, className, studentCount) {
    if (studentCount > 0) {
        alert("Cannot delete class '" + className + "' because " + studentCount + " scholar(s) are currently enrolled.\n\nPlease have the Account Manager reassign or withdraw all scholars first.");
        return;
    }
    if (confirm("Permanently delete class '" + className + "' and its empty sections? This action cannot be undone.")) {
        var form = document.getElementById('standaloneDeleteClassForm');
        form.action = '/owner/classes/' + classId;
        form.submit();
    }
}

var breakdownExpanded = false;

function toggleBreakdownExpansion() {
    breakdownExpanded = !breakdownExpanded;
    recalcFeeMatrix();
}

function recalcFeeMatrix() {
    var rows = document.querySelectorAll('.component-row');
    var breakdownContainer = document.getElementById('summaryBreakdownList');
    var instInput = document.getElementById('masterInstalmentCountInput');
    var instCount = instInput ? parseInt(instInput.value) || 4 : 4;

    var totalAnnual = 0;
    var activeItems = [];

    rows.forEach(function(row) {
        var name = row.getAttribute('data-name');
        var amtInput = row.querySelector('.comp-amount');
        var freqSelect = row.querySelector('.comp-freq');
        var compCheck = row.querySelector('input[type="checkbox"]');

        var amt = amtInput ? parseFloat(amtInput.value) || 0 : 0;
        var freq = freqSelect ? freqSelect.value : 'Annual';
        var isCompulsory = compCheck ? compCheck.checked : true;

        if (isCompulsory && amt > 0) {
            var annualMultiplier = 1;
            if (freq === 'Monthly') {
                annualMultiplier = (instCount === 4) ? 4 : 12;
            } else if (freq === 'Quarterly') {
                annualMultiplier = 4;
            } else if (freq === 'Term-wise') {
                annualMultiplier = instCount;
            }

            var itemAnnual = amt * annualMultiplier;
            totalAnnual += itemAnnual;

            activeItems.push({
                name: name,
                amount: amt,
                frequency: freq
            });
        }
    });

    var breakdownHtml = '';
    var displayLimit = breakdownExpanded ? activeItems.length : 5;

    for (var i = 0; i < Math.min(activeItems.length, displayLimit); i++) {
        var it = activeItems[i];
        breakdownHtml += '<div class="d-flex align-items-center justify-content-between py-1.5" style="border-bottom: 1px solid #F1F5F9;">' +
            '<span class="text-muted font-size-sm">' + it.name + '</span>' +
            '<strong class="text-dark font-size-sm">' + fmtInr(it.amount) + '</strong>' +
        '</div>';
    }

    if (!breakdownExpanded && activeItems.length > 5) {
        var hiddenCount = activeItems.length - 5;
        breakdownHtml += '<div class="pt-2 text-primary font-size-xs font-weight-semibold cursor-pointer" onclick="toggleBreakdownExpansion()">' +
            '+ ' + hiddenCount + ' more components &or;' +
        '</div>';
    } else if (breakdownExpanded && activeItems.length > 5) {
        breakdownHtml += '<div class="pt-2 text-muted font-size-xs font-weight-semibold cursor-pointer" onclick="toggleBreakdownExpansion()">' +
            '&and; Show less' +
        '</div>';
    }

    if (breakdownContainer) {
        breakdownContainer.innerHTML = breakdownHtml || '<div class="text-muted font-italic font-size-xs py-2">No active fee components</div>';
    }

    var dispElem = document.getElementById('displayTotalAnnual');
    if (dispElem) {
        dispElem.innerText = fmtInr(totalAnnual);
    }
}

// Handle Dynamic Custom Fee Component Submission via AJAX
function handleCustomComponentSubmit(e) {
    e.preventDefault();

    var name = document.getElementById('customCompName').value.trim();
    var code = document.getElementById('customCompCode').value.trim();
    var amount = parseFloat(document.getElementById('customCompAmount').value) || 0;
    var freqSelect = document.getElementById('customCompFreq');
    var billingType = freqSelect.value;
    var freqLabel = freqSelect.options[freqSelect.selectedIndex].text;

    if (!name) {
        alert('Please enter a component name.');
        return;
    }

    var btn = document.getElementById('btnSaveCustomComp');
    btn.disabled = true;
    btn.innerHTML = '<i class="icon-spinner2 spinner mr-1"></i> Adding...';

    fetch('{{ route("owner.fee_components.store") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({
            name: name,
            code: code,
            default_amount: amount,
            billing_type: billingType,
            requirement_type: 'mandatory',
            category: 'extracurricular'
        })
    })
    .then(function(res) { return res.json(); })
    .then(function(data) {
        btn.disabled = false;
        btn.innerHTML = 'Add Component to Table';

        var compId = data.component ? data.component.id : Math.floor(Math.random() * 100000);
        appendComponentRowToTable(compId, name, amount, freqLabel);
        $('#modalAddCustomComponent').modal('hide');
        document.getElementById('customComponentForm').reset();
    })
    .catch(function(err) {
        // Fallback: append client-side row directly
        btn.disabled = false;
        btn.innerHTML = 'Add Component to Table';
        var fallbackId = 'custom_' + Date.now();
        appendComponentRowToTable(fallbackId, name, amount, freqLabel);
        $('#modalAddCustomComponent').modal('hide');
        document.getElementById('customComponentForm').reset();
    });
}

function appendComponentRowToTable(compId, name, amount, freq) {
    var tbody = document.getElementById('componentsTableBody');
    var tr = document.createElement('tr');
    tr.className = 'component-row custom-added-row';
    tr.setAttribute('data-name', name);
    tr.setAttribute('data-icon', 'icon-stars');

    tr.innerHTML = '<input type="hidden" name="components[' + compId + '][id]" value="' + compId + '">' +
        '<td class="py-3 px-2">' +
            '<div class="d-flex align-items-center">' +
                '<div class="component-icon-badge mr-2.5" style="color: #6366F1; background: #EEF2FF;">' +
                '<div class="component-icon-badge mr-2.5" style="color: #0F766E; background: #F0FDFA;">' +
                    '<i class="icon-stars font-size-base"></i>' +
                '</div>' +
                '<span class="font-weight-bold text-dark font-size-sm">' + name + '</span>' +
            '</div>' +
        '</td>' +
        '<td class="py-3 px-2">' +
            '<input type="number" step="0.01" min="0" name="components[' + compId + '][amount]" value="' + amount + '" class="form-control font-weight-bold comp-amount" oninput="recalcFeeMatrix()" style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 14px; height: 42px;">' +
        '</td>' +
        '<td class="py-3 px-2">' +
            '<select name="components[' + compId + '][frequency]" class="form-control font-weight-semibold comp-freq" onchange="recalcFeeMatrix()" style="border-radius: 8px; border: 1.5px solid #E2E8F0; font-size: 13.5px; height: 42px;">' +
                '<option value="Monthly"' + (freq === 'Monthly' ? ' selected' : '') + '>Monthly</option>' +
                '<option value="Quarterly"' + (freq === 'Quarterly' ? ' selected' : '') + '>Quarterly</option>' +
                '<option value="Annual"' + (freq === 'Annual' ? ' selected' : '') + '>Annual</option>' +
            '</select>' +
        '</td>' +
        '<td class="py-3 px-2 text-center">' +
            '<label class="fee-toggle mb-0">' +
                '<input type="checkbox" name="components[' + compId + '][compulsory]" value="1" checked onchange="recalcFeeMatrix()">' +
                '<span class="fee-toggle-slider"></span>' +
            '</label>' +
        '</td>' +
        '<td class="py-3 px-2 text-center">' +
            '<button type="button" class="btn btn-link text-muted p-0 remove-row-btn" onclick="removeDynamicRow(this)" title="Remove component">' +
                '<i class="icon-trash font-size-sm text-danger"></i>' +
            '</button>' +
        '</td>';

    tbody.appendChild(tr);
    recalcFeeMatrix();
}

// Initial calculation on page load
document.addEventListener('DOMContentLoaded', function() {
    recalcFeeMatrix();
});
</script>
@endsection
