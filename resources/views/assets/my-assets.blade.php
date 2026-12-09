@extends('layouts.app')

@section('title', 'My Assets')
@section('page-title', 'My Assets')

@section('content')

<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-box-seam-fill" style="color:#6366f1;"></i>
            My Assigned Assets
        </div>
    </div>

    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Asset Name</th>
                    <th>Category</th>
                    <th>Assigned Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($assignments as $assignment)
                    <tr>
                        <td style="font-weight:500;">{{ $assignment->asset->name }}</td>
                        <td>{{ $assignment->asset->category }}</td>
                        <td>{{ \Carbon\Carbon::parse($assignment->assigned_date)->format('Y-m-d') }}</td>
                        <td>
                            <span class="status-badge badge-dept">{{ $assignment->status }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding:48px; color:#94a3b8;">
                            <i class="bi bi-box-seam" style="font-size:40px; display:block; margin-bottom:10px;"></i>
                            No assets are currently assigned to you.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('styles')
<style>
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }
.badge-dept   { background:linear-gradient(135deg,#eff6ff,#bfdbfe); color:#1d4ed8; }
</style>
@endsection
