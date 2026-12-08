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
            'type' => ['nullable', Rule::in(['received', 'used', 'adjustment'])],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        return view('stock_movement.index', [
            'transactions' => $this->movements->getHistory($filters),
            'products' => $this->movements->getProducts(),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request): View
    {
        $this->requireStaffRole($request);
        return view('stock_movement.create', [
            'batches' => $this->movements->getBatchOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->requireStaffRole($request);

        $data = $request->validate([
            'batch_id' => ['required', 'integer', 'exists:batches,id'],
            'type' => ['required', Rule::in(['received', 'used', 'adjustment'])],
            'quantity' => ['required', 'numeric', 'between:-99999999.99,99999999.99', 'decimal:0,2', 'not_in:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['type'] !== 'adjustment' && (float) $data['quantity'] <= 0) {
            return back()->withInput()->withErrors(['quantity' => 'Received/used quantity must be positive.']);
        }

        $saved = $this->movements->recordMovement(
            (int) $data['batch_id'],
            (int) $request->user()->id,
            $data['type'],
            (float) $data['quantity'],
            $data['remarks'] ?? null,
        );

        if (! $saved) {
            return back()->withInput()->with('error', 'Cannot record movement. Check quantity, available stock and expiry date.');
        }

        return redirect()->route('stock_movement.index')->with('success', 'Stock movement recorded successfully.');
    }

    private function requireStaffRole(Request $request): void
    {
        abort_unless($request->user()?->hasRole(Role::MANAGER, Role::WAREHOUSE), 403);
    }
}
