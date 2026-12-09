@extends('layouts.app')

@section('title', $isEdit ? 'Edit Leave' : 'Apply Leave')
@section('page-title', $isEdit ? 'Edit Leave' : 'Apply Leave')

@section('content')

{{-- Breadcrumb --}}
<nav style="margin-bottom:20px; font-size:13px; color:#94a3b8;">
    <a href="{{ route('dashboard') }}" style="color:#6366f1; text-decoration:none; font-weight:500;">
        <i class="bi bi-speedometer2 me-1"></i>Dashboard
    </a>
    <span class="mx-2">›</span>
    <a href="{{ route('leaves.index') }}" style="color:#6366f1; text-decoration:none; font-weight:500;">
        Leave Management
    </a>
    <span class="mx-2">›</span>
    <span style="color:#1e293b; font-weight:600;">{{ $isEdit ? 'Edit Leave' : 'Apply Leave' }}</span>
</nav>

{{-- Page header --}}
<div class="page-header">
    <div>
        <h1 class="page-title">{{ $isEdit ? 'Edit Leave' : 'Apply Leave' }}</h1>
        <p class="page-subtitle">{{ $isEdit ? 'Update the leave details below.' : 'Submit a new leave request.' }}</p>
    </div>
    <a href="{{ route('leaves.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
        <i class="bi bi-arrow-left me-1"></i> Back to Leave Management
    </a>
</div>

{{-- Error flash (service-level errors) --}}
@if(session('error'))
    <div class="alert-custom alert-error-custom mb-4">
        <i class="bi bi-exclamation-circle-fill fs-5"></i>
        <span>{{ session('error') }}</span>
        <button type="button" onclick="this.parentElement.remove()"
                style="margin-left:auto;background:none;border:none;cursor:pointer;color:inherit;font-size:18px;line-height:1;">&times;</button>
    </div>
@endif

{{-- Validation error summary --}}
@if($errors->any())
    <div class="lc-error-summary mb-4">
        <div class="lc-error-summary-title">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Please fix the following errors:
        </div>
        <ul class="lc-error-list">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Form card --}}
