@extends('layouts.app')

@section('title', 'Edit Forum')
@section('page-title', 'Edit Forum')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Forum</h1>
        <p class="page-subtitle">Update details for <strong>{{ $forum->title }}</strong>.</p>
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
            <i class="bi bi-pencil-square" style="color:#6366f1;"></i>
            Forum Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('forums.update', $forum->id) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-12">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $forum->title) }}" maxlength="150" required>
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="4"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Briefly describe what this forum is about...">{{ old('description', $forum->description) }}</textarea>
                    @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Forum
                </button>
                <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
