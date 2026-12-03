<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreGuestRequest;
use App\Http\Requests\Admin\UpdateGuestRequest;
use App\Models\Guest;
use App\Services\SignatureService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GuestController extends Controller
{
    public function __construct(
        private readonly SignatureService $signatureService,
    ) {
    }

    /**
     * Display a paginated list of guests with search.
     */
    public function index(Request $request): View
    {
        $search = $request->string('search')->trim()->toString();

        $guests = Guest::query()
            ->withCount('visits')
            ->when($search !== '', function (Builder $query) use ($search) {
                $term = '%' . $search . '%';
                $query->where(function (Builder $sub) use ($term) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('nik', 'like', $term)
                        ->orWhere('institution', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhere('address', 'like', $term);
                });
            })
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('admin.guests.index', compact('guests', 'search'));
    }

    /**
     * Show the form for creating a new guest.
     */
    public function create(): View
    {
        return view('admin.guests.create');
    }

    /**
     * Store a newly created guest.
     */
    public function store(StoreGuestRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['nik'] = $data['nik'] ?: null;

        Guest::query()->create($data);

        return redirect()
            ->route('admin.tamu.index')
            ->with('success', 'Data tamu berhasil ditambahkan.');
    }

    /**
     * Display the specified guest and their visit history.
     */
    public function show(Guest $tamu): View
    {
        $guest = $tamu->load([
            'visits' => fn ($query) => $query->orderByDesc('visit_date')->orderByDesc('check_in_time'),
        ]);

        return view('admin.guests.show', compact('guest'));
    }

    /**
     * Show the form for editing the specified guest.
     */
    public function edit(Guest $tamu): View
    {
        $guest = $tamu;

        return view('admin.guests.edit', compact('guest'));
    }

    /**
     * Update the specified guest.
     */
    public function update(UpdateGuestRequest $request, Guest $tamu): RedirectResponse
    {
        $data = $request->validated();
        $data['nik'] = $data['nik'] ?: null;

        $tamu->update($data);

        return redirect()
            ->route('admin.tamu.index')
            ->with('success', 'Data tamu berhasil diperbarui.');
    }

    /**
     * Remove the specified guest and clean up related signature files.
     */
    public function destroy(Guest $tamu): RedirectResponse
    {
        $tamu->load('visits');
        foreach ($tamu->visits as $visit) {
            $this->signatureService->delete($visit->signature);
        }

        $tamu->delete();

        return redirect()
            ->route('admin.tamu.index')
            ->with('success', 'Data tamu berhasil dihapus.');
    }
}
