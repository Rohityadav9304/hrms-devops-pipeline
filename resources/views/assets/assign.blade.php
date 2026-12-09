@extends('layouts.app')

@section('title', 'Assign Asset')
@section('page-title', 'Assign Asset')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Assign Asset</h1>
        <p class="page-subtitle">Assign this asset to an employee.</p>
    </div>
    <a href="{{ route('assets.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Assets
    </a>
</div>

{{-- Asset context --}}
<div class="content-card" style="max-width:720px; margin-bottom:1.25rem;">
    <div class="content-card-body" style="padding:1rem 1.5rem;">
        <div class="d-flex align-items-center gap-3">
            <i class="bi bi-box-seam-fill" style="font-size:1.5rem; color:#6366f1;"></i>
            <div>
                <div style="font-weight:600; font-size:1rem;">{{ $asset->name }}</div>
                <div style="font-size:0.85rem; color:#64748b;">Serial: {{ $asset->serial_number }}</div>
            </div>
        </div>
    </div>
</div>

<div class="content-card" style="max-width:720px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-person-check-fill" style="color:#6366f1;"></i>
            Assignment Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('assets.storeAssignment', $asset->id) }}">
            @csrf

            <div class="row g-3">

                {{-- Employee --}}
                <div class="col-md-12">
                    <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                    <select id="employee_id" name="employee_id"
                            class="form-control @error('employee_id') is-invalid @enderror">
                        <option value="">— Select Employee —</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}"
                                {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('employee_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Assigned Date --}}
                <div class="col-md-6">
                    <label for="assigned_date" class="form-label">Assigned Date <span class="text-danger">*</span></label>
                    <input type="date" id="assigned_date" name="assigned_date"
                           class="form-control @error('assigned_date') is-invalid @enderror"
                           value="{{ old('assigned_date', date('Y-m-d')) }}">
                    @error('assigned_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Notes --}}
                <div class="col-md-12">
                    <label for="notes" class="form-label">Notes</label>
                    <textarea id="notes" name="notes" rows="3"
                              class="form-control @error('notes') is-invalid @enderror"
                              placeholder="Optional notes about this assignment...">{{ old('notes') }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Assign Asset
                </button>
                <a href="{{ route('assets.index') }}"
                   class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
