@extends('layouts.app')

@section('title', 'Announcements')
@section('page-title', 'Announcements')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Announcements</h1>
        <p class="page-subtitle">Company news, events, and notices.</p>
    </div>
    @if(session('auth_user.role') === 'admin')
    <a href="{{ route('announcements.create') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> New Announcement
    </a>
    @endif
</div>

{{-- Type filter bar --}}
<div class="content-card mb-4">
    <div class="px-4 py-3" style="background:#fafbfc; border-radius:20px;">
        <form method="GET" action="{{ route('announcements.index') }}" class="search-bar">
            @php
                $filters = [
                    ''             => 'All',
                    'Announcement' => 'Announcement',
                    'Event'        => 'Event',
                    'Notice'       => 'Notice',
                ];
            @endphp
            @foreach($filters as $value => $label)
                @php $isActive = ($typeFilter ?? '') === $value; @endphp
                <button type="submit" name="type" value="{{ $value }}"
                        class="{{ $isActive ? 'btn-primary-custom' : 'btn-edit' }}"
                        style="{{ $isActive ? '' : 'background:rgba(99,102,241,0.07); color:#4f46e5; border-color:rgba(99,102,241,0.2);' }} box-shadow:none;">
                    {{ $label }}
                </button>
            @endforeach
        </form>
    </div>
</div>

{{-- Announcement list --}}
@if($announcements->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-megaphone" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No announcements found.
            @if(session('auth_user.role') === 'admin')
                <a href="{{ route('announcements.create') }}" style="color:#6366f1;">Create the first one.</a>
            @endif
        </div>
    </div>
@else
    <div style="display:flex; flex-direction:column; gap:16px;">
        @foreach($announcements as $a)
            <div>
                @include('announcements._card', ['announcement' => $a])

                @if(session('auth_user.role') === 'admin')
                @php $isExpired = $a->expiry_date && $a->expiry_date->isPast(); @endphp
                <div style="display:flex; gap:8px; flex-wrap:wrap; padding:10px 4px 4px;">
                    {{-- Status badge --}}
                    @if($isExpired)
                        <span style="background:#fee2e2; color:#dc2626; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px;">
                            <i class="bi bi-clock-history"></i> Expired
                        </span>
                    @elseif($a->is_active)
                        <span style="background:#dcfce7; color:#16a34a; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px;">
                            <i class="bi bi-check-circle-fill"></i> Active
                        </span>
                    @else
                        <span style="background:#f1f5f9; color:#64748b; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; display:inline-flex; align-items:center; gap:5px;">
                            <i class="bi bi-dash-circle-fill"></i> Inactive
                        </span>
                    @endif
                    @if($a->expiry_date && !$isExpired)
                        <span style="font-size:0.75rem; color:#64748b; display:inline-flex; align-items:center;">Expires {{ $a->expiry_date->format('Y-m-d') }}</span>
                    @endif
                    <a href="{{ route('announcements.edit', $a->id) }}" class="btn-edit">
                        <i class="bi bi-pencil-fill"></i> Edit
                    </a>

                    <form method="POST" action="{{ route('announcements.destroy', $a->id) }}" style="display:inline;">
                        @method('DELETE')
                        @csrf
                        <button type="submit" class="btn-delete"
                                onclick="return confirm('Delete announcement &quot;{{ addslashes($a->title) }}&quot;? This cannot be undone.')">
                            <i class="bi bi-trash-fill"></i> Delete
                        </button>
                    </form>

                    {{-- Active toggle: disabled when expired --}}
                    @if($isExpired)
                        <button type="button" class="btn-edit" disabled
                                style="background:rgba(100,116,139,0.07); color:#94a3b8; border-color:rgba(100,116,139,0.15); cursor:not-allowed; opacity:0.6;"
                                title="Clear expiry date to re-activate">
                            <i class="bi bi-eye-slash-fill"></i> Inactive
                        </button>
                    @else
                        <form method="POST" action="{{ route('announcements.toggleActive', $a->id) }}" style="display:inline;">
                            @method('PATCH')
                            @csrf
                            <button type="submit"
                                    class="btn-edit"
                                    style="{{ $a->is_active ? 'background:rgba(16,185,129,0.1); color:#059669; border-color:rgba(16,185,129,0.25);' : 'background:rgba(100,116,139,0.1); color:#64748b; border-color:rgba(100,116,139,0.2);' }}"
                                    title="{{ $a->is_active ? 'Deactivate' : 'Activate' }}">
                                <i class="bi bi-{{ $a->is_active ? 'eye-fill' : 'eye-slash-fill' }}"></i>
                                {{ $a->is_active ? 'Active' : 'Inactive' }}
                            </button>
                        </form>
                    @endif

                    <form method="POST" action="{{ route('announcements.togglePin', $a->id) }}" style="display:inline;">
                        @method('PATCH')
                        @csrf
                        <button type="submit"
                                class="btn-edit"
                                style="{{ $a->is_pinned ? 'background:rgba(79,70,229,0.12); color:#4f46e5; border-color:rgba(79,70,229,0.25);' : 'background:rgba(100,116,139,0.1); color:#64748b; border-color:rgba(100,116,139,0.2);' }}"
                                title="{{ $a->is_pinned ? 'Unpin' : 'Pin' }}">
                            <i class="bi bi-pin{{ $a->is_pinned ? '-fill' : '' }}"></i>
                            {{ $a->is_pinned ? 'Pinned' : 'Pin' }}
                        </button>
                    </form>
                </div>
                @endif
            </div>
        @endforeach
    </div>
@endif

@endsection
