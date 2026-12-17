<?php

namespace App\Services;

use App\Models\Order;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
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

        $items = $lines->map(function (object $line) use ($lines, $total, $totalLabel): array {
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
            ];
        });

        $pdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'dejavusans',
            'tempDir' => storage_path('app'),
        ]);
        $pdf->SetTitle('FunCamp Store Order #'.$order->id);
        $pdf->WriteHTML(view('pdf.store-fulfillment-order', [
            'details' => $details,
            'items' => $items,
            'totalQuantity' => $lines->sum('quantity'),
            'total' => $totalLabel,
            'currency' => $order->currency,
            'payment' => $payment,
            'paymentLabel' => $paymentLabel,
        ])->render());

        return $pdf->Output('', Destination::STRING_RETURN);
    }
}
