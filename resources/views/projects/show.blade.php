@extends('layouts.app')

@section('title', $project->name)
@section('page-title', 'Project Detail')

@section('styles')
<style>
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }
.task-section { border-top: 1px solid rgba(0,0,0,0.06); padding-top: 16px; margin-top: 16px; }
</style>
@endsection

@section('content')

@php $authUser = session('auth_user'); @endphp

{{-- Back link --}}
<div class="mb-3">
    <a href="{{ route('projects.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Projects
    </a>
</div>

{{-- ── Project metadata card ──────────────────────────────────── --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title" style="font-size:18px; flex:1;">
            <i class="bi bi-folder2-open" style="color:#6366f1;"></i>
            {{ $project->name }}
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            @if($project->status === 'Active')
                <span class="status-badge" style="background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8;">Active</span>
            @else
                <span class="status-badge" style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d;">Completed</span>
            @endif
            @if($isAdmin)
                <a href="{{ route('projects.edit', $project->id) }}" class="btn-edit">
                    <i class="bi bi-pencil-fill"></i> Edit
                </a>
            @endif
        </div>
    </div>
    <div class="content-card-body">
        <div class="row g-3">
            @if($project->description)
            <div class="col-12">
                <div style="font-size:13px; color:#64748b; font-weight:500; margin-bottom:4px;">Description</div>
                <p style="color:#1e293b; margin:0;">{{ $project->description }}</p>
            </div>
            @endif

            <div class="col-sm-6 col-md-3">
                <div style="font-size:13px; color:#64748b; font-weight:500; margin-bottom:4px;">Start Date</div>
                <div style="font-weight:600; color:#1e293b;">
                    <i class="bi bi-calendar-event" style="color:#6366f1;"></i>
                    {{ $project->start_date->format('M d, Y') }}
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div style="font-size:13px; color:#64748b; font-weight:500; margin-bottom:4px;">End Date</div>
                <div style="font-weight:600; color:#1e293b;">
                    <i class="bi bi-calendar-check" style="color:#f97316;"></i>
                    {{ $project->end_date->format('M d, Y') }}
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <div style="font-size:13px; color:#64748b; font-weight:500; margin-bottom:4px;">Created By</div>
                <div style="font-weight:600; color:#1e293b;">
                    <i class="bi bi-person-fill" style="color:#6366f1;"></i>
                    {{ $project->creator?->name ?? 'Unknown' }}
                </div>
            </div>

            <div class="col-12">
                <div style="font-size:13px; color:#64748b; font-weight:500; margin-bottom:6px;">
                    Progress &mdash; {{ $progress }}%
                </div>
                <div style="background:#f1f5f9; border-radius:99px; height:12px; overflow:hidden; max-width:480px;">
                    <div style="width:{{ $progress }}%; background:{{ $progress === 100 ? '#10b981' : 'linear-gradient(90deg,#6366f1,#f97316)' }}; height:100%; border-radius:99px; transition:width 0.4s;"></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ── Task list card ──────────────────────────────────────────── --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-list-task" style="color:#6366f1;"></i>
            Tasks
            <span style="background:#f1f5f9; color:#64748b; font-size:12px; font-weight:600; padding:2px 10px; border-radius:20px; margin-left:8px;">
                {{ $tasks->count() }}
            </span>
        </div>
        @if($isAdmin)
        <a href="{{ route('tasks.create', $project->id) }}" class="btn-primary-custom">
            <i class="bi bi-plus-lg"></i> Add Task
        </a>
        @endif
    </div>

    {{-- Filters --}}
    <div class="px-4 py-3" style="background:#fafbfc; border-bottom:1px solid rgba(0,0,0,0.05);">
        <form method="GET" action="{{ route('projects.show', $project->id) }}" class="search-bar">
            <div style="min-width:160px;">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Pending"     {{ request('status') === 'Pending'     ? 'selected' : '' }}>Pending</option>
                    <option value="In Progress" {{ request('status') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                    <option value="Completed"   {{ request('status') === 'Completed'   ? 'selected' : '' }}>Completed</option>
                </select>
            </div>
            @if($isAdmin && $employees->count())
            <div style="min-width:180px;">
                <select name="employee_id" class="form-select">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ request('employee_id') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            @endif
            <button type="submit" class="btn-primary-custom" style="box-shadow:none;">
                <i class="bi bi-funnel-fill"></i> Filter
            </button>
            <a href="{{ route('projects.show', $project->id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Assigned To</th>
                    <th>Priority</th>
                    <th>Status</th>
                    <th>Due Date</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    @php $isOverdue = $task->isOverdue(); @endphp
                    <tr style="{{ $isOverdue ? 'border-left:3px solid #f43f5e;' : '' }}">
                        <td style="font-weight:500; color:#1e293b;">
                            {{ $task->title }}
                            @if($isOverdue)
                                <span style="background:#fee2e2; color:#dc2626; font-size:11px; font-weight:600; padding:2px 8px; border-radius:20px; margin-left:6px;">Overdue</span>
                            @endif
                        </td>
                        <td style="color:#64748b;">{{ $task->employee?->name ?? 'Unavailable' }}</td>
                        <td>
                            @if($task->priority === 'Low')
                                <span class="status-badge" style="background:#f1f5f9; color:#64748b;">Low</span>
                            @elseif($task->priority === 'Medium')
                                <span class="status-badge" style="background:linear-gradient(135deg,#fff7ed,#fed7aa); color:#c2410c;">Medium</span>
                            @else
                                <span class="status-badge" style="background:linear-gradient(135deg,#fff1f2,#fecdd3); color:#be123c;">High</span>
                            @endif
                        </td>
                        <td>
                            @if($task->status === 'Pending')
                                <span class="status-badge" style="background:linear-gradient(135deg,#fffbeb,#fde68a); color:#b45309;">Pending</span>
                            @elseif($task->status === 'In Progress')
                                <span class="status-badge" style="background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8;">In Progress</span>
                            @else
                                <span class="status-badge" style="background:linear-gradient(135deg,#f0fdf4,#bbf7d0); color:#15803d;">Completed</span>
                            @endif
                        </td>
                        <td style="color:#64748b;">{{ $task->due_date->format('M d, Y') }}</td>
                        <td style="text-align:center; white-space:nowrap;">
                            @if($isAdmin)
                                <a href="{{ route('tasks.edit', [$project->id, $task->id]) }}" class="btn-edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('tasks.destroy', [$project->id, $task->id]) }}" style="display:inline; margin-left:4px;">
                                    @method('DELETE') @csrf
                                    <button type="submit" class="btn-delete"
                                            onclick="return confirm('Delete task &quot;{{ addslashes($task->title) }}&quot;?')">
                                        <i class="bi bi-trash-fill"></i>
                                    </button>
                                </form>
                            @else
                                {{-- Employee: status update --}}
                                @if($task->status !== 'Completed')
                                    <form method="POST" action="{{ route('tasks.updateStatus', [$project->id, $task->id]) }}" style="display:inline;">
                                        @method('PATCH') @csrf
                                        @if($task->status === 'Pending')
                                            <input type="hidden" name="status" value="In Progress">
                                            <button type="submit" class="btn-primary-custom" style="font-size:12px; padding:5px 12px; box-shadow:none;">
                                                <i class="bi bi-play-fill"></i> Start
                                            </button>
                                        @else
                                            <input type="hidden" name="status" value="Completed">
                                            <button type="submit" class="btn-primary-custom" style="font-size:12px; padding:5px 12px; box-shadow:none; background:linear-gradient(135deg,#10b981,#059669);">
                                                <i class="bi bi-check-lg"></i> Complete
                                            </button>
                                        @endif
                                    </form>
                                @else
                                    <span style="font-size:12px; color:#15803d; font-weight:600;"><i class="bi bi-check-circle-fill"></i> Done</span>
                                @endif
                            @endif
                            {{-- Toggle comments/attachments --}}
                            <button type="button" class="btn-edit" style="margin-left:4px; font-size:12px; padding:5px 10px;"
                                    onclick="toggleTaskDetail('task-detail-{{ $task->id }}')">
                                <i class="bi bi-chat-dots"></i>
                            </button>
                        </td>
                    </tr>
                    {{-- Inline task detail: comments + attachments --}}
                    <tr id="task-detail-{{ $task->id }}" style="display:none;">
                        <td colspan="6" style="background:#f8fafc; padding:20px 24px;">
                            <div class="row g-4">
                                {{-- Comments --}}
                                <div class="col-md-6">
                                    <div style="font-size:14px; font-weight:700; color:#1e293b; margin-bottom:12px;">
                                        <i class="bi bi-chat-dots" style="color:#6366f1;"></i> Comments
                                    </div>
                                    @if($task->comments->isEmpty())
                                        <p style="color:#94a3b8; font-size:13px;">No comments yet.</p>
                                    @else
                                        <div style="display:flex; flex-direction:column; gap:8px; margin-bottom:12px;">
                                            @foreach($task->comments->sortBy('created_at') as $comment)
                                            <div style="background:#fff; border-radius:10px; padding:10px 14px; border:1px solid rgba(0,0,0,0.06);">
                                                <div style="display:flex; justify-content:space-between; margin-bottom:4px;">
                                                    <span style="font-weight:600; font-size:13px; color:#1e293b;">{{ $comment->user?->name ?? 'Unknown' }}</span>
                                                    <span style="font-size:11px; color:#94a3b8;">{{ $comment->created_at->format('M d, H:i') }}</span>
                                                </div>
                                                <p style="margin:0; font-size:13px; color:#374151;">{{ $comment->body }}</p>
                                            </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('tasks.comments.store', [$project->id, $task->id]) }}">
                                        @csrf
                                        <div class="d-flex gap-2">
                                            <textarea name="body" rows="2" class="form-control" placeholder="Add a comment..." style="font-size:13px;"></textarea>
                                            <button type="submit" class="btn-primary-custom" style="box-shadow:none; align-self:flex-end; white-space:nowrap; font-size:12px; padding:8px 14px;">
                                                <i class="bi bi-send-fill"></i>
                                            </button>
                                        </div>
                                    </form>
                                </div>

                                {{-- Attachments --}}
                                <div class="col-md-6">
                                    <div style="font-size:14px; font-weight:700; color:#1e293b; margin-bottom:12px;">
                                        <i class="bi bi-paperclip" style="color:#6366f1;"></i> Attachments
                                    </div>
                                    @if($task->attachments->isEmpty())
                                        <p style="color:#94a3b8; font-size:13px;">No attachments yet.</p>
                                    @else
                                        <div style="display:flex; flex-direction:column; gap:6px; margin-bottom:12px;">
                                            @foreach($task->attachments as $attachment)
                                            <div style="display:flex; align-items:center; justify-content:space-between; background:#fff; border-radius:8px; padding:8px 12px; border:1px solid rgba(0,0,0,0.06);">
                                                <span style="font-size:13px; color:#1e293b; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
                                                    <i class="bi bi-file-earmark" style="color:#6366f1;"></i> {{ $attachment->filename }}
                                                </span>
                                                <a href="{{ \Illuminate\Support\Facades\Storage::url($attachment->path) }}" target="_blank"
                                                   class="btn-edit" style="font-size:11px; padding:4px 10px; flex-shrink:0; margin-left:8px;">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                            @endforeach
                                        </div>
                                    @endif
                                    <form method="POST" action="{{ route('tasks.attachments.store', [$project->id, $task->id]) }}" enctype="multipart/form-data">
                                        @csrf
                                        <div class="d-flex gap-2 align-items-center">
                                            <input type="file" name="file" class="form-control" style="font-size:12px;">
                                            <button type="submit" class="btn-primary-custom" style="box-shadow:none; white-space:nowrap; font-size:12px; padding:8px 14px;">
                                                <i class="bi bi-upload"></i>
                                            </button>
                                        </div>
                                        <div style="font-size:11px; color:#94a3b8; margin-top:4px;">JPEG, PNG, PDF, Word, Excel — max 10 MB</div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" style="text-align:center; padding:48px; color:#94a3b8;">
                            <i class="bi bi-list-task" style="font-size:40px; display:block; margin-bottom:10px;"></i>
                            No tasks yet.
                            @if($isAdmin)
                                <a href="{{ route('tasks.create', $project->id) }}" style="color:#6366f1;">Add the first task.</a>
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
function toggleTaskDetail(id) {
    const row = document.getElementById(id);
    if (row) {
        row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
    }
}
</script>
@endsection
