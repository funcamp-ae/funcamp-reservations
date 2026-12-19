<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Stock;
use App\Services\StoreCatalogAdmin;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoreCatalogController extends Controller
{
    public function index(Request $request, StoreCatalogAdmin $catalog, string $type = 'products'): JsonResponse|View
    {
        $ready = $this->schemaReady();

        if ($request->expectsJson()) {
            abort_unless($ready, 503);

            return response()->json([
                'products' => $this->catalogPage($request, $catalog, 'products'),
                'services' => $this->catalogPage($request, $catalog, 'services'),
            ]);
        }

        $items = $ready
            ? $catalog->items($type)
                ->simplePaginate(25, ['*'], $type.'_page')
                ->appends($request->except($type.'_page'))
            : collect();
        $stocks = $ready && $type === 'products' && $request->user()?->can('store.manage')
            ? Stock::query()->orderBy('name')->get(['id', 'name', 'selling_price'])
            : collect();

        return view('dashboard.funcamp-store.index', compact('type', 'ready', 'items', 'stocks'));
    }

    private function catalogPage(Request $request, StoreCatalogAdmin $catalog, string $type): array
    {
        $page = $catalog->items($type)->simplePaginate(25, ['*'], $type.'_page');
        $manage = $request->user()?->can('store.manage');

        return [
            'items' => $page->getCollection()->map(fn (object $item): array => [
                'name' => app()->getLocale() === 'ar' ? ($item->name_ar ?: $item->name) : ($item->name_en ?: $item->name),
                'unit_price' => $item->unit_price,
                'available_quantity' => $item->available_quantity ?? null,
                'active' => (bool) $item->active,
                'edit_url' => $manage ? route('funcamp-catalog.edit', ['type' => $type, 'id' => $item->id]) : null,
            ]),
            'page' => $page->currentPage(),
            'has_more' => $page->hasMorePages(),
        ];
    }

    public function create(Request $request, string $type): View
    {
        abort_unless($this->schemaReady(), 503);

        $copyStock = $type === 'products' && $request->query('mode') === 'copy';
        $stocks = $copyStock ? Stock::query()->orderBy('name')->get(['id', 'name', 'selling_price']) : collect();

        return view($this->formView($request), [
            'type' => $type,
            'item' => null,
            'copyStock' => $copyStock,
            'stocks' => $stocks,
        ]);
    }

    public function edit(Request $request, StoreCatalogAdmin $catalog, string $type, int $id): View
    {
        abort_unless($this->schemaReady(), 503);

        $table = $type === 'products' ? 'store_products' : 'store_services';
        $item = $catalog->items($type)->where($table.'.id', $id)->first();
        abort_if($item === null, 404);

        return view($this->formView($request), [
            'type' => $type,
            'item' => $item,
            'copyStock' => false,
            'stocks' => collect(),
        ]);
    }

    private function formView(Request $request): string
    {
        return $request->boolean('modal') ? 'dashboard.funcamp-store.fields' : 'dashboard.funcamp-store.form';
    }

    public function save(Request $request, StoreCatalogAdmin $catalog, string $type, ?int $id = null): JsonResponse|RedirectResponse
    {
        abort_unless($this->schemaReady(), 503);

        $canCopy = $type === 'products' && $id === null;
        $isCopy = $canCopy && $request->input('mode') === 'copy';

        $input = $request->validate([
            'mode' => $canCopy ? ['nullable', Rule::in(['manual', 'copy'])] : ['prohibited'],
            'source_stock_id' => $isCopy ? ['required', 'integer', 'exists:stocks,id'] : ['prohibited'],
            'name' => [$isCopy ? 'nullable' : 'required', 'string', 'max:255'],
            'name_ar' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'unit_price' => [$isCopy ? 'nullable' : 'required', 'regex:/^[0-9]{1,15}(?:\.[0-9]{1,2}0{0,2})?$/D'],
            'active' => ['required', 'boolean'],
            'is_rentable' => $type === 'products' ? ['sometimes', 'required', 'boolean'] : ['prohibited'],
            'stock_change' => $canCopy ? ['nullable', 'integer', 'min:0', 'max:2147483647'] : ['prohibited'],
            'stock_quantity' => $type === 'products' && $id !== null ? ['nullable', 'integer', 'min:0', 'max:2147483647'] : ['prohibited'],
            'original_stock_quantity' => $type === 'products' && $id !== null ? ['nullable', 'integer', 'min:0', 'max:2147483647'] : ['prohibited'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:20480'],
        ]);

        if (isset($input['stock_quantity'], $input['original_stock_quantity'])
            && (int) $input['stock_quantity'] === (int) $input['original_stock_quantity']) {
            unset($input['stock_quantity']);
        }

        $catalog->save($type, $id, $input, $request->file('image'));

        return $this->catalogResponse($request, $type, __('store_catalog.saved'));
    }

    public function destroy(Request $request, StoreCatalogAdmin $catalog, string $type, int $id): JsonResponse|RedirectResponse
    {
        abort_unless($this->schemaReady(), 503);

        $catalog->delete($type, $id);

        return $this->catalogResponse($request, $type, __('store_catalog.deleted'));
    }

    public function move(Request $request, StoreCatalogAdmin $catalog, string $type, int $id): RedirectResponse
    {
        abort_unless($this->schemaReady(), 503);
        $pageKey = $type.'_page';
        $input = $request->validate([
            'direction' => ['required_without:position', 'prohibits:position', Rule::in(['up', 'down'])],
            'position' => ['required_without:direction', 'integer', 'min:1'],
            $pageKey => ['sometimes', 'integer', 'min:1'],
        ]);
        $destination = $input['direction'] ?? (int) $input['position'];
        $response = redirect()->route('funcamp-catalog.index', ['type' => $type, $pageKey => $input[$pageKey] ?? 1]);

        try {
            if ($catalog->move($type, $id, $destination)) {
                $response->with('success', __('store_catalog.order_updated'));
            }
        } catch (LockTimeoutException) {
            $response->with('error', __('store_catalog.order_busy'));
        }

        return $response;
    }

    private function catalogResponse(Request $request, string $type, string $message): JsonResponse|RedirectResponse
    {
        $url = route('funcamp-catalog.index', ['type' => $type]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'redirect_url' => $url]);
        }

        return redirect()->to($url)->with('success', $message);
    }

    private function schemaReady(): bool
    {
        $columns = ['name_ar', 'name_en', 'image_url', 'deleted_at', 'description', 'description_ar', 'description_en', 'record_order_id'];

        return Schema::hasColumns('store_products', [...$columns, 'is_rentable'])
            && Schema::hasColumns('store_services', $columns)
            && Schema::hasTable('store_product_stock');
    }
}
