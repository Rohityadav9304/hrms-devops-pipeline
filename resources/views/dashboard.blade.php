@extends('layouts.app')

@section('title', 'Dashboard')
@section('page-title', 'Dashboard')

@section('content')

@if($isAdmin)
{{-- ════════════════════════════════════════════════════════════════
     ADMIN DASHBOARD
════════════════════════════════════════════════════════════════ --}}

{{-- Stat Cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon indigo"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-value">{{ $totalEmployees }}</div>
                <div class="stat-label">Total Employees</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon emerald"><i class="bi bi-diagram-3-fill"></i></div>
            <div>
                <div class="stat-value">{{ $totalDepartments }}</div>
                <div class="stat-label">Departments</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-calendar2-minus-fill"></i></div>
            <div>
                <div class="stat-value">{{ number_format($totalLeavesTaken, 1) }}</div>
                <div class="stat-label">Total Leaves Taken</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon rose"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <div>
                <div class="stat-value">{{ $nearLimitCount }}</div>
                <div class="stat-label">Near Leave Limit</div>
            </div>
        </div>
    </div>
</div>

{{-- Project & Task stat cards (admin) --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon indigo"><i class="bi bi-folder2-open"></i></div>
            <div>
                <div class="stat-value">{{ $totalProjects ?? 0 }}</div>
                <div class="stat-label">Total Projects</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-list-task"></i></div>
            <div>
                <div class="stat-value">{{ $totalTasks ?? 0 }}</div>
                <div class="stat-label">Total Tasks</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stat-value">{{ $pendingTasks ?? 0 }}</div>
                <div class="stat-label">Pending Tasks</div>
            </div>
        </div>
    </div>
</div>

{{-- Announcements & News (Admin) --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-megaphone-fill" style="color:#4f46e5;"></i>
            Announcements &amp; News
        </div>
        <a href="{{ route('announcements.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
            View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    @if($announcements->isEmpty())
        <div style="text-align:center; padding:40px; color:#94a3b8;">
            <i class="bi bi-megaphone" style="font-size:36px; display:block; margin-bottom:10px;"></i>
            <div style="font-size:14px;">No announcements at this time.</div>
        </div>
    @else
        <div style="display:flex; flex-direction:column; gap:12px;">
            @foreach($announcements as $a)
                @include('announcements._card', ['announcement' => $a])
            @endforeach
        </div>
    @endif
</div>

{{-- Quick Actions --}}
<div class="row g-3 mb-4">
    @foreach([
        ['route' => 'employees.index',  'icon' => 'person-lines-fill',  'color' => 'indigo',  'title' => 'View Employees',   'sub' => 'Manage employee records'],
        ['route' => 'employees.create', 'icon' => 'person-plus-fill',   'color' => 'emerald', 'title' => 'Add Employee',      'sub' => 'Create a new record'],
        ['route' => 'leaves.index',     'icon' => 'calendar2-check-fill','color' => 'orange', 'title' => 'Leave Management', 'sub' => 'Apply & manage leaves'],
    ] as $action)
    <div class="col-md-4">
        <a href="{{ route($action['route']) }}" style="text-decoration:none;">
            <div class="content-card" style="padding:20px; display:flex; align-items:center; gap:14px; transition:transform 0.25s, box-shadow 0.25s; cursor:pointer;"
                 onmouseover="this.style.transform='translateY(-4px)'; this.style.boxShadow='0 16px 40px rgba(79,70,229,0.16)'"
                 onmouseout="this.style.transform=''; this.style.boxShadow=''">
                <div class="stat-icon {{ $action['color'] }}" style="width:46px; height:46px; font-size:20px; flex-shrink:0;">
                    <i class="bi bi-{{ $action['icon'] }}"></i>
                </div>
                <div>
                    <div style="font-weight:700; color:#1e293b; font-size:14px;">{{ $action['title'] }}</div>
                    <div style="font-size:12px; color:#94a3b8;">{{ $action['sub'] }}</div>
                </div>
                <i class="bi bi-arrow-right" style="margin-left:auto; color:#94a3b8;"></i>
            </div>
        </a>
    </div>
    @endforeach
</div>

{{-- Communication Widgets (Admin) --}}
<div class="row g-3 mb-4">
    {{-- Recent Messages --}}
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <div class="content-card-title">
                    <i class="bi bi-chat-dots-fill" style="color:var(--blue);"></i> Recent Messages
                </div>
                <a href="{{ route('chat.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Open Chat <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            @if(isset($recentMessages) && $recentMessages->isNotEmpty())
                <div style="display:flex; flex-direction:column; gap:0;">
                    @foreach($recentMessages as $msg)
                    <div style="padding:10px 20px; border-bottom:1px solid rgba(0,0,0,0.05); display:flex; gap:10px; align-items:flex-start;">
                        <div style="width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg,#4f46e5,#f97316); display:flex; align-items:center; justify-content:center; color:#fff; font-size:12px; font-weight:700; flex-shrink:0;">
                            {{ strtoupper(substr($msg->sender?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div style="flex:1; min-width:0;">
                            <div style="font-size:13px; font-weight:600; color:#1e293b;">{{ $msg->sender?->name ?? 'Unknown' }}</div>
                            <div style="font-size:12px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                {{ mb_strlen($msg->message) > 60 ? mb_substr($msg->message, 0, 60) . '…' : $msg->message }}
                            </div>
                        </div>
                        <div style="font-size:11px; color:#94a3b8; flex-shrink:0;">{{ $msg->created_at?->format('H:i') }}</div>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                    <i class="bi bi-chat-left" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                    No recent messages.
                </div>
            @endif
        </div>
    </div>

    {{-- Recent Discussions --}}
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <div class="content-card-title">
                    <i class="bi bi-chat-square-text-fill" style="color:var(--orange);"></i> Recent Discussions
                </div>
                <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    View Forums <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            @if(isset($recentDiscussions) && $recentDiscussions->isNotEmpty())
                <div style="display:flex; flex-direction:column; gap:0;">
                    @foreach($recentDiscussions as $disc)
                    <div style="padding:10px 20px; border-bottom:1px solid rgba(0,0,0,0.05);">
                        <a href="{{ route('posts.show', [$disc->forum_id, $disc->id]) }}"
                           style="font-size:13px; font-weight:600; color:#1e293b; text-decoration:none; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $disc->title }}
                        </a>
                        <div style="font-size:11px; color:#94a3b8; margin-top:2px;">
                            {{ $disc->forum?->title ?? '' }} · {{ $disc->user?->name ?? 'Unknown' }} · {{ $disc->created_at?->format('M d') }}
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                    <i class="bi bi-chat-square-text" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                    No recent discussions.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="chart-card h-100">
            <div class="chart-title">
                <i class="bi bi-pie-chart-fill" style="color:#f97316;"></i> Leave Type Distribution
            </div>
            <canvas id="pieChart" height="220"></canvas>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="chart-card h-100">
            <div class="chart-title">
                <i class="bi bi-bar-chart-fill" style="color:#4f46e5;"></i> Leaves Taken per Employee
            </div>
            <canvas id="barChart" height="220"></canvas>
        </div>
    </div>
</div>

{{-- Employee Leave Overview --}}
@if(count($empLeaveRows) > 0)
<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-bar-chart-fill" style="color:#6366f1;"></i>
            Employee Leave Overview
        </div>
        <a href="{{ route('leaves.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
            View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Employee</th><th>Department</th><th>Taken</th>
                    <th>Remaining</th><th>Progress</th><th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($empLeaveRows as $row)
                    @php
                        $pct      = min(100, ($row['taken'] / $maxLeaves) * 100);
                        $barColor = $row['at_limit'] ? '#f43f5e' : ($row['near_limit'] ? '#f59e0b' : '#10b981');
                    @endphp
                    <tr>
                        <td style="font-weight:500;">{{ $row['name'] }}</td>
                        <td><span class="badge-dept">{{ $row['department'] }}</span></td>
                        <td><strong>{{ $row['taken'] }}</strong> / {{ $maxLeaves }}</td>
                        <td>{{ $row['remaining'] }}</td>
                        <td style="min-width:140px;">
                            <div style="background:#f1f5f9; border-radius:99px; height:8px; overflow:hidden;">
                                <div style="width:{{ $pct }}%; background:{{ $barColor }}; height:100%; border-radius:99px;"></div>
                            </div>
                        </td>
                        <td>
                            @if($row['at_limit'])
                                <span style="background:#fee2e2; color:#dc2626; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500;">Limit Reached</span>
                            @elseif($row['near_limit'])
                                <span style="background:#fef3c7; color:#d97706; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500;">Near Limit</span>
                            @else
                                <span style="background:#ecfdf5; color:#059669; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500;">OK</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@else
<div class="content-card">
    <div style="text-align:center; padding:56px; color:#94a3b8;">
        <i class="bi bi-people" style="font-size:48px; display:block; margin-bottom:12px;"></i>
        <div style="font-size:16px; font-weight:500; margin-bottom:6px;">No employees yet</div>
        <a href="{{ route('employees.create') }}" class="btn-primary-custom mt-2">
            <i class="bi bi-plus-lg"></i> Add Employee
        </a>
    </div>
</div>
@endif

@else
{{-- ════════════════════════════════════════════════════════════════
     EMPLOYEE DASHBOARD
════════════════════════════════════════════════════════════════ --}}

@php $authUser = session('auth_user'); @endphp

<div class="page-header">
    <div>
        <h1 class="page-title">Welcome, {{ $authUser['name'] }}</h1>
        <p class="page-subtitle">Here's your leave summary.</p>
    </div>
    <a href="{{ route('leaves.index') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> Apply Leave
    </a>
</div>

{{-- Leave stat cards --}}
<div class="row g-3 mb-4">
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-calendar2-minus-fill"></i></div>
            <div>
                <div class="stat-value">{{ $taken }}</div>
                <div class="stat-label">Leaves Taken</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon emerald"><i class="bi bi-calendar2-check-fill"></i></div>
            <div>
                <div class="stat-value">{{ $remaining }}</div>
                <div class="stat-label">Remaining</div>
            </div>
        </div>
    </div>
    <div class="col-sm-4">
        <div class="stat-card">
            <div class="stat-icon indigo"><i class="bi bi-calendar2-fill"></i></div>
            <div>
                <div class="stat-value">{{ $maxLeaves }}</div>
                <div class="stat-label">Annual Limit</div>
            </div>
        </div>
    </div>
</div>

{{-- Task stat cards (employee) --}}
@if(($overdueCount ?? 0) > 0)
<div class="alert-custom alert-error-custom mb-4">
    <i class="bi bi-exclamation-triangle-fill fs-5"></i>
    <span>You have <strong>{{ $overdueCount }}</strong> overdue {{ Str::plural('task', $overdueCount) }}. <a href="{{ route('projects.index') }}" style="color:inherit; font-weight:700; text-decoration:underline;">View My Tasks</a></span>
</div>
@endif

<div class="row g-3 mb-4">
    <div class="col-sm-6">
        <div class="stat-card">
            <div class="stat-icon orange"><i class="bi bi-list-task"></i></div>
            <div>
                <div class="stat-value">{{ $myTasksCount ?? 0 }}</div>
                <div class="stat-label">My Tasks</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6">
        <div class="stat-card">
            <div class="stat-icon indigo"><i class="bi bi-calendar-event-fill"></i></div>
            <div>
                <div class="stat-value">{{ $upcomingCount ?? 0 }}</div>
                <div class="stat-label">Due This Week</div>
            </div>
        </div>
    </div>
</div>

{{-- Announcements & News (Employee) --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-megaphone-fill" style="color:#4f46e5;"></i>
            Announcements &amp; News
        </div>
        <a href="{{ route('announcements.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
            View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    @if($announcements->isEmpty())
        <div style="text-align:center; padding:40px; color:#94a3b8;">
            <i class="bi bi-megaphone" style="font-size:36px; display:block; margin-bottom:10px;"></i>
            <div style="font-size:14px;">No announcements at this time.</div>
        </div>
    @else
        <div style="display:flex; flex-direction:column; gap:12px;">
            @foreach($announcements as $a)
                @include('announcements._card', ['announcement' => $a])
            @endforeach
        </div>
    @endif
</div>

{{-- Communication Widgets (Employee) --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <div class="content-card-title">
                    <i class="bi bi-chat-dots-fill" style="color:var(--blue);"></i> Recent Messages
                </div>
                <a href="{{ route('chat.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    Open Chat <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            @if(isset($recentMessages) && $recentMessages->isNotEmpty())
                <div style="display:flex; flex-direction:column; gap:0;">
                    @foreach($recentMessages as $msg)
                    <div style="padding:10px 20px; border-bottom:1px solid rgba(0,0,0,0.05); display:flex; gap:10px; align-items:flex-start;">
                        <div style="width:32px; height:32px; border-radius:50%; background:linear-gradient(135deg,#4f46e5,#f97316); display:flex; align-items:center; justify-content:center; color:#fff; font-size:12px; font-weight:700; flex-shrink:0;">
                            {{ strtoupper(substr($msg->sender?->name ?? 'U', 0, 1)) }}
                        </div>
                        <div style="flex:1; min-width:0;">
                            <div style="font-size:13px; font-weight:600; color:#1e293b;">{{ $msg->sender?->name ?? 'Unknown' }}</div>
                            <div style="font-size:12px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                {{ mb_strlen($msg->message) > 60 ? mb_substr($msg->message, 0, 60) . '…' : $msg->message }}
                            </div>
                        </div>
                        <div style="font-size:11px; color:#94a3b8; flex-shrink:0;">{{ $msg->created_at?->format('H:i') }}</div>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                    <i class="bi bi-chat-left" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                    No recent messages.
                </div>
            @endif
        </div>
    </div>
    <div class="col-lg-6">
        <div class="content-card h-100">
            <div class="content-card-header">
                <div class="content-card-title">
                    <i class="bi bi-chat-square-text-fill" style="color:var(--orange);"></i> Recent Discussions
                </div>
                <a href="{{ route('forums.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                    View Forums <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
            @if(isset($recentDiscussions) && $recentDiscussions->isNotEmpty())
                <div style="display:flex; flex-direction:column; gap:0;">
                    @foreach($recentDiscussions as $disc)
                    <div style="padding:10px 20px; border-bottom:1px solid rgba(0,0,0,0.05);">
                        <a href="{{ route('posts.show', [$disc->forum_id, $disc->id]) }}"
                           style="font-size:13px; font-weight:600; color:#1e293b; text-decoration:none; display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            {{ $disc->title }}
                        </a>
                        <div style="font-size:11px; color:#94a3b8; margin-top:2px;">
                            {{ $disc->forum?->title ?? '' }} · {{ $disc->user?->name ?? 'Unknown' }} · {{ $disc->created_at?->format('M d') }}
                        </div>
                    </div>
                    @endforeach
                </div>
            @else
                <div style="text-align:center; padding:32px; color:#94a3b8; font-size:13px;">
                    <i class="bi bi-chat-square-text" style="font-size:28px; display:block; margin-bottom:8px;"></i>
                    No recent discussions.
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Leave progress bar --}}
@php $pct = $maxLeaves > 0 ? min(100, ($taken / $maxLeaves) * 100) : 0; @endphp
<div class="content-card mb-4" style="padding:24px;">
    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
        <span style="font-size:14px; font-weight:500; color:#1e293b;">Leave Usage</span>
        <span style="font-size:13px; color:#64748b;">{{ $taken }} / {{ $maxLeaves }} days</span>
    </div>
    <div style="background:#f1f5f9; border-radius:99px; height:10px; overflow:hidden;">
        <div style="width:{{ $pct }}%; background:{{ $pct >= 100 ? '#f43f5e' : ($pct >= 80 ? '#f59e0b' : '#6366f1') }}; height:100%; border-radius:99px; transition:width 0.4s;"></div>
    </div>
    @if($remaining <= 0)
        <div style="margin-top:10px; font-size:13px; color:#dc2626; font-weight:500;">
            <i class="bi bi-exclamation-triangle-fill me-1"></i> You have reached your annual leave limit.
        </div>
    @elseif($pct >= 80)
        <div style="margin-top:10px; font-size:13px; color:#d97706; font-weight:500;">
            <i class="bi bi-exclamation-circle-fill me-1"></i> You are approaching your leave limit.
        </div>
    @endif
</div>

{{-- My recent leaves --}}
<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-calendar2-week-fill" style="color:#6366f1;"></i>
            My Leave Records
        </div>
        <a href="{{ route('leaves.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
            View All <i class="bi bi-arrow-right ms-1"></i>
        </a>
    </div>
    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr><th>Date</th><th>Leave Type</th><th>Value</th><th>Status</th></tr>
            </thead>
            <tbody>
                @forelse(array_slice($myLeaves, 0, 8) as $l)
                    @php $st = $l['status'] ?? 'Pending'; @endphp
                    <tr>
                        <td>{{ $l['date'] }}</td>
                        <td><span class="badge-dept" style="background:#f0fdf4; color:#16a34a;">{{ $l['type_label'] }}</span></td>
                        <td><strong>{{ $l['value'] }}</strong></td>
                        <td>
                            <span style="padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500;
                                background:{{ $st === 'Approved' ? '#ecfdf5' : ($st === 'Rejected' ? '#fee2e2' : '#fef3c7') }};
                                color:{{ $st === 'Approved' ? '#059669' : ($st === 'Rejected' ? '#dc2626' : '#d97706') }};">
                                {{ $st }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" style="text-align:center; padding:40px; color:#94a3b8;">
                            <i class="bi bi-calendar2-x" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                            No leave records yet.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@endif

@endsection

@section('scripts')
@if($isAdmin)
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
// ── Shared chart defaults ──────────────────────────────────────────
Chart.defaults.font.family = 'Inter, sans-serif';
Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(15,14,26,0.85)';
Chart.defaults.plugins.tooltip.padding = 10;
Chart.defaults.plugins.tooltip.cornerRadius = 10;

const BLUE   = '#4f46e5';
const ORANGE = '#f97316';
const GRAD_COLORS = [
    '#4f46e5','#f97316','#10b981','#e11d48','#0ea5e9','#8b5cf6','#f59e0b','#06b6d4'
];

// ── Bar Chart: Leaves per employee ────────────────────────────────
@php
    $barLabels = array_column($empLeaveRows, 'name');
    $barTaken  = array_column($empLeaveRows, 'taken');
@endphp
(function() {
    const ctx = document.getElementById('barChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: @json($barLabels),
            datasets: [{
                label: 'Leaves Taken',
                data: @json($barTaken),
                backgroundColor: function(ctx) {
                    const chart = ctx.chart;
                    const {ctx: c, chartArea} = chart;
                    if (!chartArea) return BLUE;
                    const grad = c.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
                    grad.addColorStop(0, BLUE);
                    grad.addColorStop(1, ORANGE);
                    return grad;
                },
                borderRadius: 10,
                borderSkipped: false,
                maxBarThickness: 48,
            }]
        },
        options: {
            responsive: true,
            animation: { duration: 900, easing: 'easeOutQuart' },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.y} days` } }
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#64748b', font: { weight: '600' } } },
                y: {
                    beginAtZero: true, max: {{ \App\Services\LeaveService::MAX_LEAVES }},
                    grid: { color: 'rgba(79,70,229,0.07)' },
                    ticks: { color: '#64748b', stepSize: 3 }
                }
            }
        }
    });
})();

// ── Pie Chart: Leave type distribution ────────────────────────────
(function() {
    const ctx = document.getElementById('pieChart');
    if (!ctx) return;
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: @json($pieLabels),
            datasets: [{
                data: @json($pieData),
                backgroundColor: ['#4f46e5','#f97316','#10b981','#e11d48'],
                borderWidth: 3,
                borderColor: 'rgba(255,255,255,0.8)',
                hoverOffset: 10,
            }]
        },
        options: {
            responsive: true,
            cutout: '62%',
            animation: { animateRotate: true, duration: 900 },
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 16, color: '#374151', font: { weight: '600', size: 12 }, usePointStyle: true }
                },
                tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed} days` } }
            }
        }
    });
})();
</script>
@endif
@endsection
