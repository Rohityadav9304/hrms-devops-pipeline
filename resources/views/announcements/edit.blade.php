@extends('layouts.app')

@section('title', 'Edit Announcement')
@section('page-title', 'Edit Announcement')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Edit Announcement</h1>
        <p class="page-subtitle">Update the details for <strong>{{ $announcement->title }}</strong>.</p>
    </div>
    <a href="{{ route('announcements.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left"></i> Back to Announcements
    </a>
</div>

<div class="content-card" style="max-width:700px;">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-pencil-square" style="color:#6366f1;"></i>
            Announcement Details
        </div>
    </div>
    <div class="content-card-body">
        <form method="POST" action="{{ route('announcements.update', $announcement->id) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                {{-- Title --}}
                <div class="col-12">
                    <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                    <input type="text" id="title" name="title"
                           class="form-control @error('title') is-invalid @enderror"
                           value="{{ old('title', $announcement->title) }}" placeholder="e.g. Q3 Company Update" maxlength="255">
                    @error('title')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Content --}}
                <div class="col-12">
                    <label for="content" class="form-label">Content <span class="text-danger">*</span></label>
                    <textarea id="content" name="content" rows="5"
                              class="form-control @error('content') is-invalid @enderror"
                              placeholder="Write the announcement content here...">{{ old('content', $announcement->content) }}</textarea>
                    @error('content')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Type --}}
                <div class="col-md-6">
                    <label for="type" class="form-label">Type <span class="text-danger">*</span></label>
                    <select id="type" name="type"
                            class="form-select @error('type') is-invalid @enderror">
                        <option value="" disabled {{ old('type', $announcement->type) ? '' : 'selected' }}>Select type...</option>
                        <option value="Announcement" {{ old('type', $announcement->type) === 'Announcement' ? 'selected' : '' }}>Announcement</option>
                        <option value="Event"        {{ old('type', $announcement->type) === 'Event'        ? 'selected' : '' }}>Event</option>
                        <option value="Notice"       {{ old('type', $announcement->type) === 'Notice'       ? 'selected' : '' }}>Notice</option>
                    </select>
                    @error('type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Visibility --}}
                <div class="col-md-6">
                    <label for="visibility" class="form-label">Visibility <span class="text-danger">*</span></label>
                    <select id="visibility" name="visibility"
                            class="form-select @error('visibility') is-invalid @enderror">
                        <option value="" disabled {{ old('visibility', $announcement->visibility) ? '' : 'selected' }}>Select visibility...</option>
                        <option value="All"           {{ old('visibility', $announcement->visibility) === 'All'           ? 'selected' : '' }}>All</option>
                        <option value="Admin Only"    {{ old('visibility', $announcement->visibility) === 'Admin Only'    ? 'selected' : '' }}>Admin Only</option>
                        <option value="Employee Only" {{ old('visibility', $announcement->visibility) === 'Employee Only' ? 'selected' : '' }}>Employee Only</option>
                    </select>
                    @error('visibility')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                {{-- is_active toggle --}}
                <div class="col-md-6">
                    <label class="form-label d-block">Active</label>
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="is_active" name="is_active" value="1"
                               {{ old('is_active', $announcement->is_active) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_active">
                            Publish this announcement immediately
                        </label>
                    </div>
                    @error('is_active')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- is_pinned toggle --}}
                <div class="col-md-6">
                    <label class="form-label d-block">Pinned</label>
                    <div class="form-check form-switch mt-1">
                        <input class="form-check-input" type="checkbox" role="switch"
                               id="is_pinned" name="is_pinned" value="1"
                               {{ old('is_pinned', $announcement->is_pinned) ? 'checked' : '' }}>
                        <label class="form-check-label" for="is_pinned">
                            Pin to the top of the announcements list
                        </label>
                    </div>
                    @error('is_pinned')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Expiry Date --}}
                <div class="col-md-6">
                    <label for="expiry_date" class="form-label">Expiry Date <span class="text-muted">(optional)</span></label>
                    <input type="date" id="expiry_date" name="expiry_date"
                           class="form-control @error('expiry_date') is-invalid @enderror"
                           value="{{ old('expiry_date', optional($announcement->expiry_date)->format('Y-m-d')) }}">
                    @error('expiry_date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text text-muted">Leave blank for no expiry. Once this date passes, the announcement will be hidden from employees.</div>
                </div>
            </div>

            <div class="d-flex gap-3 mt-4 pt-2 border-top">
                <button type="submit" class="btn-primary-custom">
                    <i class="bi bi-check-lg"></i> Update Announcement
                </button>
                <a href="{{ route('announcements.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Cancel
                </a>
            </div>
        </form>
    </div>
</div>

@endsection
