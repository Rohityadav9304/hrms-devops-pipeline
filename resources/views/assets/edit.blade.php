@extends('layouts.app')

@section('title', 'Edit Asset')
@section('page-title', 'Edit Asset')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Asset</h1>
        <p class="page-subtitle">Update the details for this asset.</p>
    </div>
    <a href="{{ route('assets.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Assets
    </a>
</div>

<div class="content-card" style="max-width:720px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-box-seam-fill" style="color:#6366f1;"></i>
            Asset Information
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('assets.update', $asset->id) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">

                {{-- Name --}}
                <div class="col-md-6">
                    <label for="name" class="form-label">Asset Name <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name"
                           class="form-control @error('name') is-invalid @enderror"
                           value="{{ old('name', $asset->name) }}" placeholder="e.g. Dell Laptop">
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Category --}}
                <div class="col-md-6">
                    <label for="category" class="form-label">Category <span class="text-danger">*</span></label>
                    <select id="category" name="category"
                            class="form-control @error('category') is-invalid @enderror">
                        <option value="">— Select Category —</option>
                        @foreach(['Electronics', 'Accessories', 'Furniture', 'Other'] as $cat)
                            <option value="{{ $cat }}" {{ old('category', $asset->category) === $cat ? 'selected' : '' }}>
                                {{ $cat }}
                            </option>
                        @endforeach
                    </select>
                    @error('category')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Brand --}}
                <div class="col-md-6">
                    <label for="brand" class="form-label">Brand</label>
                    <input type="text" id="brand" name="brand"
                           class="form-control @error('brand') is-invalid @enderror"
                           value="{{ old('brand', $asset->brand) }}" placeholder="e.g. Dell">
                    @error('brand')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Model --}}
                <div class="col-md-6">
                    <label for="model" class="form-label">Model</label>
                    <input type="text" id="model" name="model"
                           class="form-control @error('model') is-invalid @enderror"
                           value="{{ old('model', $asset->model) }}" placeholder="e.g. XPS 15">
                    @error('model')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Serial Number --}}
                <div class="col-md-6">
                    <label for="serial_number" class="form-label">Serial Number <span class="text-danger">*</span></label>
                    <input type="text" id="serial_number" name="serial_number"
                           class="form-control @error('serial_number') is-invalid @enderror"
                           value="{{ old('serial_number', $asset->serial_number) }}" placeholder="e.g. SN-2024-001">
                    @error('serial_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Status --}}
                <div class="col-md-6">
                    <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                    <select id="status" name="status"
                            class="form-control @error('status') is-invalid @enderror">
                        <option value="">— Select Status —</option>
                        @foreach(['Available', 'Assigned', 'In Repair', 'Retired'] as $st)
                            <option value="{{ $st }}" {{ old('status', $asset->status) === $st ? 'selected' : '' }}>
                                {{ $st }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Purchase Date --}}
                <div class="col-md-6">
                    <label for="purchase_date" class="form-label">Purchase Date</label>
                    <input type="date" id="purchase_date" name="purchase_date"
                           class="form-control @error('purchase_date') is-invalid @enderror"
                           value="{{ old('purchase_date', $asset->purchase_date ? \Carbon\Carbon::parse($asset->purchase_date)->format('Y-m-d') : '') }}">
                    @error('purchase_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Asset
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
