<?php

namespace App\Http\Controllers;

use App\Services\EmployeeService;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * LeaveController
 *
 * All create/edit operations use dedicated pages (no modals).
 * Delete, approve, and holiday management remain AJAX.
 */
class LeaveController extends Controller
{
    public function __construct(
        private LeaveService    $leaveService,
        private EmployeeService $employeeService,
    ) {}

    // ── List ───────────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $authUser  = session('auth_user');
        $isAdmin   = $authUser['role'] === 'admin';
        $employees = $this->employeeService->all();
        $leaves    = $this->leaveService->all();

        // Build a name-only lookup map for display (avoids passing full employee objects)
        $nameMap = [];
        foreach ($employees as $e) {
            $nameMap[$e['id']] = $e['name'];
        }

        foreach ($leaves as &$l) {
            $l['employee_name'] = $nameMap[$l['employee_id']] ?? 'Unknown';
            $l['type_label']    = LeaveService::typeLabel($l['leave_type']);
        }
        unset($l);

        if (!$isAdmin) {
            $myEmpId   = (int) ($authUser['employee_id'] ?? 0);
            $leaves    = array_filter($leaves, fn($l) => (int) $l['employee_id'] === $myEmpId);
            $employees = array_filter($employees, fn($e) => (int) $e['id'] === $myEmpId);
        }

        $filterEmp    = $request->input('filter_employee', '');
        $filterFrom   = $request->input('filter_from', '');
        $filterTo     = $request->input('filter_to', '');
        $filterStatus = $request->input('filter_status', '');

        if ($filterEmp)    $leaves = array_filter($leaves, fn($l) => (int) $l['employee_id'] === (int) $filterEmp);
        if ($filterFrom)   $leaves = array_filter($leaves, fn($l) => $l['date'] >= $filterFrom);
        if ($filterTo)     $leaves = array_filter($leaves, fn($l) => $l['date'] <= $filterTo);
        if ($filterStatus) $leaves = array_filter($leaves, fn($l) => ($l['status'] ?? 'Pending') === $filterStatus);

        $leaves = array_values($leaves);
        usort($leaves, fn($a, $b) => strcmp($b['date'], $a['date']));

