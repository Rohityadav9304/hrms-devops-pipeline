@extends('layouts.app')

@section('title', 'Edit Employee')
@section('page-title', 'Edit Employee')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Employee</h1>
        <p class="page-subtitle">Update the details for <strong>{{ $employee['name'] }}</strong>.</p>
    </div>
    <a href="{{ route('employees.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Dashboard
    </a>
</div>

<div class="content-card" style="max-width:720px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-pencil-square" style="color:#6366f1;"></i>
            Employee Information
        </div>
        <span class="emp-id-badge">
            EMP-{{ str_pad($employee['display_id'], 4, '0', STR_PAD_LEFT) }}
        </span>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('employees.update', $employee['id']) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                {{-- Name --}}
                <div class="col-md-6">
                    <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $employee['name']) }}" placeholder="e.g. Jane Smith">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Email --}}
                <div class="col-md-6">
                    <label for="email" class="form-label">Email Address <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email"
                           class="form-control @error('email') is-invalid @enderror"
                           value="{{ old('email', $employee['email']) }}" placeholder="e.g. jane@company.com">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Department --}}
                <div class="col-md-6">
                    <label for="department" class="form-label">Department <span class="text-danger">*</span></label>
                    <input type="text" id="department" name="department"
                           class="form-control @error('department') is-invalid @enderror"
                           value="{{ old('department', $employee['department']) }}" placeholder="e.g. Engineering">
                    @error('department')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Designation --}}
                <div class="col-md-6">
                    <label for="designation" class="form-label">Designation <span class="text-danger">*</span></label>
                    <input type="text" id="designation" name="designation"
                           class="form-control @error('designation') is-invalid @enderror"
                           value="{{ old('designation', $employee['designation']) }}" placeholder="e.g. Senior Engineer">
                    @error('designation')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Salary --}}
                <div class="col-md-6">
                    <label for="salary" class="form-label">Salary (USD) <span class="text-danger">*</span></label>
                    <input type="number" id="salary" name="salary" min="0" step="0.01"
                           class="form-control @error('salary') is-invalid @enderror"
                           value="{{ old('salary', $employee['salary']) }}" placeholder="e.g. 75000">
                    @error('salary')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Joining Date --}}
                <div class="col-md-6">
                    <label for="joining_date" class="form-label">Joining Date <span class="text-danger">*</span></label>
                    <input type="date" id="joining_date" name="joining_date"
                           class="form-control @error('joining_date') is-invalid @enderror"
                           value="{{ old('joining_date', $employee['joining_date']) }}">
                    @error('joining_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Employee
                </button>
                <a href="{{ route('employees.index') }}"
                   class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
