@extends('layouts.app')

@section('title', $announcement->title)
@section('page-title', 'Announcement Detail')

@section('styles')
<style>
.announcement-type-badge {
    display: inline-block;
    padding: 4px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.4px;
    text-transform: uppercase;
}
.badge-announcement { background: rgba(79,70,229,0.12); color: #4f46e5; }
.badge-event        { background: rgba(249,115,22,0.12); color: #f97316; }
.badge-notice       { background: rgba(225,29,72,0.12);  color: #e11d48; }
</style>
@endsection

@section('content')

@php
    $authUser = session('auth_user');
    $isAdmin  = $authUser['role'] === 'admin';

    $badgeClass = match($announcement->type) {
        'Event'  => 'badge-event',
        'Notice' => 'badge-notice',
        default  => 'badge-announcement',
    };
@endphp

{{-- Back link --}}
<div class="mb-3">
    <a href="{{ route('announcements.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Announcements
    </a>
</div>

{{-- Main content card --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div style="display:flex; align-items:center; gap:10px; flex:1; min-width:0; flex-wrap:wrap;">
            @if($announcement->is_pinned)
                <span title="Pinned" style="font-size:18px; flex-shrink:0;">📌</span>
            @endif
            <div class="content-card-title" style="font-size:18px; flex:1;">
                {{ $announcement->title }}
            </div>
            <span class="announcement-type-badge {{ $badgeClass }}">
                {{ $announcement->type }}
            </span>
        </div>

        @if($isAdmin)
        <div style="display:flex; gap:8px; align-items:center; flex-shrink:0;">
            <a href="{{ route('announcements.edit', $announcement->id) }}" class="btn-edit">
                <i class="bi bi-pencil-fill"></i> Edit
            </a>
            <form method="POST" action="{{ route('announcements.destroy', $announcement->id) }}" style="display:inline;">
                @method('DELETE')
                @csrf
                <button type="submit" class="btn-delete"
                        onclick="return confirm('Delete announcement &quot;{{ addslashes($announcement->title) }}&quot;? This cannot be undone.')">
                    <i class="bi bi-trash-fill"></i> Delete
                </button>
            </form>
        </div>
        @endif
    </div>

    <div class="content-card-body">
        {{-- Meta row --}}
        <div style="display:flex; flex-wrap:wrap; gap:20px; margin-bottom:24px; padding-bottom:20px; border-bottom:1px solid rgba(0,0,0,0.06);">
            <div>
                <div style="font-size:12px; color:#94a3b8; font-weight:500; margin-bottom:3px;">Date</div>
                <div style="font-size:14px; font-weight:600; color:#1e293b;">
                    <i class="bi bi-calendar-event" style="color:#6366f1;"></i>
                    {{ $announcement->created_at->format('M d, Y') }}
                </div>
            </div>
            <div>
                <div style="font-size:12px; color:#94a3b8; font-weight:500; margin-bottom:3px;">Posted By</div>
                <div style="font-size:14px; font-weight:600; color:#1e293b;">
                    <i class="bi bi-person-fill" style="color:#6366f1;"></i>
                    {{ $announcement->creator->name ?? 'Unknown' }}
                </div>
            </div>
            <div>
                <div style="font-size:12px; color:#94a3b8; font-weight:500; margin-bottom:3px;">Visibility</div>
                <div style="font-size:14px; font-weight:600; color:#1e293b;">
                    <i class="bi bi-eye-fill" style="color:#6366f1;"></i>
                    {{ $announcement->visibility }}
                </div>
            </div>
            @if($announcement->is_pinned)
            <div>
                <div style="font-size:12px; color:#94a3b8; font-weight:500; margin-bottom:3px;">Status</div>
                <div style="font-size:14px; font-weight:600; color:#4f46e5;">
                    <i class="bi bi-pin-angle-fill"></i> Pinned
                </div>
            </div>
            @endif
        </div>

        {{-- Full content --}}
        <div style="font-size:15px; color:#374151; line-height:1.75; white-space:pre-wrap;">{{ $announcement->content }}</div>
    </div>
</div>

@endsection
