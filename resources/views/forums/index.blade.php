@extends('layouts.app')

@section('title', 'Forums')
@section('page-title', 'Discussion Forums')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Discussion Forums</h1>
        <p class="page-subtitle">Browse and participate in company discussions.</p>
    </div>
    @if(session('auth_user.role') === 'admin')
    <a href="{{ route('forums.create') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> New Forum
    </a>
    @endif
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert-custom alert-success mb-4">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif
@if(session('error'))
    <div class="alert-custom alert-danger mb-4">
        <i class="bi bi-exclamation-circle-fill"></i> {{ session('error') }}
    </div>
@endif

@if($forums->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-chat-square-text" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No forums yet.
            @if(session('auth_user.role') === 'admin')
                <a href="{{ route('forums.create') }}" style="color:#6366f1;">Create the first one.</a>
            @endif
        </div>
    </div>
@else
    <div class="row g-3">
        @foreach($forums as $forum)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="content-card h-100" style="display:flex; flex-direction:column;">
                <div class="content-card-header" style="flex-shrink:0;">
                    <div class="content-card-title" style="font-size:15px; font-weight:600; color:#1e293b; flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        <i class="bi bi-chat-square-dots" style="color:#6366f1;"></i>
                        {{ $forum->title }}
                    </div>
                    <span style="background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8; font-size:12px; font-weight:600; padding:3px 10px; border-radius:20px; flex-shrink:0;">
                        {{ $forum->posts_count ?? $forum->posts->count() }} posts
                    </span>
                </div>
                <div class="content-card-body" style="flex:1; display:flex; flex-direction:column; gap:10px;">
                    <p style="color:#64748b; font-size:13px; margin:0; flex:1;">
                        {{ $forum->description ?? 'No description.' }}
                    </p>
                    <div style="display:flex; gap:6px; margin-top:auto; padding-top:10px; border-top:1px solid rgba(0,0,0,0.06); flex-wrap:wrap;">
                        <a href="{{ route('forums.show', $forum->id) }}" class="btn-edit">
                            <i class="bi bi-eye-fill"></i> View Forum
                        </a>
                        @if(session('auth_user.role') === 'admin')
                        <a href="{{ route('forums.edit', $forum->id) }}" class="btn-edit">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('forums.destroy', $forum->id) }}" style="display:inline;">
                            @method('DELETE')
                            @csrf
                            <button type="submit" class="btn-delete"
                                    onclick="return confirm('Delete forum &quot;{{ addslashes($forum->title) }}&quot;? This will also delete all posts and comments.')">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
@endif

@endsection
