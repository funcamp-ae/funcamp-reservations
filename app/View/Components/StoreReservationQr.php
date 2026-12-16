<?php

namespace App\View\Components;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\View\Component;
use Illuminate\View\View;

final class StoreReservationQr extends Component
{
    public function __construct(public readonly int $reservationId) {}

    public function render(): View
    {
        $storeUrl = rtrim((string) config('services.funcamp_store.web_origin'), '/')
            .'/reservation/'.$this->reservationId;
        $code = QrCode::create($storeUrl)->setSize(128)->setMargin(16);

        return view('components.store-reservation-qr', [
            'storeUrl' => $storeUrl,
            'qrImage' => (new SvgWriter())->write($code)->getDataUri(),
        ]);
    }
}
