<?php

namespace App\Http\Controllers\Erp;

use App\Helpers\Qs;
use App\Models\InventoryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class InventoryController extends BaseErpController
{
    protected function canManageInventory(): bool
    {
        return Qs::userIsSchoolOwner() || Qs::userIsAccountant();
    }

    public function index(Request $request)
    {
        $this->authorizeErp($this->canManageInventory());
        $schoolId = $this->schoolId();

        $category = $request->input('category', 'all');
        $search = trim((string) $request->input('search', ''));
        $lowOnly = $request->boolean('low_stock');

        $query = InventoryItem::where('school_id', $schoolId)->orderBy('name');

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        if ($lowOnly) {
            $query->whereColumn('quantity', '<=', 'reorder_level');
        }

        if ($search !== '') {
            $like = Qs::likeOperator();
            $query->where(function ($q) use ($search, $like) {
                $q->where('name', $like, "%{$search}%")
                  ->orWhere('sku', $like, "%{$search}%")
                  ->orWhere('location', $like, "%{$search}%");
            });
        }

        $items = $query->get();

        $allItems = ($category === 'all' && $search === '' && !$lowOnly)
            ? $items
            : InventoryItem::where('school_id', $schoolId)->get(['quantity', 'unit_price', 'reorder_level']);
        $skuCount = $allItems->count();
        $totalUnits = (int) $allItems->sum('quantity');
        $totalValuation = (float) $allItems->sum(fn ($item) => (int) $item->quantity * (float) $item->unit_price);
        $lowStockCount = $allItems->filter(fn ($item) => $item->isLowStock())->count();

        $categories = [
            'stationery'  => 'Stationery & Supplies',
            'uniforms'    => 'School Uniforms',
            'books'       => 'Store Books & Kits',
            'furniture'   => 'Furniture & Fixtures',
            'it_lab'      => 'IT & Lab Equipment',
            'sports'      => 'Sports & Activity',
            'maintenance' => 'Facility & Maintenance',
        ];

        return view('pages.erp.inventory.index', compact(
            'items',
            'categories',
            'category',
            'search',
            'lowOnly',
            'skuCount',
            'totalUnits',
            'totalValuation',
            'lowStockCount'
        ));
    }

    public function store(Request $request)
    {
        $this->authorizeErp($this->canManageInventory());
        $schoolId = $this->schoolId();

        $validated = $request->validate([
            'sku'           => 'nullable|string|max:60',
            'name'          => 'required|string|max:160',
            'category'      => 'required|string|max:60',
            'quantity'      => 'required|integer|min:0|max:1000000',
            'unit_price'    => 'nullable|numeric|min:0|max:9999999',
            'reorder_level' => 'nullable|integer|min:0|max:100000',
            'location'      => 'nullable|string|max:120',
        ]);

        InventoryItem::create([
            'school_id'     => $schoolId,
            'sku'           => $validated['sku'] ?? null,
            'name'          => $validated['name'],
            'category'      => $validated['category'],
            'quantity'      => (int) $validated['quantity'],
            'unit_price'    => (float) ($validated['unit_price'] ?? 0),
            'reorder_level' => (int) ($validated['reorder_level'] ?? 10),
            'location'      => $validated['location'] ?? null,
            'updated_by'    => Auth::id(),
        ]);

        return redirect()->route('erp.inventory.index')
            ->with('flash_success', "Inventory item {$validated['name']} added.");
    }

    protected function findOwnedItem(int $schoolId, int $id): InventoryItem
    {
        $item = InventoryItem::where('school_id', $schoolId)->find($id);
        $this->assertTenant($item, $schoolId);

        return $item;
    }

    public function adjustStock(Request $request, int $id)
    {
        $this->authorizeErp($this->canManageInventory());
        $item = $this->findOwnedItem($this->schoolId(), $id);

        $validated = $request->validate([
            'adjustment_type' => 'required|in:add,issue,set',
            'delta'           => 'required|integer|min:0|max:1000000',
        ]);

        $delta = (int) $validated['delta'];
        $current = (int) $item->quantity;

        if ($validated['adjustment_type'] === 'issue' && $delta > $current) {
            return redirect()->route('erp.inventory.index')
                ->with('flash_danger', "Cannot issue {$delta} units of {$item->name}; only {$current} in stock.");
        }

        $newQty = match ($validated['adjustment_type']) {
            'add' => $current + $delta,
            'issue' => $current - $delta,
            default => $delta,
        };

        $item->update([
            'quantity'   => $newQty,
            'updated_by' => Auth::id(),
        ]);

        return redirect()->route('erp.inventory.index')
            ->with('flash_success', "{$item->name} stock updated to {$newQty}.");
    }

    public function destroy(int $id)
    {
        $this->authorizeErp($this->canManageInventory());
        $item = $this->findOwnedItem($this->schoolId(), $id);

        $item->delete();

        return redirect()->route('erp.inventory.index')
            ->with('flash_success', 'Inventory item removed.');
    }
}
