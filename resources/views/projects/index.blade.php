@extends('layouts.app')

@section('title', 'Projects')
@section('page-title', 'Projects')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Projects</h1>
        <p class="page-subtitle">Track and manage all organisation projects.</p>
    </div>
    @if(session('auth_user.role') === 'admin')
    <a href="{{ route('projects.create') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> Create Project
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

{{-- Filter bar --}}
<div class="content-card mb-4">
    <div class="px-4 py-3" style="background:#fafbfc; border-radius:20px;">
        <form method="GET" action="{{ route('projects.index') }}" class="search-bar">
            <div style="min-width:180px;">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Active"     {{ request('status') === 'Active'     ? 'selected' : '' }}>Active</option>
                    <option value="Completed"  {{ request('status') === 'Completed'  ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
            <button type="submit" class="btn-primary-custom" style="box-shadow:none;">
                <i class="bi bi-funnel-fill"></i> Filter
            </button>
            <a href="{{ route('projects.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        </form>
    </div>
</div>

{{-- Project cards grid --}}
@if($projects->isEmpty())
    <div class="content-card">
        <div style="text-align:center; padding:64px; color:#94a3b8;">
            <i class="bi bi-folder2-open" style="font-size:48px; display:block; margin-bottom:12px;"></i>
            No projects found.
            @if(session('auth_user.role') === 'admin')
                <a href="{{ route('projects.create') }}" style="color:#6366f1;">Create the first one.</a>
            @endif
        </div>
    </div>
@else
    <div class="row g-4">
        @foreach($projects as $project)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="content-card h-100" style="display:flex; flex-direction:column;">
                <div class="content-card-header" style="flex-shrink:0;">
                    <div class="content-card-title" style="font-size:15px; font-weight:600; color:#1e293b; flex:1; min-width:0; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                        {{ $project->name }}
                    </div>
                    @if($project->status === 'Active')
                        <span class="status-badge" style="background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8; flex-shrink:0;">Active</span>
                    @else
                        <span class="status-badge" style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d; flex-shrink:0;">Completed</span>
                    @endif
                </div>

                <div class="content-card-body" style="flex:1; display:flex; flex-direction:column; gap:10px;">
                    {{-- Dates --}}
                    <div style="display:flex; gap:16px; font-size:13px; color:#64748b;">
                        <span><i class="bi bi-calendar-event" style="color:#6366f1;"></i> {{ \Carbon\Carbon::parse($project->start_date)->format('M d, Y') }}</span>
                        <span><i class="bi bi-calendar-check" style="color:#f97316;"></i> {{ \Carbon\Carbon::parse($project->end_date)->format('M d, Y') }}</span>
                    </div>

                    {{-- Progress bar --}}
                    @php
                        $total     = $project->tasks->count();
                        $completed = $project->tasks->where('status', 'Completed')->count();
                        $pct       = $total > 0 ? (int) floor(($completed / $total) * 100) : 0;
                    @endphp
                    <div>
                        <div style="display:flex; justify-content:space-between; font-size:12px; color:#64748b; margin-bottom:4px;">
                            <span>Progress</span>
                            <span>{{ $pct }}%</span>
                        </div>
                        <div style="background:#f1f5f9; border-radius:99px; height:8px; overflow:hidden;">
                            <div style="width:{{ $pct }}%; background:{{ $pct === 100 ? '#10b981' : 'linear-gradient(90deg,#6366f1,#f97316)' }}; height:100%; border-radius:99px; transition:width 0.4s;"></div>
                        </div>
                    </div>

                    {{-- Task count --}}
                    <div style="font-size:13px; color:#64748b;">
                        <i class="bi bi-list-task" style="color:#6366f1;"></i>
                        {{ $total }} {{ Str::plural('task', $total) }}
                        @if($total > 0)
                            &mdash; {{ $completed }} completed
                        @endif
                    </div>

                    {{-- Actions --}}
                    <div style="display:flex; gap:6px; margin-top:auto; padding-top:10px; border-top:1px solid rgba(0,0,0,0.06); flex-wrap:wrap;">
                        <a href="{{ route('projects.show', $project->id) }}" class="btn-edit">
                            <i class="bi bi-eye-fill"></i> View
                        </a>
                        @if(session('auth_user.role') === 'admin')
                        <a href="{{ route('projects.edit', $project->id) }}" class="btn-edit">
                            <i class="bi bi-pencil-fill"></i> Edit
                        </a>
                        <form method="POST" action="{{ route('projects.destroy', $project->id) }}" style="display:inline;">
                            @method('DELETE')
                            @csrf
                            <button type="submit" class="btn-delete"
                                    onclick="return confirm('Delete project &quot;{{ addslashes($project->name) }}&quot;? This will also delete all its tasks and cannot be undone.')">
                                <i class="bi bi-trash-fill"></i> Delete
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

@section('styles')
<style>
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }
</style>
@endsection
