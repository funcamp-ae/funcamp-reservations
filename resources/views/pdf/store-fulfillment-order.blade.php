<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <style>
        body { color: #212827; font-size: 11pt; text-align: right; }
        h1 { font-size: 17pt; margin: 0 0 18pt; }
        h2 { font-size: 13pt; margin: 22pt 0 8pt; }
        .logo { text-align: center; margin-bottom: 10pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7pt; border-bottom: 1px solid #dbe2df; }
        th { background: #edf3f0; text-align: right; }
        .label { width: 48%; }
        .number { text-align: left; }
        .photo { width: 40mm; text-align: center; vertical-align: middle; }
        .total td { background: #edf3f0; font-weight: bold; }
        .payment { margin-top: 16pt; font-weight: bold; }
        .paid { color: #167345; }
    </style>
</head>
<body dir="rtl">
    @php($direction = static fn ($text) => preg_match('/\p{Arabic}/u', (string) $text) ? 'rtl' : 'ltr')
    @if (is_file($logoPath))
        <div class="logo"><img src="{{ $logoPath }}" style="width: 23mm" alt="FunCamp"></div>
    @endif
    <h1><span dir="ltr">FUNCAMP / STORE ORDER</span></h1>
    <table dir="rtl">
        @foreach ($details as [$arabic, $english, $value])
            <tr>
                <th class="label">{{ $arabic }} / <span dir="ltr">{{ $english }}</span></th>
                <td><span dir="{{ $direction($value) }}">{{ filled($value) ? $value : '-' }}</span></td>
            </tr>
        @endforeach
    </table>

    <h2>تفاصيل الطلب / <span dir="ltr">Order Details</span></h2>
    <table dir="rtl">
        <thead>
            <tr>
                @if ($hasImages)<th class="photo">الصورة / <span dir="ltr">Photo</span></th>@endif
                <th>الصنف / <span dir="ltr">Item</span></th>
                <th class="number">الكمية / <span dir="ltr">Qty</span></th>
                <th class="number">المبلغ / <span dir="ltr">{{ $currency }}</span></th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    @if ($hasImages)
                        <td class="photo">
                            @if ($item['image'])
                                <img src="var:{{ $item['image']['key'] }}" style="width: {{ $item['image']['width'] }}mm" alt="">
                            @endif
                        </td>
                    @endif
                    <td>
                        @foreach ($item['names'] ?: [$item['name']] as $name)
                            @unless ($loop->first) / @endunless<span dir="{{ $direction($name) }}">{{ $name }}</span>
                        @endforeach
                    </td>
                    <td class="number" dir="ltr">{{ $item['quantity'] }}</td>
                    <td class="number" dir="ltr">{{ $item['amount'] ?? '-' }}</td>
                </tr>
            @endforeach
            <tr class="total">
                @if ($hasImages)<td></td>@endif
                <td>الإجمالي / <span dir="ltr">Total</span></td>
                <td class="number" dir="ltr">{{ $totalQuantity }}</td>
                <td class="number" dir="ltr">{{ $total }}</td>
            </tr>
        </tbody>
    </table>

    <p class="payment {{ $payment === 'PAID' ? 'paid' : '' }}">
        {{ $paymentLabel }} / <span dir="ltr">{{ $payment }}</span>
    </p>
</body>
</html>
