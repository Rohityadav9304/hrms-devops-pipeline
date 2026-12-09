@extends('layouts.app')

@section('title', $forum->title)
@section('page-title', 'Forum: ' . $forum->title)

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $forum->title }}</h1>
        @if($forum->description)
            <p class="page-subtitle">{{ $forum->description }}</p>
        @endif
    </div>
    <a href="{{ route('posts.create', $forum->id) }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> New Post
    </a>
</div>

{{-- Back link --}}
<div class="mb-3">
    <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> All Forums
    </a>
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert-custom alert-success mb-4">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif

{{-- Sort tabs --}}
<div class="content-card mb-4">
    <div class="px-4 py-3" style="background:#fafbfc; border-radius:20px;">
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <span style="font-size:13px; color:#64748b; font-weight:500;">Sort by:</span>
            <a href="{{ route('forums.show', $forum->id) }}?sort=newest"
               class="{{ ($sort ?? 'newest') === 'newest' ? 'btn-primary-custom' : 'btn-edit' }}"
               style="{{ ($sort ?? 'newest') === 'newest' ? '' : 'background:rgba(99,102,241,0.07); color:#4f46e5; border-color:rgba(99,102,241,0.2);' }} box-shadow:none;">
                <i class="bi bi-clock"></i> Newest
            </a>
            <a href="{{ route('forums.show', $forum->id) }}?sort=popular"
               class="{{ ($sort ?? 'newest') === 'popular' ? 'btn-primary-custom' : 'btn-edit' }}"
               style="{{ ($sort ?? 'newest') === 'popular' ? '' : 'background:rgba(99,102,241,0.07); color:#4f46e5; border-color:rgba(99,102,241,0.2);' }} box-shadow:none;">
                <i class="bi bi-fire"></i> Popular
            </a>
        </div>
    </div>
</div>

{{-- Post list --}}
@if($posts->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-chat-left-text" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No posts yet.
            <a href="{{ route('posts.create', $forum->id) }}" style="color:#6366f1;">Start the first discussion.</a>
        </div>
    </div>
@else
    <div style="display:flex; flex-direction:column; gap:12px;">
        @foreach($posts as $post)
        <div class="content-card">
            <div class="content-card-body" style="padding:16px 20px;">
                <div style="display:flex; align-items:flex-start; gap:12px;">
                    {{-- Vote score --}}
                    <div style="display:flex; flex-direction:column; align-items:center; min-width:48px; padding-top:2px;">
                        <span style="font-size:20px; font-weight:700; color:{{ $post->voteScore() >= 0 ? '#4f46e5' : '#ef4444' }};">
                            {{ $post->voteScore() }}
                        </span>
                        <span style="font-size:11px; color:#94a3b8;">votes</span>
                    </div>

                    {{-- Post info --}}
                    <div style="flex:1; min-width:0;">
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:4px;">
                            <a href="{{ route('posts.show', [$forum->id, $post->id]) }}"
                               style="font-size:15px; font-weight:600; color:#1e293b; text-decoration:none;">
                                {{ $post->title }}
                            </a>
                            @if($post->is_answered)
                                <span style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d; font-size:11px; font-weight:600; padding:2px 8px; border-radius:20px;">
                                    <i class="bi bi-check-circle-fill"></i> Answered
                                </span>
                            @endif
                        </div>
                        <div style="font-size:12px; color:#94a3b8; display:flex; gap:12px; flex-wrap:wrap;">
                            <span><i class="bi bi-person-fill" style="color:#6366f1;"></i> {{ $post->user?->name ?? 'Unknown' }}</span>
                            <span><i class="bi bi-clock" style="color:#f97316;"></i> {{ $post->created_at->format('M d, Y H:i') }}</span>
                            <span>
                                <i class="bi bi-chat-dots" style="color:#6366f1;"></i>
                                {{ $post->comments_count ?? $post->comments->count() }} comments
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>

    {{-- Pagination --}}
    <div class="mt-4">
        {{ $posts->appends(['sort' => $sort])->links() }}
    </div>
@endif

@endsection
