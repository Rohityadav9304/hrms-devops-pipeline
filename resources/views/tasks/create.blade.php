@extends('layouts.app')

@section('title', 'Add Task')
@section('page-title', 'Add Task')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Add Task</h1>
        <p class="page-subtitle">
            Adding task to project:
            <a href="{{ route('projects.show', $project->id) }}" style="color:#6366f1; font-weight:600;">{{ $project->name }}</a>
        </p>
    </div>
    <a href="{{ route('projects.show', $project->id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Project
    </a>
</div>

<div class="content-card" style="max-width:700px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-plus-circle" style="color:#6366f1;"></i>
            Task Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('tasks.store', $project->id) }}">
            @csrf

            <div class="row g-3">
                {{-- Title --}}
                <div class="col-12">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title') }}" placeholder="e.g. Design landing page">
                    @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Description --}}
                <div class="col-12">
                    <label for="description" class="form-label">Description</label>
                    <textarea id="description" name="description" rows="3"
                              class="form-control @error('description') is-invalid @enderror"
                              placeholder="Describe the task...">{{ old('description') }}</textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Assigned Employee --}}
                <div class="col-md-6">
                    <label for="assigned_to" class="form-label">Assigned Employee <span class="text-danger">*</span></label>
                    <select id="assigned_to" name="assigned_to"
                            class="form-select @error('assigned_to') is-invalid @enderror">
                        <option value="">— Select Employee —</option>
                        @foreach($employees as $employee)
                            <option value="{{ $employee->id }}" {{ old('assigned_to') == $employee->id ? 'selected' : '' }}>
                                {{ $employee->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('assigned_to') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Priority --}}
                <div class="col-md-3">
                    <label for="priority" class="form-label">Priority</label>
                    <select id="priority" name="priority"
                            class="form-select @error('priority') is-invalid @enderror">
                        <option value="Low"    {{ old('priority', 'Medium') === 'Low'    ? 'selected' : '' }}>Low</option>
                        <option value="Medium" {{ old('priority', 'Medium') === 'Medium' ? 'selected' : '' }}>Medium</option>
                        <option value="High"   {{ old('priority', 'Medium') === 'High'   ? 'selected' : '' }}>High</option>
                    </select>
                    @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Status --}}
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select id="status" name="status"
                            class="form-select @error('status') is-invalid @enderror">
                        <option value="Pending"     {{ old('status', 'Pending') === 'Pending'     ? 'selected' : '' }}>Pending</option>
                        <option value="In Progress" {{ old('status', 'Pending') === 'In Progress' ? 'selected' : '' }}>In Progress</option>
                        <option value="Completed"   {{ old('status', 'Pending') === 'Completed'   ? 'selected' : '' }}>Completed</option>
                    </select>
                    @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- Due Date --}}
                <div class="col-md-6">
                    <label for="due_date" class="form-label">Due Date <span class="text-danger">*</span></label>
                    <input type="date" id="due_date" name="due_date"
                           class="form-control @error('due_date') is-invalid @enderror"
                           value="{{ old('due_date') }}"
                           min="{{ $project->start_date->format('Y-m-d') }}"
                           max="{{ $project->end_date->format('Y-m-d') }}">
                    @error('due_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div style="font-size:12px; color:#94a3b8; margin-top:4px;">
                        Must be between {{ $project->start_date->format('M d, Y') }} and {{ $project->end_date->format('M d, Y') }}
                    </div>
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Create Task
                </button>
                <a href="{{ route('projects.show', $project->id) }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
