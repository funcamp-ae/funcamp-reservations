<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <style>
        body { color: #212827; font-size: 11pt; }
        h1 { font-size: 17pt; margin: 0 0 18pt; }
        h2 { font-size: 13pt; margin: 22pt 0 8pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7pt; border-bottom: 1px solid #dbe2df; }
        th { background: #edf3f0; text-align: left; }
        .label { width: 48%; }
        .number { text-align: right; }
        .total td { background: #edf3f0; font-weight: bold; }
        .payment { margin-top: 16pt; font-weight: bold; }
        .paid { color: #167345; }
    </style>
</head>
<body>
    <h1>FUNCAMP / STORE ORDER</h1>
    <table>
        @foreach ($details as [$arabic, $english, $value])
            <tr>
                <th class="label"><span dir="rtl">{{ $arabic }}</span> / {{ $english }}</th>
                <td>{{ filled($value) ? $value : '-' }}</td>
            </tr>
        @endforeach
    </table>

    <h2><span dir="rtl">تفاصيل الطلب</span> / Order Details</h2>
    <table>
        <thead>
            <tr>
                <th><span dir="rtl">الصنف</span> / Item</th>
                <th class="number"><span dir="rtl">الكمية</span> / Qty</th>
                <th class="number"><span dir="rtl">المبلغ</span> / {{ $currency }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['names'] ? implode(' / ', $item['names']) : $item['name'] }}</td>
                    <td class="number">{{ $item['quantity'] }}</td>
                    <td class="number">{{ $item['amount'] ?? '-' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                <td><span dir="rtl">الإجمالي</span> / Total</td>
                <td class="number">{{ $totalQuantity }}</td>
                <td class="number">{{ $total }}</td>
            </tr>
        </tbody>
    </table>

    <p class="payment {{ $payment === 'PAID' ? 'paid' : '' }}">
        {{ $payment }} / <span dir="rtl">{{ $paymentLabel }}</span>
    </p>
</body>
</html>
