@extends('layouts.master')
@section('page_title', 'School Store & Inventory Management')

@section('content')
<div class="content pt-2 pb-5">

    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap" style="gap: 12px;">
        <div>
            <h2 class="font-weight-bold text-dark mb-1" style="font-size: 22px;">
                <i class="icon-box mr-2 text-primary"></i> School Store &amp; Inventory Control
            </h2>
            <p class="text-muted mb-0 font-size-sm">
                Track uniforms, textbooks, lab consumables, stationery, and fixed campus assets with low-stock reorder alerts.
            </p>
        </div>
    </div>

    {{-- KPI Summary --}}
    <div class="row mb-4">
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Catalog Items (SKUs)</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0">{{ $skuCount }}</h3>
                <div class="font-size-xs text-muted mt-1">Tracked stock items</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Total Units In Store</span>
                <h3 class="font-weight-bold text-primary mt-2 mb-0">{{ number_format($totalUnits) }}</h3>
                <div class="font-size-xs text-muted mt-1">Available physical stock</div>
            </div>
        </div>
        <div class="col-md-3 mb-3 mb-md-0">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Stock Valuation</span>
                <h3 class="font-weight-bold text-dark mt-2 mb-0 font-monospace">₹{{ number_format($totalValuation, 2) }}</h3>
                <div class="font-size-xs text-muted mt-1">Estimated store value</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border shadow-sm p-3 h-100">
                <span class="text-uppercase font-size-xs font-weight-bold text-muted">Low Stock Alerts</span>
                <h3 class="font-weight-bold {{ $lowStockCount > 0 ? 'text-danger' : 'text-success' }} mt-2 mb-0">{{ $lowStockCount }}</h3>
                <div class="font-size-xs text-muted mt-1">At or below reorder threshold</div>
            </div>
        </div>
    </div>

    {{-- Add Inventory Item --}}
    <div class="card border shadow-sm mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Add New Inventory Item</h5>
        </div>
        <div class="card-body p-4">
            <form method="POST" action="{{ route('erp.inventory.store') }}">
                @csrf
                <div class="row">
                    <div class="col-md-3 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Item Name *</label>
                        <input type="text" name="name" required class="form-control form-control-sm" placeholder="e.g. A4 Examination Register">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">SKU / Code</label>
                        <input type="text" name="sku" class="form-control form-control-sm" placeholder="STR-101">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Category *</label>
                        <select name="category" required class="form-control form-control-sm">
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-1 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Qty *</label>
                        <input type="number" name="quantity" required min="0" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-2 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Unit Price (₹)</label>
                        <input type="number" name="unit_price" min="0" step="0.01" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-1 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Reorder</label>
                        <input type="number" name="reorder_level" min="0" value="10" class="form-control form-control-sm">
                    </div>
                    <div class="col-md-1 form-group mb-3">
                        <label class="font-size-xs font-weight-semibold text-dark mb-1">Room/Shelf</label>
                        <input type="text" name="location" class="form-control form-control-sm" placeholder="Store A">
                    </div>
                </div>
                <div class="text-right">
                    <button type="submit" class="btn btn-primary btn-sm font-weight-semibold">Add Store Item</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Inventory Stock Register --}}
    <div class="card border shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center flex-wrap" style="gap: 10px;">
            <h5 class="font-weight-bold text-dark mb-0 font-size-base">Inventory Ledger</h5>
            <form method="GET" action="{{ route('erp.inventory.index') }}" class="d-flex align-items-center" style="gap: 8px;">
                <select name="category" class="form-control form-control-sm">
                    <option value="all" {{ $category === 'all' ? 'selected' : '' }}>All Categories</option>
                    @foreach($categories as $key => $label)
                        <option value="{{ $key }}" {{ $category === $key ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <label class="mb-0 font-size-xs text-muted d-flex align-items-center" style="gap: 4px; white-space: nowrap;">
                    <input type="checkbox" name="low_stock" value="1" {{ $lowOnly ? 'checked' : '' }}> Low Stock
                </label>
                <input type="text" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search SKU or name">
                <button type="submit" class="btn btn-sm btn-dark">Filter</button>
            </form>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="bg-light font-size-xs text-uppercase text-muted">
                    <tr>
                        <th>SKU &amp; Item</th>
                        <th>Category</th>
                        <th>Stock On Hand</th>
                        <th>Unit Price</th>
                        <th>Stock Adjustment</th>
                        <th class="text-right">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $item)
                        <tr>
                            <td>
                                <div class="font-weight-semibold text-dark">{{ $item->name }}</div>
                                <div class="font-size-xs text-muted">{{ $item->sku ?: 'NO-SKU' }}@if($item->location) &bull; {{ $item->location }}@endif</div>
                            </td>
                            <td class="font-size-xs text-muted">{{ $categories[$item->category] ?? ucfirst($item->category) }}</td>
                            <td>
                                <span class="badge {{ $item->isLowStock() ? 'badge-danger' : 'badge-success' }} font-size-xs">
                                    {{ $item->quantity }} units
                                </span>
                                @if($item->isLowStock())
                                    <div class="font-size-xs text-danger mt-1">Below reorder ({{ $item->reorder_level }})</div>
                                @endif
                            </td>
                            <td class="font-monospace font-size-sm">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td>
                                <form method="POST" action="{{ route('erp.inventory.adjust', $item->id) }}" class="d-flex align-items-center" style="gap: 6px;">
                                    @csrf
                                    <select name="adjustment_type" class="form-control form-control-sm" style="width: 100px;">
                                        <option value="add">+ Add</option>
                                        <option value="issue">- Issue</option>
                                        <option value="set">= Set</option>
                                    </select>
                                    <input type="number" name="delta" min="0" value="1" required class="form-control form-control-sm" style="width: 75px;">
                                    <button type="submit" class="btn btn-xs btn-dark">Apply</button>
                                </form>
                            </td>
                            <td class="text-right">
                                <form method="POST" action="{{ route('erp.inventory.destroy', $item->id) }}" class="d-inline" onsubmit="return confirm('Delete this item?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-xs btn-outline-danger">Remove</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No store inventory items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
