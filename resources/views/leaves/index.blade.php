@extends('layouts.app')

@section('title', 'Leave Management')
@section('page-title', 'Leave Management')

@section('content')

{{-- ── Stat Cards ─────────────────────────────────────────────── --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon indigo"><i class="bi bi-people-fill"></i></div>
            <div>
                <div class="stat-value">{{ count($employees) }}</div>
                <div class="stat-label">Total Employees</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon amber"><i class="bi bi-calendar2-minus-fill"></i></div>
            <div>
                <div class="stat-value">{{ number_format($totalTaken, 1) }}</div>
                <div class="stat-label">Total Leaves Taken</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon emerald"><i class="bi bi-calendar2-check-fill"></i></div>
            <div>
                <div class="stat-value">{{ count(array_filter($summary, fn($s) => $s['near_limit'])) }}</div>
                <div class="stat-label">Near Limit (≥80%)</div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="stat-card">
            <div class="stat-icon rose"><i class="bi bi-flag-fill"></i></div>
            <div>
                <div class="stat-value">{{ count($holidays) }}</div>
                <div class="stat-label">Public Holidays</div>
            </div>
        </div>
    </div>
</div>

{{-- ── Employee Leave Summary ──────────────────────────────────── --}}
@if(count($summary) > 0)
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-bar-chart-fill" style="color:#6366f1;"></i>
            Employee Leave Summary
        </div>
    </div>
    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Taken</th>
                    <th>Remaining</th>
                    <th>Progress</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($employees as $emp)
                    @php
                        $s        = $summary[$emp['id']] ?? ['taken' => 0, 'remaining' => $maxLeaves, 'near_limit' => false];
                        $pct      = min(100, ($s['taken'] / $maxLeaves) * 100);
                        $barColor = $s['taken'] >= $maxLeaves ? '#f43f5e' : ($s['near_limit'] ? '#f59e0b' : '#10b981');
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:500;">{{ $emp['name'] }}</div>
                            <div style="font-size:12px; color:#94a3b8;">{{ $emp['department'] }}</div>
                        </td>
                        <td><strong>{{ $s['taken'] }}</strong> / {{ $maxLeaves }}</td>
                        <td>{{ $s['remaining'] }}</td>
                        <td style="min-width:140px;">
                            <div style="background:#f1f5f9; border-radius:99px; height:8px; overflow:hidden;">
                                <div style="width:{{ $pct }}%; background:{{ $barColor }}; height:100%; border-radius:99px; transition:width 0.4s;"></div>
                            </div>
                        </td>
                        <td>
                            @if($s['taken'] >= $maxLeaves)
                                <span style="background:#fee2e2; color:#dc2626; padding:3px 10px; border-radius:20px; font-size:12px; font-weight:500;">Limit Reached</span>
                            @elseif($s['near_limit'])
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
@endif

{{-- ── Leave Records Table ─────────────────────────────────────── --}}
<div class="content-card mb-4">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-calendar2-week-fill" style="color:#6366f1;"></i>
            Leave Records
        </div>
        <a href="{{ route('leaves.create') }}" class="btn-primary-custom">
            <i class="bi bi-plus-lg"></i> Apply Leave
        </a>
    </div>

    {{-- Filters --}}
    <div class="px-4 py-3 border-bottom" style="background:#fafbfc;">
        <form method="GET" action="{{ route('leaves.index') }}" class="search-bar">
            <div style="min-width:180px;">
                <select name="filter_employee" class="form-select">
                    <option value="">All Employees</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp['id'] }}" {{ $filterEmployee === $emp['id'] ? 'selected' : '' }}>
                            {{ $emp['name'] }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <input type="date" name="filter_from" class="form-control" value="{{ $filterFrom }}">
            </div>
            <div>
                <input type="date" name="filter_to" class="form-control" value="{{ $filterTo }}">
            </div>
            <div style="min-width:140px;">
                <select name="filter_status" class="form-select">
                    <option value="">All Status</option>
                    <option value="Pending"  {{ $filterStatus === 'Pending'  ? 'selected' : '' }}>Pending</option>
                    <option value="Approved" {{ $filterStatus === 'Approved' ? 'selected' : '' }}>Approved</option>
                    <option value="Rejected" {{ $filterStatus === 'Rejected' ? 'selected' : '' }}>Rejected</option>
                </select>
            </div>
            <button type="submit" class="btn-primary-custom" style="box-shadow:none;">
                <i class="bi bi-funnel-fill"></i> Filter
            </button>
            <a href="{{ route('leaves.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        </form>
    </div>

    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Employee</th>
                    <th>Date</th>
                    <th>Leave Type</th>
                    <th>Value</th>
                    <th>Status</th>
                    <th>Reason</th>
                    <th>Approval Reason</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($leaves as $leave)
                    <tr id="leave-row-{{ $leave['id'] }}">
                        <td style="font-weight:500;">{{ $leave['employee_name'] }}</td>
                        <!-- <td>{{ $leave['date'] }}</td> -->
                        <td class="date-cell">
                            {{ \Carbon\Carbon::parse($leave['date'])->format('Y-m-d') }}
                        </td>
                        <td>
                            <span class="badge-dept" style="background:#f0fdf4; color:#16a34a;">
                                {{ $leave['type_label'] }}
                            </span>
                        </td>
                        <td><strong>{{ $leave['value'] }}</strong></td>
                        <td>
                            @php $st = $leave['status'] ?? 'Pending'; @endphp
                            <span class="status-badge status-{{ strtolower($st) }}">{{ $st }}</span>
                        </td>
                        <td>
                            @if(!empty($leave['reason']))
                                {{ Str::limit($leave['reason'], 80) }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td>
                            @if(in_array($st, ['Approved', 'Rejected']) && !empty($leave['approval_reason']))
                                {{ $leave['approval_reason'] }}
                            @else
                                <span style="color:#94a3b8;">—</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <div style="display:flex; gap:6px; justify-content:center; flex-wrap:wrap;">
                                @if($isAdmin && $st === 'Pending')
                                    <button class="btn-edit" style="background:#ecfdf5; color:#059669;"
                                            onclick="openApprovalModal('{{ $leave['id'] }}', 'Approved', '{{ addslashes($leave['employee_name']) }}', '{{ $leave['date'] }}')">
                                        <i class="bi bi-check-lg"></i> Approve
                                    </button>
                                    <button class="btn-delete" style="background:#fff1f2; color:#e11d48;"
                                            onclick="openApprovalModal('{{ $leave['id'] }}', 'Rejected', '{{ addslashes($leave['employee_name']) }}', '{{ $leave['date'] }}')">
                                        <i class="bi bi-x-lg"></i> Reject
                                    </button>
                                @endif
                                <a href="{{ route('leaves.edit', $leave['id']) }}" class="btn-edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </a>
                                <button class="btn-delete" onclick="deleteLeave('{{ $leave['id'] }}')">
                                    <i class="bi bi-trash-fill"></i> Delete
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" style="text-align:center; padding:48px; color:#94a3b8;">
                            <i class="bi bi-calendar2-x" style="font-size:40px; display:block; margin-bottom:10px;"></i>
                            No leave records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- ── Holiday Management ──────────────────────────────────────── --}}
