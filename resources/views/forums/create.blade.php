@extends('layouts.app')

@section('title', 'Create Forum')
@section('page-title', 'Create Forum')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Create Forum</h1>
        <p class="page-subtitle">Set up a new discussion category.</p>
    </div>
    <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Forums
    </a>
</div>

@if($errors->any())
    <div class="alert-custom alert-danger mb-4">
        <i class="bi bi-exclamation-circle-fill"></i>
        <ul style="margin:0; padding-left:16px;">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="content-card" style="max-width:700px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-chat-square-dots" style="color:#6366f1;"></i>
            Forum Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('forums.store') }}">
            @csrf

            <div class="row g-3">
                <div class="col-12">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" placeholder="e.g. General Discussion" maxlength="150" required>
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="4"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Briefly describe what this forum is about...">{{ old('description') }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Create Forum
                </button>
                <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
