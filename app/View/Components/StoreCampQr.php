<?php

namespace App\View\Components;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\View\Component;
use Illuminate\View\View;

final class StoreCampQr extends Component
{
    public function __construct(
        public readonly int $campId,
        public readonly string $campName,
        public readonly bool $printable = false,
    ) {}

    public function render(): View
    {
        $storeUrl = rtrim((string) config('services.funcamp_store.web_origin'), '/')
            .'/service/'.$this->campId;
        $code = QrCode::create($storeUrl)->setSize(128)->setMargin(16);

        return view('components.store-camp-qr', [
            'storeUrl' => $storeUrl,
            'qrImage' => (new SvgWriter())->write($code)->getDataUri(),
        ]);
    }
}