<div class="lc-form-wrap">
    <div class="content-card lc-card">

        <div class="content-card-header">
            <div class="content-card-title">
                <div class="lc-header-icon">
                    <i class="bi bi-{{ $isEdit ? 'pencil-square' : 'calendar2-plus-fill' }}"></i>
                </div>
                {{ $isEdit ? 'Edit Leave Record' : 'Leave Application' }}
            </div>
            @if($isEdit)
                <span class="emp-id-badge">{{ strtoupper(substr($leave['leave_type'], 0, 1)) }} · {{ $leave['date'] }}</span>
            @endif
        </div>

        <div class="content-card-body">
            @if($isEdit)
                <form method="POST" action="{{ route('leaves.update', $leave['id']) }}" id="leave-form">
                    @csrf
                    @method('PUT')
            @else
                <form method="POST" action="{{ route('leaves.store') }}" id="leave-form">
                    @csrf
            @endif

                {{-- Employee --}}
                <div class="lc-field">
                    <label class="lc-label" for="employee_id">
                        <i class="bi bi-person-fill lc-field-icon"></i>
                        Employee <span class="text-danger">*</span>
                    </label>
                    @if($isAdmin)
                        {{-- In edit mode: disable dropdown (employee cannot change) --}}
                        @if($isEdit)
                            <input type="hidden" name="employee_id" value="{{ old('employee_id', $leave['employee_id'] ?? '') }}">
                            <select id="employee_id"
                                    class="lc-input lc-input--disabled"
                                    disabled>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp['id'] }}"
                                        {{ ($leave['employee_id'] ?? '') === $emp['id'] ? 'selected' : '' }}>
                                        {{ $emp['name'] }} — {{ $emp['department'] }}
                                    </option>
                                @endforeach
                            </select>
                            <div class="lc-field-hint">
                                <i class="bi bi-lock-fill me-1"></i>Employee cannot be changed when editing.
                            </div>
                        @else
                            <select id="employee_id" name="employee_id"
                                    class="lc-input @error('employee_id') lc-input--error @enderror"
                                    required onchange="loadRemaining(this.value)">
                                <option value="">Select employee…</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp['id'] }}"
                                        {{ old('employee_id', '') === $emp['id'] ? 'selected' : '' }}>
                                        {{ $emp['name'] }} — {{ $emp['department'] }}
                                    </option>
                                @endforeach
                            </select>
                        @endif
                    @else
                        <input type="hidden" name="employee_id" value="{{ $employees[0]['id'] }}">
                        <div class="lc-locked-field">
                            <i class="bi bi-person-check-fill" style="color:#6366f1;"></i>
                            {{ $employees[0]['name'] }} — {{ $employees[0]['department'] }}
                        </div>
                    @endif
                    @error('employee_id')
                        <div class="lc-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Date --}}
                <div class="lc-field">
                    <label class="lc-label" for="date">
                        <i class="bi bi-calendar3 lc-field-icon"></i>
                        Date <span class="text-danger">*</span>
                    </label>
                    <input type="date" id="date" name="date"
                           class="lc-input @error('date') lc-input--error @enderror"
                           value="{{ old('date', $leave['date'] ?? '') }}"
                           required>
                    @error('date')
                        <div class="lc-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Leave Type --}}
                <div class="lc-field">
                    <label class="lc-label" for="leave_type">
                        <i class="bi bi-tag-fill lc-field-icon"></i>
                        Leave Type <span class="text-danger">*</span>
                    </label>
                    <select id="leave_type" name="leave_type"
                            class="lc-input @error('leave_type') lc-input--error @enderror"
                            required>
                        <option value="">Select type…</option>
                        @foreach($leaveTypes as $val => $label)
                            <option value="{{ $val }}"
                                {{ old('leave_type', $leave['leave_type'] ?? '') === $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                    @error('leave_type')
                        <div class="lc-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Reason for Leave --}}
                <div class="lc-field">
                    <label class="lc-label" for="reason">
                        <i class="bi bi-chat-text-fill lc-field-icon"></i>
                        Reason for Leave <span style="font-weight:400; color:#94a3b8; font-size:12px;">(Optional)</span>
                    </label>
                    <textarea id="reason" name="reason"
                              class="lc-input @error('reason') lc-input--error @enderror"
                              rows="3"
                              maxlength="500"
                              placeholder="Briefly describe the reason for your leave…">{{ old('reason', $leave['reason'] ?? '') }}</textarea>
                    @error('reason')
                        <div class="lc-error">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Status (admin only) --}}
                @if($isAdmin)
                <div class="lc-field">
                    <label class="lc-label" for="status">
                        <i class="bi bi-check-circle-fill lc-field-icon"></i>
                        Status
                    </label>
                    <select id="status" name="status" class="lc-input">
                        @foreach(['Pending','Approved','Rejected'] as $s)
                            <option value="{{ $s }}"
                                {{ old('status', $leave['status'] ?? 'Pending') === $s ? 'selected' : '' }}>
                                {{ $s }}
                            </option>
                        @endforeach
                    </select>
                </div>
                @else
                    <input type="hidden" name="status" value="Pending">
                @endif

                {{-- Leave usage indicator --}}
                @php
                    $indicatorEmpId = $isAdmin ? null : ($employees[0]['id'] ?? null);
                    $taken          = $indicatorEmpId ? app(\App\Services\LeaveService::class)->totalTaken($indicatorEmpId) : 0;
                    $remaining      = $indicatorEmpId ? app(\App\Services\LeaveService::class)->remaining($indicatorEmpId) : $maxLeaves;
                    $pct            = $maxLeaves > 0 ? min(100, ($taken / $maxLeaves) * 100) : 0;
                    $barBg          = $pct >= 100 ? '#f43f5e' : ($pct >= 80 ? 'linear-gradient(90deg,#f59e0b,#f97316)' : 'linear-gradient(90deg,#4f46e5,#f97316)');
                @endphp
                <div id="leave-indicator" class="lc-indicator {{ $isAdmin ? 'd-none' : '' }}">
                    <div class="lc-indicator-row">
                        <span><i class="bi bi-calendar2-minus me-1"></i>Leaves taken</span>
                        <strong id="ind-taken">{{ $isAdmin ? '—' : $taken }}</strong>
                    </div>
                    <div class="lc-indicator-row">
                        <span><i class="bi bi-calendar2-check me-1"></i>Remaining</span>
                        <strong id="ind-remaining">{{ $isAdmin ? '—' : $remaining }}</strong>
                    </div>
                    <div class="lc-indicator-track">
                        <div id="ind-bar" class="lc-indicator-bar"
                             style="width:{{ $isAdmin ? 0 : $pct }}%; background:{{ $barBg }};"></div>
                    </div>
                </div>

                {{-- Actions --}}
                <div class="lc-actions">
                    <button type="submit" class="btn-primary-custom" id="submit-btn">
                        <span id="submit-spinner" class="d-none">
                            <span class="spinner-border spinner-border-sm me-2" role="status"></span>
                        </span>
                        <i id="submit-icon" class="bi bi-check-lg me-1"></i>
                        <span id="submit-label">{{ $isEdit ? 'Update Leave' : 'Apply Leave' }}</span>
                    </button>
                    <a href="{{ route('leaves.index') }}" class="lc-btn-cancel">
                        <i class="bi bi-arrow-left me-1"></i> Back to List
                    </a>
                </div>

            </form>
        </div>
    </div>