<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-flag-fill" style="color:#f59e0b;"></i>
            Public Holidays
        </div>
        @if($isAdmin)
        <button class="btn-primary-custom"
                onclick="document.getElementById('holiday-form-wrap').classList.toggle('d-none')">
            <i class="bi bi-plus-lg"></i> Add Holiday
        </button>
        @endif
    </div>

    @if($isAdmin)
    <div id="holiday-form-wrap" class="d-none px-4 py-3 border-bottom" style="background:#fafbfc;">
        <form id="holiday-form" class="search-bar">
            @csrf
            <input type="date" id="h-date" class="form-control" style="max-width:180px;" required>
            <input type="text" id="h-name" class="form-control" placeholder="Holiday name" style="max-width:240px;" required>
            <button type="submit" class="btn-primary-custom" style="box-shadow:none;">
                <i class="bi bi-check-lg"></i> Save
            </button>
        </form>
    </div>
    @endif

    <div class="table-responsive">
        <table class="hr-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Holiday Name</th>
                    @if($isAdmin)<th style="text-align:center;">Action</th>@endif
                </tr>
            </thead>
            <tbody id="holiday-tbody">
                @forelse($holidays as $h)
                    <tr id="holiday-row-{{ $h['id'] }}">
                        <!-- <td>{{ $h['date'] }}</td> -->
                         <td>{{ \Carbon\Carbon::parse($h['date'])->format('Y-m-d') }}</td>
                        <td>{{ $h['name'] }}</td>
                        @if($isAdmin)
                        <td style="text-align:center;">
                            <button class="btn-delete" onclick="deleteHoliday('{{ $h['id'] }}')">
                                <i class="bi bi-trash-fill"></i> Remove
                            </button>
                        </td>
                        @endif
                    </tr>
                @empty
                    <tr id="no-holidays-row">
                        <td colspan="{{ $isAdmin ? 3 : 2 }}" style="text-align:center; padding:32px; color:#94a3b8;">
                            No holidays defined.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Approval Modal --}}
