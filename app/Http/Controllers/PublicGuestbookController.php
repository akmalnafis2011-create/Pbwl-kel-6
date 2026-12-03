<?php

namespace App\Http\Controllers;

use App\Http\Requests\Public\StorePublicVisitRequest;
use App\Models\Guest;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\QrCodeService;
use App\Services\SignatureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;

class PublicGuestbookController extends Controller
{
    public function __construct(
        private readonly SignatureService $signatureService,
        private readonly QrCodeService $qrCodeService,
    ) {
    }

    /**
     * Display the public landing page.
     */
    public function home(): View
    {
        $setting = Setting::current();
        $guestbookUrl = route('guestbook.create');
        $qrSvg = $this->qrCodeService->generateSvg($guestbookUrl, 240);

        return view('guest.home', compact('setting', 'guestbookUrl', 'qrSvg'));
    }

    /**
     * Display the public guestbook check-in form.
     */
    public function create(): View
    {
        $setting = Setting::current();
        $defaultDate = now()->format('Y-m-d');
        $defaultTime = now()->format('H:i');

        return view('guest.create', compact('setting', 'defaultDate', 'defaultTime'));
    }

    /**
     * Store a newly submitted public guestbook visit.
     */
    public function store(StorePublicVisitRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        try {
            $signaturePath = $this->signatureService->storeBase64($validated['signature']);
        } catch (InvalidArgumentException $e) {
            return back()
                ->withInput()
                ->withErrors(['signature' => $e->getMessage()]);
        }

        try {
            $visit = DB::transaction(function () use ($validated, $signaturePath): Visit {
                $guest = null;

                if (! empty($validated['nik'])) {
                    $guest = Guest::query()->where('nik', $validated['nik'])->first();
                }

                if ($guest) {
                    $guest->update([
                        'name' => $validated['name'],
                        'institution' => $validated['institution'],
                        'phone' => $validated['phone'],
                        'address' => $validated['address'] ?? $guest->address,
                    ]);
                } else {
                    $guest = Guest::query()->create([
                        'name' => $validated['name'],
                        'nik' => $validated['nik'] ?: null,
                        'institution' => $validated['institution'],
                        'phone' => $validated['phone'],
                        'address' => $validated['address'] ?? null,
                    ]);
                }

                return Visit::query()->create([
                    'visit_number' => Visit::generateVisitNumber(),
                    'guest_id' => $guest->id,
                    'purpose' => $validated['purpose'],
                    'person_to_meet' => $validated['person_to_meet'],
                    'visit_date' => $validated['visit_date'],
                    'check_in_time' => $validated['check_in_time'],
                    'signature' => $signaturePath,
                    'status' => Visit::STATUS_WAITING,
                ]);
            });
        } catch (\Throwable $e) {
            $this->signatureService->delete($signaturePath);
            throw $e;
        }

        $request->session()->put('last_recorded_visit_id', $visit->id);

        return redirect()
            ->route('guestbook.success')
            ->with('success', 'Data kunjungan berhasil disimpan.');
    }

    /**
     * Display the confirmation page after successful guestbook submission.
     */
    public function success(): View|RedirectResponse
    {
        $visitId = session('last_recorded_visit_id');
        $visit = $visitId ? Visit::with('guest')->find($visitId) : null;

        if (! $visit) {
            return redirect()->route('guestbook.create');
        }

        $setting = Setting::current();

        return view('guest.success', compact('visit', 'setting'));
    }
}
