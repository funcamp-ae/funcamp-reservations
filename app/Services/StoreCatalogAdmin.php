<?php

namespace App\Services;

use App\Models\Stock;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class StoreCatalogAdmin
{
    public function items(string $type): Builder
    {
        $table = $this->table($type);
        $items = DB::table($table)->whereNull($table.'.deleted_at')->select($table.'.*');

        if ($type === 'products') {
            $items->leftJoin('store_product_stock as stock', 'stock.store_product_id', '=', $table.'.id')
                ->addSelect('stock.available_quantity');
        }

        return $items->orderByRaw("COALESCE({$table}.record_order_id, {$table}.id)");
    }

    public function move(string $type, int $id, string $direction): bool
    {
        $table = $this->table($type);

        return Cache::lock("store-catalog-order:{$type}", 10)->block(5, function () use ($table, $id, $direction): bool {
            $items = DB::table($table)->whereNull('deleted_at');
            $item = (clone $items)->find($id);
            abort_if($item === null, 404);

            $position = $item->record_order_id ?? $item->id;
            $up = $direction === 'up';
            $neighbor = $items->whereRaw('COALESCE(record_order_id, id) '.($up ? '<' : '>').' ?', [$position])
                ->orderByRaw('COALESCE(record_order_id, id) '.($up ? 'DESC' : 'ASC'))->first();
            if ($neighbor === null) {
                return false;
            }

            DB::update(
                "UPDATE {$table} SET record_order_id = CASE WHEN id = ? THEN ? ELSE ? END WHERE id IN (?, ?)",
                [$id, $neighbor->record_order_id ?? $neighbor->id, $position, $id, $neighbor->id],
            );

            return true;
        });
    }

    public function save(string $type, ?int $id, array $input, ?UploadedFile $upload): void
    {
        $table = $this->table($type);
        $stockField = $id === null ? 'stock_change' : 'stock_quantity';
        $quantity = null;
        if ($type === 'products') {
            $quantity = $input[$stockField] ?? ($id === null ? 0 : null);
            if ($quantity !== null && ((int) $quantity < 0 || (int) $quantity > 2147483647)) {
                throw ValidationException::withMessages([$stockField => __('store_catalog.stock_range')]);
            }
        }

        $source = ($input['mode'] ?? null) === 'copy'
            ? Stock::query()->findOrFail($input['source_stock_id'])
            : null;

        $name = $input['name'] ?? $source?->name;
        $price = $input['unit_price'] ?? $source?->selling_price;
        if (! filled($name)) {
            throw ValidationException::withMessages(['name' => __('store_catalog.name_required')]);
        }
        if ($price === null || ($type === 'products' && (float) $price <= 0)) {
            throw ValidationException::withMessages(['unit_price' => __('store_catalog.price_required')]);
        }

        $englishName = $input['name'] ?? null;
        $arabicName = $input['name_ar'] ?? null;
        if ($englishName === null && $source !== null) {
            if (preg_match('/\p{Arabic}/u', $name)) {
                $arabicName ??= $name;
            } else {
                $englishName = $name;
            }
        }

        $attributes = [
            'name' => $name,
            'name_en' => $englishName,
            'name_ar' => $arabicName,
            'unit_price' => $price,
            'currency' => 'AED',
            'active' => (bool) $input['active'],
            'updated_at' => now(),
        ];

        $attributes += array_intersect_key($input, array_flip(['description', 'description_ar', 'description_en']));

        $imagePath = null;
        if ($source?->image) {
            $attributes['image_url'] = $source->image;
        }
        if ($upload !== null) {
            $imagePath = $upload->store('funcamp-store/catalog', 'public');
            if ($imagePath === false) {
                throw ValidationException::withMessages(['image' => __('store_catalog.image_failed')]);
            }
            $attributes['image_url'] = asset('storage/'.$imagePath);
        }

        try {
            DB::transaction(function () use ($id, $table, $attributes, $quantity): void {
                if ($id === null) {
                    $id = DB::table($table)->insertGetId($attributes + ['created_at' => now()]);
                    DB::table($table)->where('id', $id)->whereNull('record_order_id')->update(['record_order_id' => $id]);
                } else {
                    $item = DB::table($table)->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->first();
                    abort_if($item === null, 404);
                    DB::table($table)->where('id', $id)->update($attributes);
                }

                if ($quantity !== null) {
                    $this->setStockQuantity($id, (int) $quantity);
                }
            }, 3);
        } catch (Throwable $exception) {
            if ($imagePath !== null) {
                Storage::disk('public')->delete($imagePath);
            }

            throw $exception;
        }
    }

    public function delete(string $type, int $id): void
    {
        $now = now();
        $deleted = DB::table($this->table($type))
            ->where('id', $id)
            ->whereNull('deleted_at')
            ->update(['active' => false, 'deleted_at' => $now, 'updated_at' => $now]);

        abort_if($deleted === 0, 404);
    }

    private function setStockQuantity(int $id, int $quantity): void
    {
        $stock = DB::table('store_product_stock')->where('store_product_id', $id)->lockForUpdate()->first();
        if ($stock === null) {
            DB::table('store_product_stock')->insert([
                'store_product_id' => $id,
                'available_quantity' => $quantity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('store_product_stock')->where('id', $stock->id)
            ->update(['available_quantity' => $quantity, 'updated_at' => now()]);
    }

    private function table(string $type): string
    {
        return match ($type) {
            'products' => 'store_products',
            'services' => 'store_services',
        };
    }
}