<div id="approval-modal" style="display:none; position:fixed; inset:0; z-index:9998; background:rgba(0,0,0,0.45); align-items:center; justify-content:center;">
    <div style="background:#fff; border-radius:18px; padding:28px 32px; max-width:460px; width:90%; box-shadow:0 20px 60px rgba(0,0,0,0.2); animation:lcFadeIn 0.25s ease;">
        <div style="font-size:16px; font-weight:700; color:#1e293b; margin-bottom:6px;" id="modal-title">Approve Leave</div>
        <div style="font-size:13px; color:#64748b; margin-bottom:18px;" id="modal-context"></div>
        <label style="font-size:13px; font-weight:600; color:#374151; display:block; margin-bottom:8px;">
            <i class="bi bi-chat-square-text-fill" style="color:#6366f1; margin-right:6px;"></i>
            Approval / Rejection Reason <span style="color:#f43f5e;">*</span>
        </label>
        <textarea id="modal-reason" rows="3" maxlength="500"
                  style="width:100%; padding:11px 14px; font-size:14px; border:1.5px solid rgba(79,70,229,0.2); border-radius:12px; outline:none; resize:vertical; box-sizing:border-box;"
                  placeholder="Provide a reason for this decision…"></textarea>
        <div id="modal-error" style="display:none; font-size:12px; color:#f43f5e; margin-top:6px; padding:6px 10px; background:rgba(244,63,94,0.06); border-radius:8px; border-left:3px solid #f43f5e;">
            Reason is required.
        </div>
        <div style="display:flex; gap:10px; margin-top:20px; justify-content:flex-end;">
            <button onclick="closeApprovalModal()" style="padding:10px 20px; border-radius:12px; border:1.5px solid rgba(79,70,229,0.15); background:transparent; color:#64748b; font-size:14px; font-weight:600; cursor:pointer;">
                Cancel
            </button>
            <button id="modal-confirm-btn" onclick="submitApproval()" style="padding:10px 24px; border-radius:12px; border:none; font-size:14px; font-weight:600; cursor:pointer; color:#fff; background:linear-gradient(135deg,#4f46e5,#6366f1);">
                Confirm
            </button>
        </div>
    </div>
</div>

{{-- Toast --}}
<div id="toast-wrap" style="position:fixed; bottom:24px; right:24px; z-index:9999; display:flex; flex-direction:column; gap:8px;"></div>

@endsection

@section('scripts')
<script>
const CSRF = window.HR.csrf;

function showToast(msg, type = 'success') {
    const wrap = document.getElementById('toast-wrap');
    const t    = document.createElement('div');
    t.style.cssText = `border-radius:12px;padding:14px 18px;font-size:14px;display:flex;align-items:center;gap:10px;box-shadow:0 4px 20px rgba(0,0,0,0.12);min-width:260px;animation:slideIn 0.3s ease;background:${type==='success'?'#ecfdf5':'#fff1f2'};color:${type==='success'?'#065f46':'#9f1239'};`;
    t.innerHTML = `<i class="bi bi-${type==='success'?'check-circle-fill':'exclamation-circle-fill'}"></i><span>${msg}</span>`;
    wrap.appendChild(t);
    setTimeout(() => t.remove(), 3500);
}

