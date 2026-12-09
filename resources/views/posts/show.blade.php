@extends('layouts.app')

@section('title', $post->title)
@section('page-title', $post->title)

@section('content')

@php $authUser = session('auth_user'); @endphp

{{-- Back link --}}
<div class="mb-3">
    <a href="{{ route('forums.show', $post->forum_id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Forum
    </a>
</div>

{{-- Flash messages --}}
@if(session('success'))
    <div class="alert-custom alert-success mb-4">
        <i class="bi bi-check-circle-fill"></i> {{ session('success') }}
    </div>
@endif

{{-- Answered banner --}}
@if($post->is_answered)
    <div style="background:linear-gradient(135deg,#f0fdf4,#dcfce7); border:1px solid #86efac; border-radius:12px; padding:12px 20px; margin-bottom:16px; display:flex; align-items:center; gap:10px;">
        <i class="bi bi-check-circle-fill" style="color:#16a34a; font-size:18px;"></i>
        <span style="font-weight:600; color:#15803d;">This question has been answered.</span>
    </div>
@endif

{{-- Post content card --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title" style="font-size:17px; flex:1;">
            {{ $post->title }}
        </div>
        @if($post->is_answered)
            <span style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d; font-size:12px; font-weight:600; padding:3px 10px; border-radius:20px; flex-shrink:0;">
                <i class="bi bi-check-circle-fill"></i> Answered
            </span>
        @endif
    </div>
    <div class="content-card-body">
        {{-- Meta --}}
        <div style="display:flex; gap:16px; font-size:13px; color:#94a3b8; margin-bottom:16px; flex-wrap:wrap;">
            <span><i class="bi bi-person-fill" style="color:#6366f1;"></i> {{ $post->user?->name ?? 'Unknown' }}</span>
            <span><i class="bi bi-clock" style="color:#f97316;"></i> {{ $post->created_at->format('M d, Y H:i') }}</span>
        </div>

        {{-- Content --}}
        <div style="color:#1e293b; line-height:1.7; white-space:pre-wrap;">{{ $post->content }}</div>

        {{-- Vote buttons --}}
        <div style="display:flex; align-items:center; gap:10px; margin-top:20px; padding-top:16px; border-top:1px solid rgba(0,0,0,0.06);">
            <button type="button"
                    class="btn-edit vote-btn"
                    data-post-id="{{ $post->id }}"
                    data-forum-id="{{ $post->forum_id }}"
                    data-vote-type="up"
                    style="background:rgba(99,102,241,0.08); color:#4f46e5; border-color:rgba(99,102,241,0.2);">
                <i class="bi bi-hand-thumbs-up-fill"></i> Upvote
            </button>
            <span id="vote-score"
                  style="font-size:18px; font-weight:700; color:{{ $post->voteScore() >= 0 ? '#4f46e5' : '#ef4444' }}; min-width:32px; text-align:center;"
                  data-post-id="{{ $post->id }}"
                  data-forum-id="{{ $post->forum_id }}">
                {{ $post->voteScore() }}
            </span>
            <button type="button"
                    class="btn-edit vote-btn"
                    data-post-id="{{ $post->id }}"
                    data-forum-id="{{ $post->forum_id }}"
                    data-vote-type="down"
                    style="background:rgba(239,68,68,0.07); color:#ef4444; border-color:rgba(239,68,68,0.2);">
                <i class="bi bi-hand-thumbs-down-fill"></i> Downvote
            </button>
        </div>
    </div>
</div>

{{-- Comments section --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-chat-dots" style="color:#6366f1;"></i>
            Comments
            <span style="background:#f1f5f9; color:#64748b; font-size:12px; font-weight:600; padding:2px 10px; border-radius:20px; margin-left:8px;">
                {{ $comments->total() }}
            </span>
        </div>
    </div>

    @if($comments->isEmpty())
        <div style="text-align:center; padding:40px; color:#94a3b8;">
            <i class="bi bi-chat-left" style="font-size:36px; display:block; margin-bottom:10px;"></i>
            No comments yet. Be the first to reply!
        </div>
    @else
        <div style="display:flex; flex-direction:column; gap:0;">
            @foreach($comments as $comment)
            <div style="padding:16px 20px; border-bottom:1px solid rgba(0,0,0,0.05);
                        {{ $comment->is_best_answer ? 'border-left:4px solid #16a34a; background:linear-gradient(135deg,rgba(240,253,244,0.6),rgba(220,252,231,0.3));' : '' }}">
                <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                    <div style="flex:1; min-width:0;">
                        {{-- Best answer badge --}}
                        @if($comment->is_best_answer)
                            <div style="margin-bottom:8px;">
                                <span style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d; font-size:12px; font-weight:600; padding:3px 10px; border-radius:20px;">
                                    <i class="bi bi-check-circle-fill"></i> Best Answer
                                </span>
                            </div>
                        @endif

                        {{-- Meta --}}
                        <div style="display:flex; gap:12px; font-size:12px; color:#94a3b8; margin-bottom:8px; flex-wrap:wrap;">
                            <span><i class="bi bi-person-fill" style="color:#6366f1;"></i> {{ $comment->user?->name ?? 'Unknown' }}</span>
                            <span><i class="bi bi-clock" style="color:#f97316;"></i> {{ $comment->created_at->format('M d, Y H:i') }}</span>
                        </div>

                        {{-- Content --}}
                        <div style="color:#1e293b; line-height:1.6; white-space:pre-wrap;">{{ $comment->content }}</div>
                    </div>

                    {{-- Mark as best answer --}}
                    @if(!$comment->is_best_answer && ($authUser && ($authUser['id'] == $post->user_id || $authUser['role'] === 'admin')))
                    <div style="flex-shrink:0;">
                        <form method="POST" action="{{ route('comments.bestAnswer', [$post->forum_id, $post->id, $comment->id]) }}">
                            @csrf
                            <button type="submit" class="btn-edit"
                                    style="background:rgba(22,163,74,0.08); color:#16a34a; border-color:rgba(22,163,74,0.2); font-size:12px; padding:5px 12px;"
                                    onclick="return confirm('Mark this comment as the best answer?')">
                                <i class="bi bi-check-circle"></i> Best Answer
                            </button>
                        </form>
                    </div>
                    @endif
                </div>
            </div>
            @endforeach
        </div>

        {{-- Pagination --}}
        @if($comments->hasPages())
        <div style="padding:16px 20px;">
            {{ $comments->links() }}
        </div>
        @endif
    @endif
</div>

{{-- Comment form --}}
<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-reply-fill" style="color:#f97316;"></i>
            Leave a Comment
        </div>
    </div>
    <div class="content-card-body">
        @if($errors->any())
            <div class="alert-custom alert-danger mb-3">
                <i class="bi bi-exclamation-circle-fill"></i>
                <ul style="margin:0; padding-left:16px;">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('comments.store', [$post->forum_id, $post->id]) }}">
            @csrf
            <div class="mb-3">
                <label for="content" class="form-label">Your Comment <span class="text-danger">*</span></label>
                <textarea id="content" name="content" rows="4"
                          class="form-control @error('content') is-invalid @enderror"
                          placeholder="Share your thoughts or answer..." maxlength="5000" required>{{ old('content') }}</textarea>
                @error('content')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn-primary-custom">
                <i class="bi bi-send-fill"></i> Post Comment
            </button>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

    document.querySelectorAll('.vote-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var postId   = btn.dataset.postId;
            var forumId  = btn.dataset.forumId;
            var voteType = btn.dataset.voteType;

            // Disable buttons while request is in flight
            document.querySelectorAll('.vote-btn').forEach(function (b) { b.disabled = true; });

            fetch('/forums/' + forumId + '/posts/' + postId + '/vote', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept':       'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ vote_type: voteType }),
            })
            .then(function (res) {
                if (res.status === 401) { window.location.href = '/login'; return null; }
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (!data) return;

                // Update score
                var scoreEl = document.getElementById('vote-score');
                if (scoreEl) {
                    scoreEl.textContent = data.score;
                    scoreEl.style.color = data.score >= 0 ? '#4f46e5' : '#ef4444';
                }

                // Update button active states
                document.querySelectorAll('.vote-btn').forEach(function (b) {
                    var active = b.dataset.voteType === data.user_vote;
                    if (b.dataset.voteType === 'up') {
                        b.style.background  = active ? 'rgba(99,102,241,0.22)' : 'rgba(99,102,241,0.08)';
                        b.style.borderColor = active ? 'rgba(99,102,241,0.5)'  : 'rgba(99,102,241,0.2)';
                        b.style.fontWeight  = active ? '700' : '600';
                    } else {
                        b.style.background  = active ? 'rgba(239,68,68,0.18)'  : 'rgba(239,68,68,0.07)';
                        b.style.borderColor = active ? 'rgba(239,68,68,0.45)'  : 'rgba(239,68,68,0.2)';
                        b.style.fontWeight  = active ? '700' : '600';
                    }
                    b.disabled = false;
                });
            })
            .catch(function (err) {
                console.error('Vote error:', err);
                document.querySelectorAll('.vote-btn').forEach(function (b) { b.disabled = false; });
            });
        });
    });
});
</script>
@endpush
