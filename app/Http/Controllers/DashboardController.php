<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Message;
use App\Models\Post;
use App\Models\Project;
use App\Models\Task;
use App\Services\ConversationService;
use App\Services\EmployeeService;
use App\Services\LeaveService;
use App\Services\TaskService;
use Carbon\Carbon;
use Illuminate\View\View;

/**
 * DashboardController
 *
 * Admin sees full stats + all employee leave overview.
 * Employee sees only their own leave summary.
 */
class DashboardController extends Controller
{
    public function __construct(
        private EmployeeService $employeeService,
        private LeaveService    $leaveService,
        private TaskService     $taskService,
        private ConversationService $conversationService,
    ) {}

    public function index(): View
    {
        $authUser = session('auth_user');
        $isAdmin  = $authUser['role'] === 'admin';
        $authId   = (int) $authUser['id'];

        // Compute total unread messages and store in session for sidebar badge
        $conversations = $this->conversationService->listForUser($authId);
        $totalUnread   = $conversations->sum('unread_count');
        session(['total_unread_messages' => $totalUnread]);

        // Recent messages widget (5 most recent across all user conversations)
        $recentMessages = Message::whereIn(
                'conversation_id',
                $conversations->pluck('id')
            )
            ->with('sender')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        // Recent discussions widget (5 most recent posts across all forums)
        $recentDiscussions = Post::with(['user', 'forum'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        if ($isAdmin) {
            return $this->adminDashboard($recentMessages, $recentDiscussions);
        }

        return $this->employeeDashboard($authUser['employee_id'], $recentMessages, $recentDiscussions);
    }

    // ── Admin dashboard ────────────────────────────────────────────

    private function adminDashboard($recentMessages, $recentDiscussions): View
    {
        $employees   = $this->employeeService->all();
        $departments = $this->employeeService->departments();
        $summary     = $this->leaveService->summaryByEmployee();
        $totalTaken  = $this->leaveService->totalLeavesAllEmployees();

        $empLeaveRows = [];
        foreach ($employees as $e) {
            $s = $summary[$e['id']] ?? [
                'taken'      => 0,
                'remaining'  => LeaveService::MAX_LEAVES,
                'near_limit' => false,
            ];
            $empLeaveRows[] = [
                'id'         => $e['id'],
                'name'       => $e['name'],
                'department' => $e['department'],
                'taken'      => $s['taken'],
                'remaining'  => $s['remaining'],
                'near_limit' => $s['near_limit'],
                'at_limit'   => $s['taken'] >= LeaveService::MAX_LEAVES,
            ];
        }

        // Sort: at-limit → near-limit → alphabetical
        usort($empLeaveRows, function ($a, $b) {
            if ($a['at_limit']   !== $b['at_limit'])   return $b['at_limit']   <=> $a['at_limit'];
            if ($a['near_limit'] !== $b['near_limit'])  return $b['near_limit'] <=> $a['near_limit'];
            return strcmp($a['name'], $b['name']);
        });

        $announcements = Announcement::query()
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('dashboard', [
            'isAdmin'          => true,
            'totalEmployees'   => count($employees),
            'totalDepartments' => count($departments),
            'totalLeavesTaken' => $totalTaken,
            'nearLimitCount'   => count(array_filter($summary, fn($s) => $s['near_limit'])),
            'empLeaveRows'     => $empLeaveRows,
            'maxLeaves'        => LeaveService::MAX_LEAVES,
            'pieLabels'        => ['Full Day', 'Half Morning', 'Half Afternoon', 'Half Evening'],
            'pieData'          => $this->buildPieData(),
            // Project/task stats
            'totalProjects'    => Project::count(),
            'totalTasks'       => Task::count(),
            'pendingTasks'     => Task::where('status', 'Pending')->count(),
            'announcements'    => $announcements,
            // Communication widgets
            'recentMessages'      => $recentMessages,
            'recentDiscussions'   => $recentDiscussions,
        ]);
    }

    // ── Helpers ────────────────────────────────────────────────────

    private function buildPieData(): array
    {
        $groups = ['full_day' => 0, 'half_morning' => 0, 'half_afternoon' => 0, 'half_evening' => 0];
        foreach ($this->leaveService->all() as $l) {
            if (isset($groups[$l['leave_type']])) {
                $groups[$l['leave_type']] += (float) $l['value'];
            }
        }
        return array_values($groups);
    }

    // ── Employee dashboard ─────────────────────────────────────────

    private function employeeDashboard(?string $employeeId, $recentMessages, $recentDiscussions): View
    {
        if (!$employeeId) {
            // User account not linked to an employee record
            $announcements = Announcement::where('is_active', true)
                ->whereIn('visibility', ['All', 'Employee Only'])
                ->orderByDesc('is_pinned')
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            return view('dashboard', [
                'isAdmin'       => false,
                'employee'      => null,
                'myLeaves'      => [],
                'taken'         => 0,
                'remaining'     => LeaveService::MAX_LEAVES,
                'maxLeaves'     => LeaveService::MAX_LEAVES,
                'leaveTypes'    => LeaveService::leaveTypes(),
                'pieLabels'     => [],
                'pieData'       => [],
                'announcements' => $announcements,
                // Communication widgets
                'recentMessages'    => $recentMessages,
                'recentDiscussions' => $recentDiscussions,
            ]);
        }

        $employee  = $this->employeeService->find($employeeId);
        $allLeaves = $this->leaveService->all();

        // Filter to only this employee's leaves, sorted by date desc
        $myLeaves = array_values(array_filter(
            $allLeaves,
            fn($l) => $l['employee_id'] === $employeeId
        ));
        usort($myLeaves, fn($a, $b) => strcmp($b['date'], $a['date']));

        // Attach type label
        foreach ($myLeaves as &$l) {
            $l['type_label'] = LeaveService::typeLabel($l['leave_type']);
        }
        unset($l);

        $taken     = $this->leaveService->totalTaken($employeeId);
        $remaining = $this->leaveService->remaining($employeeId);

        $empIdInt       = (int) $employeeId;
        $myTasksCount   = Task::where('assigned_to', $empIdInt)->count();
        $upcomingTasks  = $this->taskService->upcomingForEmployee($empIdInt, 7);
        $overdueTasks   = $this->taskService->overdueForEmployee($empIdInt);

        $announcements = Announcement::where('is_active', true)
            ->whereIn('visibility', ['All', 'Employee Only'])
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        return view('dashboard', [
            'isAdmin'    => false,
            'employee'   => $employee,
            'myLeaves'   => $myLeaves,
            'taken'      => $taken,
            'remaining'  => $remaining,
            'maxLeaves'  => LeaveService::MAX_LEAVES,
            'leaveTypes' => LeaveService::leaveTypes(),
            'pieLabels'  => [],
            'pieData'    => [],
            // Task stats
            'myTasksCount'  => $myTasksCount,
            'upcomingCount' => $upcomingTasks->count(),
            'overdueCount'  => $overdueTasks->count(),
            'announcements' => $announcements,
            // Communication widgets
            'recentMessages'    => $recentMessages,
            'recentDiscussions' => $recentDiscussions,
        ]);
    }
}