</div>

@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {

    // Submit loading state
    document.getElementById('leave-form').addEventListener('submit', function () {
        const btn    = document.getElementById('submit-btn');
        const spinner = document.getElementById('submit-spinner');
        const icon   = document.getElementById('submit-icon');
        btn.disabled = true;
        spinner.classList.remove('d-none');
        icon.classList.add('d-none');
        document.getElementById('submit-label').textContent = 'Submitting…';
    });

    // Admin: load remaining when employee changes
    window.loadRemaining = function (employeeId) {
        if (!employeeId) return;
        document.getElementById('leave-indicator').classList.remove('d-none');
        fetch(`/leaves/remaining/${employeeId}`, {
            headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.HR.csrf }
        })
        .then(r => r.json())
        .then(d => {
            document.getElementById('ind-taken').textContent     = d.taken;
            document.getElementById('ind-remaining').textContent = d.remaining;
            const pct = Math.min(100, (d.taken / d.max) * 100);
            const bar = document.getElementById('ind-bar');
            bar.style.width      = pct + '%';
            bar.style.background = d.at_limit ? '#f43f5e'
                : (pct >= 80 ? 'linear-gradient(90deg,#f59e0b,#f97316)'
                             : 'linear-gradient(90deg,#4f46e5,#f97316)');
        })
        .catch(() => {});
    };

});
</script>
@endsection

@section('styles')
<style>
.lc-form-wrap { max-width: 600px; margin: 0 auto; }

.lc-card { animation: lcFadeIn 0.35s ease both; }
@keyframes lcFadeIn {
    from { opacity: 0; transform: translateY(16px); }
    to   { opacity: 1; transform: translateY(0); }
}

