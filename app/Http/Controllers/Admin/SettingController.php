<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingRequest;
use App\Models\Setting;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(
        private readonly QrCodeService $qrCodeService,
    ) {
    }

    /**
     * Show the institution settings page along with the guestbook QR Code.
     */
    public function edit(): View
    {
        $setting = Setting::query()->first() ?? Setting::query()->create([
            'institution_name' => 'Instansi Pemerintah',
            'description' => 'Sistem Buku Tamu Digital.',
        ]);

        $guestbookUrl = route('guestbook.create');
        $qrSvg = $this->qrCodeService->generateSvg($guestbookUrl, 240);

        return view('admin.settings.edit', compact('setting', 'guestbookUrl', 'qrSvg'));
    }

    /**
     * Update institution profile settings and optional logo upload.
     */
    public function update(UpdateSettingRequest $request): RedirectResponse
    {
        $setting = Setting::query()->first() ?? new Setting();
        $validated = $request->validated();

        $logoPath = $setting->logo;

        if ($request->boolean('remove_logo') && $logoPath) {
            if (Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            if ($logoPath && Storage::disk('public')->exists($logoPath)) {
                Storage::disk('public')->delete($logoPath);
            }

            $logoPath = $request->file('logo')->store('logos', 'public');
        }

        $setting->fill([
            'institution_name' => $validated['institution_name'],
            'logo' => $logoPath,
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'] ?? null,
            'email' => $validated['email'] ?? null,
            'website' => $validated['website'] ?? null,
            'description' => $validated['description'] ?? null,
        ]);
        $setting->save();

        return redirect()
            ->route('admin.pengaturan.edit')
            ->with('success', 'Pengaturan instansi berhasil diperbarui.');
    }
}
