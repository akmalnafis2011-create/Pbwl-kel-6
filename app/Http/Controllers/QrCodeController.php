<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\QrCodeService;
use Illuminate\Http\Response;
use Illuminate\View\View;

class QrCodeController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
    ) {
    }

    /**
     * Download the QR Code SVG pointing to the public guestbook form.
     */
    public function download(): Response
    {
        $svg = $this->qrCodeService->generateSvg(route('guestbook.create'), 400);

        return response($svg, 200, [
            'Content-Type' => 'image/svg+xml',
            'Content-Disposition' => 'attachment; filename="qr-buku-tamu.svg"',
        ]);
    }

    /**
     * Show a printable reception desk QR Code poster.
     */
    public function print(): View
    {
        $setting = Setting::current();
        $guestbookUrl = route('guestbook.create');
        $qrSvg = $this->qrCodeService->generateSvg($guestbookUrl, 340);

        return view('admin.settings.qr-print', compact('setting', 'guestbookUrl', 'qrSvg'));
    }
}