.lc-header-icon {
    width: 34px; height: 34px;
    background: linear-gradient(135deg, #4f46e5, #f97316);
    border-radius: 10px;
    display: inline-flex; align-items: center; justify-content: center;
    color: #fff; font-size: 16px;
    box-shadow: 0 3px 10px rgba(79,70,229,0.3);
}

.lc-field { margin-bottom: 20px; }
.lc-label {
    display: flex; align-items: center; gap: 7px;
    font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 8px;
}
.lc-field-icon { color: #6366f1; font-size: 14px; }

.lc-input {
    width: 100%; padding: 11px 14px; font-size: 14px; color: #1e293b;
    background: rgba(248,250,252,0.9);
    border: 1.5px solid rgba(79,70,229,0.15); border-radius: 12px;
    outline: none; appearance: auto; box-sizing: border-box;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.lc-input:focus {
    border-color: #4f46e5;
    box-shadow: 0 0 0 3px rgba(79,70,229,0.12);
    background: #fff;
}
.lc-input--error { border-color: #f43f5e !important; }
.lc-input--error:focus { box-shadow: 0 0 0 3px rgba(244,63,94,0.12) !important; }

.lc-input--disabled {
    opacity: 0.65;
    cursor: not-allowed;
    background: rgba(241,245,249,0.9);
    border-color: rgba(79,70,229,0.08);
}

.lc-error {
    font-size: 12px; color: #f43f5e; margin-top: 6px;
    display: flex; align-items: center; gap: 6px;
    padding: 6px 10px;
    background: rgba(244,63,94,0.06);
    border-radius: 8px;
    border-left: 3px solid #f43f5e;
    font-weight: 500;
}
.lc-error::before { content: '⚠'; font-size: 11px; }

.lc-field-hint {
    font-size: 12px; color: #94a3b8; margin-top: 5px;
    display: flex; align-items: center; gap: 4px;
}

/* Validation error summary banner */
.lc-error-summary {
    background: rgba(255,241,242,0.95);
    border: 1px solid rgba(244,63,94,0.25);
    border-left: 4px solid #f43f5e;
    border-radius: 14px;
    padding: 16px 20px;
}
.lc-error-summary-title {
    font-size: 14px; font-weight: 700; color: #9f1239;
    margin-bottom: 8px;
    display: flex; align-items: center;
}
.lc-error-list {
    margin: 0; padding-left: 20px;
    font-size: 13px; color: #be123c;
}
.lc-error-list li { margin-bottom: 3px; }

.lc-locked-field {
    display: flex; align-items: center; gap: 10px;
    padding: 11px 14px;
    background: rgba(99,102,241,0.06);
    border: 1.5px solid rgba(79,70,229,0.15); border-radius: 12px;
    font-size: 14px; font-weight: 500; color: #1e293b;
}

.lc-indicator {
    background: rgba(248,250,252,0.9);
    border: 1px solid rgba(79,70,229,0.1);
    border-radius: 12px; padding: 14px 16px; margin-bottom: 20px; font-size: 13px;
}
.lc-indicator-row {
    display: flex; justify-content: space-between; align-items: center;
    margin-bottom: 6px; color: #64748b;
}
.lc-indicator-row strong { color: #1e293b; font-size: 14px; }
.lc-indicator-track { background: #e2e8f0; border-radius: 99px; height: 7px; overflow: hidden; margin-top: 10px; }
.lc-indicator-bar { height: 100%; border-radius: 99px; background: linear-gradient(90deg,#4f46e5,#f97316); transition: width 0.4s cubic-bezier(.4,0,.2,1); }

.lc-actions {
    display: flex; align-items: center; gap: 12px;
    padding-top: 20px; border-top: 1px solid rgba(79,70,229,0.08); margin-top: 4px;
}
.lc-btn-cancel {
    padding: 10px 20px; border-radius: 12px;
    border: 1.5px solid rgba(79,70,229,0.15); background: transparent;
    color: #64748b; font-size: 14px; font-weight: 600; text-decoration: none;
    display: inline-flex; align-items: center;
    transition: background 0.2s, color 0.2s, transform 0.15s;
}
.lc-btn-cancel:hover { background: rgba(79,70,229,0.06); color: #4f46e5; transform: translateY(-1px); }

body.dark-mode .lc-input { background: rgba(30,27,75,0.7); color: #e2e8f0; border-color: rgba(99,102,241,0.25); }
body.dark-mode textarea.lc-input { background: rgba(30,27,75,0.7); color: #e2e8f0; border-color: rgba(99,102,241,0.25); }
body.dark-mode .lc-input:focus { background: rgba(30,27,75,0.9); border-color: #6366f1; }
body.dark-mode .lc-input--disabled { background: rgba(15,14,26,0.5); }
body.dark-mode .lc-locked-field { background: rgba(30,27,75,0.5); color: #e2e8f0; }
body.dark-mode .lc-indicator { background: rgba(30,27,75,0.6); border-color: rgba(99,102,241,0.2); }
body.dark-mode .lc-label { color: #cbd5e1; }
body.dark-mode .lc-field-hint { color: #64748b; }
body.dark-mode .lc-btn-cancel { color: #94a3b8; border-color: rgba(99,102,241,0.25); }
body.dark-mode .lc-btn-cancel:hover { color: #a5b4fc; }
body.dark-mode .lc-error-summary { background: rgba(127,29,29,0.2); border-color: rgba(244,63,94,0.3); }
body.dark-mode .lc-error-summary-title { color: #fca5a5; }
body.dark-mode .lc-error-list { color: #fca5a5; }

@media (max-width: 575.98px) {
    .lc-form-wrap { max-width: 100%; }
    .lc-actions { flex-direction: column; align-items: stretch; }
    .lc-btn-cancel { text-align: center; justify-content: center; }
}
</style>
@endsection
