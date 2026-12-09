<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Employee;
use App\Services\AssetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function __construct(
        private AssetService $assetService,
    ) {}

    // ── Admin: Asset List ──────────────────────────────────────────

    public function index(): View
    {
        $assets = Asset::with('activeAssignment.employee')->paginate(15);

        return view('assets.index', compact('assets'));
    }

    // ── Admin: Create ──────────────────────────────────────────────

    public function create(): View
    {
        return view('assets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|in:Electronics,Accessories,Furniture,Other',
            'serial_number' => 'required|string|max:255|unique:assets,serial_number',
            'status'        => 'required|in:Available,Assigned,In Repair,Retired',
            'purchase_date' => 'nullable|date',
            'brand'         => 'nullable|string|max:255',
            'model'         => 'nullable|string|max:255',
        ]);

        $this->assetService->create($validated);

        return redirect()->route('assets.index')->with('success', 'Asset created successfully.');
    }

    // ── Admin: Edit ────────────────────────────────────────────────

    public function edit(int $id): View|RedirectResponse
    {
        try {
            $asset = $this->assetService->find($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return redirect()->route('assets.index')->with('error', 'Asset not found.');
        }

        return view('assets.edit', compact('asset'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'name'          => 'required|string|max:255',
            'category'      => 'required|in:Electronics,Accessories,Furniture,Other',
            'serial_number' => "required|string|max:255|unique:assets,serial_number,{$id},id",
            'status'        => 'required|in:Available,Assigned,In Repair,Retired',
            'purchase_date' => 'nullable|date',
            'brand'         => 'nullable|string|max:255',
            'model'         => 'nullable|string|max:255',
        ]);

        try {
            $this->assetService->update($id, $validated);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return redirect()->route('assets.index')->with('error', 'Asset not found.');
        }

        return redirect()->route('assets.index')->with('success', 'Asset updated successfully.');
    }

    // ── Admin: Delete ──────────────────────────────────────────────

    public function destroy(int $id): RedirectResponse
    {
        try {
            $this->assetService->delete($id);
        } catch (\RuntimeException $e) {
            return redirect()->route('assets.index')->with('error', $e->getMessage());
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return redirect()->route('assets.index')->with('error', 'Asset not found.');
        }

        return redirect()->route('assets.index')->with('success', 'Asset deleted successfully.');
    }

    // ── Admin: Assign ──────────────────────────────────────────────

    public function assign(int $id): View|RedirectResponse
    {
        try {
            $asset = $this->assetService->find($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            return redirect()->route('assets.index')->with('error', 'Asset not found.');
        }

        $employees = Employee::orderBy('name')->get();

        return view('assets.assign', compact('asset', 'employees'));
    }

    public function storeAssignment(Request $request, int $id): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id'   => 'required|exists:employees,id',
            'assigned_date' => 'required|date',
            'notes'         => 'nullable|string',
        ]);

        try {
            $this->assetService->assign(
                $id,
                (int) $validated['employee_id'],
                $validated['assigned_date'],
                $validated['notes'] ?? null,
            );
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('success', 'Asset assigned successfully.');
    }

    // ── Admin: Return ──────────────────────────────────────────────

    public function return(int $assignmentId): RedirectResponse
    {
        try {
            $this->assetService->return($assignmentId);
        } catch (\RuntimeException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('assets.index')->with('success', 'Asset returned successfully.');
    }

    // ── Employee: My Assets ────────────────────────────────────────

    public function myAssets(): View
    {
        $employeeId  = session('auth_user')['employee_id'];
        $assignments = $this->assetService->myAssets((int) $employeeId);

        return view('assets.my-assets', compact('assignments'));
    }
}
