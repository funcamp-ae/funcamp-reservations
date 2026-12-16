<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Services\StoreCatalogAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoreCatalogController extends Controller
{
    public function index(StoreCatalogAdmin $catalog, string $type = 'products'): View
    {
        $ready = $this->schemaReady();

        $items = $ready ? $catalog->items($type)->orderBy('id', 'desc')->paginate(25) : null;

        return view('dashboard.funcamp-store.index', compact('type', 'ready', 'items'));
    }

    public function create(Request $request, string $type): View
    {
        abort_unless($this->schemaReady(), 503);

        $copyStock = $type === 'products' && $request->query('mode') === 'copy';
        $stocks = $copyStock ? Stock::query()->orderBy('name')->get(['id', 'name', 'selling_price']) : collect();

        return view('dashboard.funcamp-store.form', [
            'type' => $type,
            'item' => null,
            'copyStock' => $copyStock,
            'stocks' => $stocks,
        ]);
    }

    public function edit(StoreCatalogAdmin $catalog, string $type, int $id): View
    {
        abort_unless($this->schemaReady(), 503);

        $table = $type === 'products' ? 'store_products' : 'store_services';
        $item = $catalog->items($type)->where($table.'.id', $id)->first();
        abort_if($item === null, 404);

        return view('dashboard.funcamp-store.form', [
            'type' => $type,
            'item' => $item,
            'copyStock' => false,
            'stocks' => collect(),
        ]);
    }

    public function save(Request $request, StoreCatalogAdmin $catalog, string $type, ?int $id = null): RedirectResponse
    {
        abort_unless($this->schemaReady(), 503);

        $canCopy = $type === 'products' && $id === null;
        $isCopy = $canCopy && $request->input('mode') === 'copy';

        $input = $request->validate([
            'mode' => $canCopy ? ['nullable', Rule::in(['manual', 'copy'])] : ['prohibited'],
            'source_stock_id' => $isCopy ? ['required', 'integer', 'exists:stocks,id'] : ['prohibited'],
            'name' => [$isCopy ? 'nullable' : 'required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'unit_price' => [$isCopy ? 'nullable' : 'required', 'regex:/^[0-9]{1,15}(?:\.[0-9]{1,2}0{0,2})?$/D'],
            'active' => ['required', 'boolean'],
            'stock_change' => $type === 'products'
                ? ['nullable', 'integer', $id === null ? 'min:0' : 'min:-2147483647', 'max:2147483647']
                : ['prohibited'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        $catalog->save($type, $id, $input, $request->file('image'));

        return redirect()->route('funcamp-catalog.index', ['type' => $type])->with('success', __('store_catalog.saved'));
    }

    private function schemaReady(): bool
    {
        return Schema::hasColumns('store_products', ['name_ar', 'image_url'])
            && Schema::hasColumns('store_services', ['name_ar', 'image_url'])
            && Schema::hasTable('store_product_stock');
    }
}
