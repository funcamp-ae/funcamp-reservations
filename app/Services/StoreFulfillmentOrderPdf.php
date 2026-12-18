<?php

namespace App\Services;

use App\Models\Order;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

final class StoreFulfillmentOrderPdf
{
    public function render(
        object $order,
        Collection $lines,
        ?Order $reservation,
        ?object $customer,
        string $camp,
        string $payment,
        string $paymentLabel,
    ): string {
        $total = BigDecimal::of($order->total_amount);
        $totalLabel = $total->toScale(2, RoundingMode::HALF_UP);
        $orderedAt = $order->created_at
            ? CarbonImmutable::parse($order->created_at, 'UTC')->setTimezone(config('app.timezone'))
            : null;
        $details = [
            ['نوع المخيم', 'Camp', $camp],
            ['رقم الطلب', 'Order No.', '#'.$order->id],
            ['اسم العميل', 'Customer Name', $customer?->name],
            ['رقم الهاتف', 'Mobile', $customer?->phone],
            ['تاريخ الحجز', 'Booking Date', $reservation?->date ? CarbonImmutable::parse($reservation->date)->format('d/m/Y') : null],
            ['وقت الطلب', 'Order Time', $orderedAt?->format('h:i A')],
        ];

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'tempDir' => storage_path('app'),
        ]);
        $pdf->SetDirectionality('rtl');
        $images = $this->catalogImages($lines, $pdf);
        $items = $lines->map(function (object $line) use ($lines, $total, $totalLabel, $images): array {
            $unitPrice = $line->unit_price_snapshot ?? null;
            $amount = null;
            if ($unitPrice !== null) {
                $lineAmount = BigDecimal::of($unitPrice)->multipliedBy($line->quantity)->stripTrailingZeros();
                $amount = $lineAmount->toScale(max(2, $lineAmount->getScale()));
            } elseif ($lines->count() === 1 || $total->isZero()) {
                $amount = $totalLabel;
            }

            return [
                'name' => $line->item_name_snapshot,
                'names' => array_values(array_unique(array_filter([
                    $line->item_name_ar_snapshot ?? null,
                    $line->item_name_en_snapshot ?? null,
                ], fn (?string $name): bool => filled($name)))),
                'quantity' => $line->quantity,
                'amount' => $amount,
                'image' => $images[$line->item_type ?? ''][$line->item_id ?? 0] ?? null,
            ];
        });

        $pdf->SetTitle('FunCamp Store Order #'.$order->id);
        $pdf->WriteHTML(view('pdf.store-fulfillment-order', [
            'details' => $details,
            'items' => $items,
            'hasImages' => $images !== [],
            'logoPath' => public_path('images/logo.png'),
            'totalQuantity' => $lines->sum('quantity'),
            'total' => $totalLabel,
            'currency' => $order->currency,
            'payment' => $payment,
            'paymentLabel' => $paymentLabel,
        ])->render());

        return $pdf->Output('', Destination::STRING_RETURN);
    }

    private function catalogImages(Collection $lines, Mpdf $pdf): array
    {
        $images = [];
        foreach (['product' => 'store_products', 'service' => 'store_services'] as $type => $table) {
            $ids = $lines->where('item_type', $type)->pluck('item_id')->filter()->unique();
            if ($ids->isEmpty() || ! Schema::hasColumn($table, 'image_url')) {
                continue;
            }

            foreach (DB::table($table)->whereIn('id', $ids)->whereNotNull('image_url')->pluck('image_url', 'id') as $id => $url) {
                $image = $this->makeThumbnail($url);
                if ($image !== null) {
                    $key = "store-{$type}-{$id}";
                    $pdf->imageVars[$key] = $image['bytes'];
                    $images[$type][$id] = ['key' => $key, 'width' => $image['width']];
                }
            }
        }

        return $images;
    }

    private function makeThumbnail(string $url): ?array
    {
        $path = '/'.ltrim((string) parse_url($url, PHP_URL_PATH), '/');
        if (! str_starts_with($path, '/storage/')) {
            return null;
        }

        $disk = Storage::disk('public');
        $root = realpath($disk->path(''));
        $file = realpath($disk->path(rawurldecode(substr($path, strlen('/storage/')))));
        if ($root === false || $file === false || ! str_starts_with($file, $root.DIRECTORY_SEPARATOR) || ! is_file($file)) {
            return null;
        }

        $size = @getimagesize($file);
        if (! $size || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $size[0] * $size[1] > 20_000_000) {
            return null;
        }

        $bytes = @file_get_contents($file);
        $source = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        if ($source === false) {
            return null;
        }

        [$width, $height] = $size;
        $scale = min(360 / $width, 260 / $height);
        $thumbnail = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagefill($thumbnail, 0, 0, imagecolorallocate($thumbnail, 255, 255, 255));
        imagecopyresampled($thumbnail, $source, 0, 0, 0, 0, imagesx($thumbnail), imagesy($thumbnail), $width, $height);
        ob_start();
        $encoded = imagejpeg($thumbnail, null, 84);
        $bytes = ob_get_clean();

        return $encoded ? ['bytes' => $bytes, 'width' => imagesx($thumbnail) / 10] : null;
    }
}
