<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVisitRequest;
use App\Http\Requests\Admin\UpdateVisitRequest;
use App\Models\Guest;
use App\Models\Setting;
use App\Models\Visit;
use App\Services\SignatureService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class VisitController extends Controller
{
    public function __construct(
        private readonly SignatureService $signatureService,
    ) {
    }

    /**
     * Display a paginated and filterable list of visits.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();
        $dateFrom = $request->string('date_from')->trim()->toString();
        $dateTo = $request->string('date_to')->trim()->toString();
        $institution = $request->string('institution')->trim()->toString();
        $purpose = $request->string('purpose')->trim()->toString();
        $status = $request->string('status')->trim()->toString();

        $visits = Visit::query()
            ->with('guest')
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%' . $search . '%';
                $query->where(function (Builder $sub) use ($term) {
                    $sub->where('visit_number', 'like', $term)
                        ->orWhere('purpose', 'like', $term)
                        ->orWhere('person_to_meet', 'like', $term)
                        ->orWhereHas('guest', function (Builder $guestQuery) use ($term) {
                            $guestQuery->where('name', 'like', $term)
                                ->orWhere('institution', 'like', $term);
                        });
                });
            })
            ->when($dateFrom !== '', fn (Builder $q) => $q->whereDate('visit_date', '>=', $dateFrom))
            ->when($dateTo !== '', fn (Builder $q) => $q->whereDate('visit_date', '<=', $dateTo))
            ->when($institution !== '', function (Builder $q) use ($institution) {
                $q->whereHas('guest', fn (Builder $gq) => $gq->where('institution', $institution));
            })
            ->when($purpose !== '', fn (Builder $q) => $q->where('purpose', $purpose))
            ->when($status !== '', fn (Builder $q) => $q->where('status', $status))
            ->orderByDesc('visit_date')
            ->orderByDesc('check_in_time')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $institutions = Guest::query()
            ->whereNotNull('institution')
            ->distinct()
            ->orderBy('institution')
            ->pluck('institution');

        $purposes = Visit::query()
            ->whereNotNull('purpose')
            ->distinct()
            ->orderBy('purpose')
            ->pluck('purpose');

        $statuses = Visit::STATUSES;

        return view('admin.visits.index', compact(
            'visits',
            'institutions',
            'purposes',
            'statuses',
            'search',
            'dateFrom',
            'dateTo',
            'institution',
            'purpose',
            'status'
        ));
    }

    /**
     * Show the form for creating a new visit manually.
     */
    public function create(): View
    {
        $guests = Guest::query()->orderBy('name')->get();
        $statuses = Visit::STATUSES;
        $defaultDate = now()->format('Y-m-d');
        $defaultTime = now()->format('H:i');

        return view('admin.visits.create', compact('guests', 'statuses', 'defaultDate', 'defaultTime'));
    }

    /**
     * Store a newly created visit.
     */
    public function store(StoreVisitRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $signaturePath = null;

        if (! empty($validated['signature'])) {
            try {
                $signaturePath = $this->signatureService->storeBase64($validated['signature']);
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['signature' => $e->getMessage()]);
            }
        }

        Visit::query()->create([
            'visit_number' => Visit::generateVisitNumber((int) date('Y', strtotime($validated['visit_date']))),
            'guest_id' => $validated['guest_id'],
            'purpose' => $validated['purpose'],
            'person_to_meet' => $validated['person_to_meet'],
            'visit_date' => $validated['visit_date'],
            'check_in_time' => $validated['check_in_time'],
            'signature' => $signaturePath,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.kunjungan.index')
            ->with('success', 'Data kunjungan berhasil ditambahkan.');
    }

    /**
     * Display detailed information for a specific visit.
     */
    public function show(Visit $kunjungan): View
    {
        $visit = $kunjungan->load('guest');
        $statuses = Visit::STATUSES;

        return view('admin.visits.show', compact('visit', 'statuses'));
    }

    /**
     * Display printable visit detail sheet.
     */
    public function print(Visit $kunjungan): View
    {
        $visit = $kunjungan->load('guest');
        $setting = Setting::current();

        return view('admin.visits.print', compact('visit', 'setting'));
    }

    /**
     * Show the form for editing a visit.
     */
    public function edit(Visit $kunjungan): View
    {
        $visit = $kunjungan->load('guest');
        $guests = Guest::query()->orderBy('name')->get();
        $statuses = Visit::STATUSES;

        return view('admin.visits.edit', compact('visit', 'guests', 'statuses'));
    }

    /**
     * Update the specified visit.
     */
    public function update(UpdateVisitRequest $request, Visit $kunjungan): RedirectResponse
    {
        $validated = $request->validated();
        $signaturePath = $kunjungan->signature;

        if (! empty($validated['signature'])) {
            try {
                $newPath = $this->signatureService->storeBase64($validated['signature']);
                $this->signatureService->delete($kunjungan->signature);
                $signaturePath = $newPath;
            } catch (InvalidArgumentException $e) {
                return back()->withInput()->withErrors(['signature' => $e->getMessage()]);
            }
        }

        $kunjungan->update([
            'guest_id' => $validated['guest_id'],
            'purpose' => $validated['purpose'],
            'person_to_meet' => $validated['person_to_meet'],
            'visit_date' => $validated['visit_date'],
            'check_in_time' => $validated['check_in_time'],
            'signature' => $signaturePath,
            'status' => $validated['status'],
        ]);

        return redirect()
            ->route('admin.kunjungan.index')
            ->with('success', 'Data kunjungan berhasil diperbarui.');
    }

    /**
     * Quickly update the status of a visit.
     */
    public function updateStatus(Request $request, Visit $kunjungan): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Visit::STATUSES)],
        ], [
            'status.required' => 'Status kunjungan wajib dipilih.',
            'status.in' => 'Status kunjungan tidak valid.',
        ]);

        $kunjungan->update(['status' => $validated['status']]);

        return back()->with('success', 'Status kunjungan berhasil diperbarui.');
    }

    /**
     * Delete the specified visit and remove its signature file.
     */
    public function destroy(Visit $kunjungan): RedirectResponse
    {
        $this->signatureService->delete($kunjungan->signature);
        $kunjungan->delete();

        return redirect()
            ->route('admin.kunjungan.index')
            ->with('success', 'Data kunjungan berhasil dihapus.');
    }
}