        return view('leaves.index', [
            'leaves'         => $leaves,
            'employees'      => array_values($employees),
            'summary'        => $this->leaveService->summaryByEmployee(),
            'holidays'       => $this->leaveService->allHolidays(),
            'maxLeaves'      => LeaveService::MAX_LEAVES,
            'totalTaken'     => $this->leaveService->totalLeavesAllEmployees(),
            'filterEmployee' => $filterEmp,
            'filterFrom'     => $filterFrom,
            'filterTo'       => $filterTo,
            'filterStatus'   => $filterStatus,
            'isAdmin'        => $isAdmin,
        ]);
    }

    // ── Create ─────────────────────────────────────────────────────

    public function create(): View|RedirectResponse
    {
        return $this->buildForm(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLeave($request);
        $validated['employee_id'] = (int) $validated['employee_id'];

        $authUser = session('auth_user');
        if ($authUser['role'] !== 'admin') {
            $validated['employee_id'] = (int) $authUser['employee_id'];
            $validated['status']      = 'Pending';
        }

        try {
            $this->leaveService->create($validated);
            return redirect()->route('leaves.index')->with('success', 'Leave applied successfully.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    // ── Edit ───────────────────────────────────────────────────────

    public function edit(string $id): View|RedirectResponse
    {
        $leave = $this->leaveService->find((int) $id);
        if (!$leave) {
            return redirect()->route('leaves.index')->with('error', 'Leave not found.');
        }

        // Employees can only edit their own pending leaves
        $authUser = session('auth_user');
        if ($authUser['role'] !== 'admin') {
            if ($leave['employee_id'] != $authUser['employee_id']) {
                return redirect()->route('leaves.index')->with('error', 'Unauthorized.');
            }
            if (($leave['status'] ?? 'Pending') !== 'Pending') {
                return redirect()->route('leaves.index')->with('error', 'Only pending leaves can be edited.');
            }
        }

        return $this->buildForm($leave);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $leave = $this->leaveService->find((int) $id);
        if (!$leave) {
            return redirect()->route('leaves.index')->with('error', 'Leave not found.');
        }

        $authUser = session('auth_user');
        if ($authUser['role'] !== 'admin') {
            if ($leave['employee_id'] != $authUser['employee_id']) {
                return redirect()->route('leaves.index')->with('error', 'Unauthorized.');
            }
            if (($leave['status'] ?? 'Pending') !== 'Pending') {
                return redirect()->route('leaves.index')->with('error', 'Only pending leaves can be edited.');
            }
        }

        $validated = $this->validateLeave($request);
        $validated['employee_id'] = (int) $validated['employee_id'];

        if ($authUser['role'] !== 'admin') {
            $validated['employee_id'] = (int) $authUser['employee_id'];
            $validated['status']      = 'Pending';
        }

        try {
            $this->leaveService->update((int) $id, $validated);
            return redirect()->route('leaves.index')->with('success', 'Leave updated successfully.');
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    // ── Delete (AJAX) ──────────────────────────────────────────────

    public function destroy(string $id): JsonResponse
    {
        $authUser = session('auth_user');
        $leave    = $this->leaveService->find((int) $id);

        if (!$leave) {
            return response()->json(['success' => false, 'message' => 'Leave not found.'], 404);
        }

        if ($authUser['role'] !== 'admin') {
            if ($leave['employee_id'] != $authUser['employee_id']) {
                return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
            }
            if (($leave['status'] ?? 'Pending') !== 'Pending') {
                return response()->json(['success' => false, 'message' => 'Only pending leaves can be deleted.'], 403);
            }
        }

        $this->leaveService->delete((int) $id);
        return response()->json(['success' => true]);
    }

    // ── Approve (AJAX, admin only) ─────────────────────────────────

    public function approve(Request $request, string $id): JsonResponse
    {
        if (session('auth_user')['role'] !== 'admin') {
            return response()->json(['success' => false, 'message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'status'          => 'required|in:Approved,Rejected',
            'approval_reason' => 'required|string|max:500',
        ]);
        $leave     = $this->leaveService->find((int) $id);

        if (!$leave) {
            return response()->json(['success' => false, 'message' => 'Leave not found.'], 404);
        }

        $updated = $this->leaveService->update((int) $id, array_merge($leave, [
            'status'          => $validated['status'],
            'approval_reason' => $validated['approval_reason'],
        ]));
        return response()->json(['success' => true, 'leave' => $updated]);
    }

    // ── Holidays (AJAX, admin only) ────────────────────────────────

    public function storeHoliday(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => 'required|date',
            'name' => 'required|string|max:255',
        ]);

        try {
            $holiday = $this->leaveService->addHoliday($validated['date'], $validated['name']);
            return response()->json(['success' => true, 'holiday' => $holiday]);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function destroyHoliday(string $id): JsonResponse
    {
        $deleted = $this->leaveService->deleteHoliday((int) $id);
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Holiday not found.'], 404);
        }
        return response()->json(['success' => true]);
    }

    // ── Remaining (AJAX — used by form page indicator) ─────────────

    public function remaining(string $employeeId): JsonResponse
    {
        $remaining = $this->leaveService->remaining((int) $employeeId);
        return response()->json([
            'taken'     => $this->leaveService->totalTaken((int) $employeeId),
            'remaining' => $remaining,
            'max'       => LeaveService::MAX_LEAVES,
            'at_limit'  => $remaining <= 0,
        ]);
    }

    // ── Private helpers ────────────────────────────────────────────

    /**
     * Build the shared create/edit form view.
     * Pass null for $leave to get the create form.
     */
    private function buildForm(?array $leave): View|RedirectResponse
    {
        $authUser  = session('auth_user');
        $isAdmin   = $authUser['role'] === 'admin';
        $employees = $this->employeeService->all();
        $isEdit    = $leave !== null;

        if (!$isAdmin) {
            $myEmpId   = (int) ($authUser['employee_id'] ?? 0);
            $employees = array_values(array_filter($employees, fn($e) => (int) $e['id'] === $myEmpId));

            if (empty($employees)) {
                return redirect()->route('leaves.index')
                    ->with('error', 'Your account is not linked to an employee record. Contact admin.');
            }

            // Only block on create — editing an existing leave is always allowed if pending
            if (!$isEdit && $this->leaveService->remaining($myEmpId) <= 0) {
                return redirect()->route('leaves.index')
                    ->with('error', 'You have reached the maximum leave limit of ' . LeaveService::MAX_LEAVES . ' days.');
            }
        }

        return view('leaves.form', [
            'leave'      => $leave,
            'isEdit'     => $isEdit,
            'employees'  => $employees,
            'leaveTypes' => LeaveService::leaveTypes(),
            'maxLeaves'  => LeaveService::MAX_LEAVES,
            'isAdmin'    => $isAdmin,
        ]);
    }

    /** Shared validation rules for create and update. */
    private function validateLeave(Request $request): array
    {
        return $request->validate([
            'employee_id' => 'required',
            'date'        => 'required|date',
            'leave_type'  => 'required|in:full_day,half_morning,half_afternoon,half_evening',
            'status'      => 'nullable|in:Pending,Approved,Rejected',
            'reason'      => 'nullable|string|max:500',
        ]);
    }
}
