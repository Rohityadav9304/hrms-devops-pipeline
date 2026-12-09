@extends('layouts.app')

@section('title', 'Employees')
@section('page-title', 'Employees')

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">Employees</h1>
        <p class="page-subtitle">Manage all employee records.</p>
    </div>
    <a href="{{ route('employees.create') }}" class="btn-primary-custom">
        <i class="bi bi-plus-lg"></i> Add Employee
    </a>
</div>

<div class="content-card">
    <div class="content-card-header">
        <div class="content-card-title">
            <i class="bi bi-person-lines-fill" style="color:#6366f1;"></i>
            Employee Records
        </div>
    </div>

    {{-- Search & Filter --}}
    <div class="px-4 py-3 border-bottom" style="background:#fafbfc;">
        <form method="GET" action="{{ route('employees.index') }}" class="search-bar">
            <div class="search-input-wrap">
                <i class="bi bi-search"></i>
                <input type="text" id="search" name="search" class="form-control"
                       placeholder="Search by name or email..." value="{{ $search }}">
            </div>
            <div style="min-width:180px;">
                <select id="department" name="department" class="form-select">
                    <option value="">All Departments</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ $department === $dept ? 'selected' : '' }}>
                            {{ $dept }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-primary-custom" style="box-shadow:none;">
                <i class="bi bi-funnel-fill"></i> Filter
            </button>
            <a href="{{ route('employees.index') }}" class="btn-edit" style="background:#f1f5f9; color:#64748b;">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        </form>
    </div>

    {{-- Table --}}
    <div class="table-responsive">
        <table id="employee-table" class="hr-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Department</th>
                    <th>Designation</th>
                    <th>Salary</th>
                    <th>Joining Date</th>
                    <th style="text-align:center;">Login</th>
                    <th style="text-align:center;">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $e)
                    <tr data-name="{{ strtolower($e['name']) }}"
                        data-email="{{ strtolower($e['email']) }}"
                        data-department="{{ $e['department'] }}">
                        <td><span class="emp-id-badge">EMP-{{ str_pad($e['display_id'], 4, '0', STR_PAD_LEFT) }}</span></td>
                        <td style="font-weight:500; color:#1e293b;">{{ $e['name'] }}</td>
                        <td style="color:#64748b;">{{ $e['email'] }}</td>
                        <td><span class="badge-dept">{{ $e['department'] }}</span></td>
                        <td>{{ $e['designation'] }}</td>
                        <td style="font-weight:500;">${{ number_format($e['salary'], 2) }}</td>
                        <!-- <td style="color:#64748b;">{{ $e['joining_date'] }}</td> -->
                        <td style="color:#64748b;">
                            {{ \Carbon\Carbon::parse($e['joining_date'])->format('Y-m-d') }}
                        </td>
                        <td style="text-align:center;">
                            @if(isset($usersByEmployeeId[$e['id']]))
                                @php $linkedUser = $usersByEmployeeId[$e['id']]; @endphp
                                <span class="badge {{ $linkedUser['is_active'] ? 'bg-success' : 'bg-secondary' }}" style="font-size:0.75rem;">
                                    {{ $linkedUser['is_active'] ? 'Active' : 'Inactive' }}
                                </span>
                                <br>
                                <a href="{{ route('users.edit', $e['id']) }}" class="btn-edit" style="margin-top:4px; font-size:0.8rem;">
                                    <i class="bi bi-person-gear"></i> Edit Login
                                </a>
                            @else
                                <a href="{{ route('users.create', $e['id']) }}" class="btn-edit" style="background:#e0e7ff; color:#4f46e5; font-size:0.8rem;">
                                    <i class="bi bi-person-plus"></i> Create Login
                                </a>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            <div style="display:flex; gap:6px; justify-content:center;">
                                <a href="{{ route('employees.edit', $e['id']) }}" class="btn-edit">
                                    <i class="bi bi-pencil-fill"></i> Edit
                                </a>
                                <form method="POST" action="{{ route('employees.destroy', $e['id']) }}" style="display:inline;">
                                    @method('DELETE')
                                    @csrf
                                    <button type="submit" class="btn-delete"
                                            onclick="return confirm('Delete {{ addslashes($e['name']) }}? This cannot be undone.')">
                                        <i class="bi bi-trash-fill"></i> Delete
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align:center; padding:48px; color:#94a3b8;">
                            <i class="bi bi-inbox" style="font-size:40px; display:block; margin-bottom:10px;"></i>
                            No employees found. <a href="{{ route('employees.create') }}">Add the first one.</a>
                        </td>
                    </tr>
                @endforelse
                <tr id="no-results-row" class="d-none">
                    <td colspan="9" style="text-align:center; padding:48px; color:#94a3b8;">
                        <i class="bi bi-search" style="font-size:32px; display:block; margin-bottom:10px;"></i>
                        No employees match your search.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@endsection

@section('scripts')
<script>
(function () {
    const searchInput = document.getElementById('search');
    const deptSelect  = document.getElementById('department');
    const rows        = document.querySelectorAll('#employee-table tbody tr[data-name]');
    const noResults   = document.getElementById('no-results-row');

    if (!searchInput || !rows.length) return;

    function filterRows() {
        const term = searchInput.value.toLowerCase();
        const dept = deptSelect.value;
        let visible = 0;
        rows.forEach(row => {
            const match = (!term || row.dataset.name.includes(term) || row.dataset.email.includes(term))
                       && (!dept || row.dataset.department === dept);
            row.classList.toggle('d-none', !match);
            if (match) visible++;
        });
        if (noResults) noResults.classList.toggle('d-none', visible > 0);
    }

    searchInput.addEventListener('input', filterRows);
    deptSelect.addEventListener('change', filterRows);
})();
</script>
@endsection
