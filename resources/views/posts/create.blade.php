@extends('layouts.app')

@section('title', 'New Post')
@section('page-title', 'New Post')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">New Post</h1>
        <p class="page-subtitle">Start a discussion in <strong>{{ $forum->title }}</strong>.</p>
    </div>
    <a href="{{ route('forums.show', $forum->id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Forum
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

<div class="content-card" style="max-width:800px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-pencil-fill" style="color:#6366f1;"></i>
            Post Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('posts.store', $forum->id) }}">
            @csrf

            <div class="row g-3">
                <div class="col-12">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" placeholder="What's your question or topic?" maxlength="200" required>
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                    <textarea id="content" name="content" rows="8"
                              class="form-control @error('content') is-invalid @enderror"
                              placeholder="Describe your question or topic in detail...">{{ old('content') }}</textarea>
                    @error('content')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-send-fill"></i> Post
                </button>
                <a href="{{ route('forums.show', $forum->id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