function deleteLeave(id) {
    if (!confirm('Delete this leave record? This cannot be undone.')) return;
    fetch(`/leaves/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            document.getElementById(`leave-row-${id}`)?.remove();
            showToast('Leave deleted.');
        } else {
            showToast(d.message || 'Could not delete leave.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}

let _approvalLeaveId = null;
let _approvalStatus  = null;

function openApprovalModal(id, status, name, date) {
    _approvalLeaveId = id;
    _approvalStatus  = status;
    document.getElementById('modal-title').textContent   = status === 'Approved' ? 'Approve Leave' : 'Reject Leave';
    document.getElementById('modal-context').textContent = `Employee: ${name} · Date: ${date}`;
    document.getElementById('modal-reason').value        = '';
    document.getElementById('modal-error').style.display = 'none';
    const modal = document.getElementById('approval-modal');
    modal.style.display = 'flex';
    setTimeout(() => document.getElementById('modal-reason').focus(), 100);
}

function closeApprovalModal() {
    document.getElementById('approval-modal').style.display = 'none';
    _approvalLeaveId = null;
    _approvalStatus  = null;
}

function submitApproval() {
    const reason = document.getElementById('modal-reason').value.trim();
    if (!reason) {
        document.getElementById('modal-error').style.display = 'block';
        return;
    }
    document.getElementById('modal-error').style.display = 'none';
    const btn = document.getElementById('modal-confirm-btn');
    const capturedStatus = _approvalStatus;
    btn.disabled = true;
    btn.textContent = 'Saving…';

    fetch(`/leaves/${_approvalLeaveId}/approve`, {
        method: 'PATCH',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ status: _approvalStatus, approval_reason: reason }),
    })
    .then(r => r.json())
    .then(d => {
        btn.disabled = false;
        btn.textContent = 'Confirm';
        if (d.success) {
            closeApprovalModal();
            showToast(`Leave ${capturedStatus ? capturedStatus.toLowerCase() : 'updated'} successfully.`);
            setTimeout(() => location.reload(), 700);
        } else {
            showToast(d.message || 'Action failed.', 'error');
        }
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = 'Confirm';
        showToast('Network error.', 'error');
    });
}

@if($isAdmin)
document.getElementById('holiday-form')?.addEventListener('submit', function (e) {
    e.preventDefault();
    const date = document.getElementById('h-date').value.trim();
    const name = document.getElementById('h-name').value.trim();
    if (!date || !name) return;
    fetch('/holidays', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify({ date, name }),
    })
    .then(r => r.json())
    .then(d => {
        if (!d.success) { showToast(d.message || 'Failed.', 'error'); return; }
        const tbody = document.getElementById('holiday-tbody');
        document.getElementById('no-holidays-row')?.remove();
        const row = document.createElement('tr');
        row.id = `holiday-row-${d.holiday.id}`;
        row.innerHTML = `<td>${d.holiday.date}</td><td>${d.holiday.name}</td><td style="text-align:center;"><button class="btn-delete" onclick="deleteHoliday('${d.holiday.id}')"><i class="bi bi-trash-fill"></i> Remove</button></td>`;
        tbody.appendChild(row);
        this.reset();
        document.getElementById('holiday-form-wrap').classList.add('d-none');
        showToast('Holiday added.');
    })
    .catch(() => showToast('Network error.', 'error'));
});

function deleteHoliday(id) {
    if (!confirm('Remove this holiday?')) return;
    fetch(`/holidays/${id}`, {
        method: 'DELETE',
        headers: { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json' },
    })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            document.getElementById(`holiday-row-${id}`)?.remove();
            showToast('Holiday removed.');
        } else {
            showToast(d.message || 'Could not remove.', 'error');
        }
    })
    .catch(() => showToast('Network error.', 'error'));
}
@endif
</script>
@endsection

@section('styles')
<style>
.status-badge { display:inline-block; padding:4px 12px; border-radius:20px; font-size:12px; font-weight:600; }
.status-pending  { background:linear-gradient(135deg,#fffbeb,#fde68a); color:#b45309; }
.status-approved { background:linear-gradient(135deg,#ecfdf5,#a7f3d0); color:#065f46; }
.status-rejected { background:linear-gradient(135deg,#fff1f2,#fecdd3); color:#9f1239; }
@keyframes slideIn { from{transform:translateX(40px);opacity:0} to{transform:translateX(0);opacity:1} }
@keyframes lcFadeIn { from{opacity:0;transform:scale(0.95)} to{opacity:1;transform:scale(1)} }
body.dark-mode #approval-modal > div { background:#1e1b4b; color:#e2e8f0; }
body.dark-mode #modal-title { color:#e2e8f0; }
body.dark-mode #modal-context { color:#94a3b8; }
body.dark-mode #modal-reason { background:rgba(30,27,75,0.7); color:#e2e8f0; border-color:rgba(99,102,241,0.25); }
</style>
@endsection
