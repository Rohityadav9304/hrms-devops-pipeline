@extends('layouts.app')

@section('title', 'Asset Management')
@section('page-title', 'Asset Management')

@section('content')

{{-- Flash Messages --}}
@if(session('success'))
    <div class="alert-success" style="background:linear-gradient(135deg,#ecfdf5,#a7f3d0); color:#065f46; padding:14px 18px; border-radius:12px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-weight:500;">
        <i class="bi bi-check-circle-fill"></i>
        {{ session('success') }}
    </div>
@endif

@if(session('error'))
    <div class="alert-error" style="background:linear-gradient(135deg,#fff1f2,#fecdd3); color:#9f1239; padding:14px 18px; border-radius:12px; margin-bottom:20px; display:flex; align-items:center; gap:10px; font-weight:500;">
        <i class="bi bi-exclamation-circle-fill"></i>
        {{ session('error') }}
    </div>
@endif

{{-- Asset List --}}
<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-box-seam-fill" style="color:#6366f1;"></i>
            Assets
        </div>
        <a href="{{ route('assets.create') }}" class="btn-primary-custom">
            <i class="bi bi-plus-lg"></i> Add Asset
        </a>
    </div>

    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Category</th>
                    <th>Brand</th>
                    <th>Serial Number</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assets as $asset)
                    <tr>
                        <td style="font-weight:500;">{{ $asset->name }}</td>
                        <td>{{ $asset->category }}</td>
                        <td>{{ $asset->brand ?? '—' }}</td>
                        <td><code style="font-size:12px; background:#f1f5f9; padding:2px 8px; border-radius:6px;">{{ $asset->serial_number }}</code></td>
                        <td>
                            @php
                                $statusClass = match($asset->status) {
                                    'Available' => 'status-approved',
                                    'Assigned'  => 'badge-dept',
                                    'In Repair' => 'badge-leave',
                                    'Retired'   => 'status-rejected',
                                    default     => 'status-approved',
                                };
                            @endphp
                            <span class="status-badge {{ $statusClass }}">{{ $asset->status }}</span>
                        </td>
                        <td>
                            @if($asset->activeAssignment && $asset->activeAssignment->employee)
                                {{ $asset->activeAssignment->employee->name }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <div style="display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
                                @if($asset->status === 'Available')
                                    <a href="{{ route('assets.assign', $asset->id) }}" class="btn-edit" style="background:#eff6ff; color:#2563eb;">
                                        <i class="bi bi-person-plus-fill"></i> Assign
                                    </a>
                                @endif

                                @if($asset->activeAssignment)
                                    <form method="POST" action="{{ route('assets.return', $asset->activeAssignment->id) }}" style="display:inline;" onsubmit="return confirm('Mark this asset as returned?')">
                                        @csrf
                                        @method('POST')
                                        <button type="submit" class="btn-edit" style="background:#f0fdf4; color:#16a34a;">
                                            <i class="bi bi-arrow-return-left"></i> Return
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ route('assets.edit', $asset->id) }}" class="btn-edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </a>

                                <form method="POST" action="{{ route('assets.destroy', $asset->id) }}" style="display:inline;" onsubmit="return confirm('Delete this asset? This cannot be undone.')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-delete">
                                        <i class="bi bi-trash-fill"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center; padding:48px; color:#94a3b8;">
                            <i class="bi bi-box-seam" style="font-size:40px; display:block; margin-bottom:10px;"></i>
                            No assets found. <a href="{{ route('assets.create') }}" style="color:#6366f1;">Add your first asset.</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($assets->hasPages())
        <div style="padding:16px 24px; border-top:1px solid rgba(0,0,0,0.06);">
            {{ $assets->links() }}
        </div>
    @endif
</div>

@endsection

@section('styles')
<style>
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }
.status-approved { background:linear-gradient(135deg,#ecfdf5,#a7f3d0); color:#065f46; }
.badge-dept     { background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8; }
.badge-leave    { background:linear-gradient(135deg,#fffbeb,#fde68a); color:#b45309; }
.status-rejected { background:linear-gradient(135deg,#fff1f2,#fecdd3); color:#9f1239; }
</style>
@endsection
