<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** MODULE 4: Stock Movement and Quantity Tracking. */
class StockMovementController extends Controller
{
    public function __construct(private StockMovementService $movements)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'batch_id' => ['nullable', 'integer', 'exists:batches,id'],
            'type' => ['nullable', Rule::in(StockMovementService::FILTER_TYPES)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('stock_movement.index', [
            'transactions' => $this->movements->getHistory($filters),
            'products' => $this->movements->getProducts(),
            'filters' => $filters,
            'wasteToday' => $request->user()->hasRole(Role::MANAGER)
                ? $this->movements->getWastageToday()
                : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $this->requireStaffRole($request);

        return view('stock_movement.create', [
            'batches' => $this->movements->getBatchOptions(),
            'wasteReasons' => StockMovementService::WASTE_REASONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireStaffRole($request);

        $isWastage = $request->input('type') === 'wastage';

        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'type' => ['required', Rule::in(StockMovementService::TYPES)],
            'quantity' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'decimal:0,2', 'not_in:0'],
            'waste_reason' => [Rule::requiredIf($isWastage), 'nullable', Rule::in(StockMovementService::WASTE_REASONS)],
            'remarks' => [
                Rule::requiredIf($isWastage && $request->input('waste_reason') === 'Other'),
                'nullable', 'string', 'max:1000',
            ],
        ], [
            'remarks.required' => 'Please describe what happened when the reason is "Other".',
        ]);

        if ($data['type'] !== 'adjustment' && (float) $data['quantity'] <= 0) {
            return back()->withInput()->withErrors(['quantity' => 'Received, used and wastage quantities must be positive.']);
        }

        $saved = $this->movements->recordMovement(
            (int) $data['batch_id'],
            (int) $request->user()->id,
            $data['type'],
            (float) $data['quantity'],
            $data['remarks'] ?? null,
            $data['waste_reason'] ?? null,
        );

        if (! $saved) {
            return back()->withInput()->with('error', 'Cannot record movement. Check quantity, available stock and expiry date (expired stock can only be recorded as wastage).');
        }

        return redirect()->route('stock_movement.index')->with('success', 'Stock movement recorded successfully.');
    }

    private function requireStaffRole(Request $request): void
    {
        abort_unless($request->user()?->hasRole(Role::MANAGER, Role::WAREHOUSE), 403);
    }
}
