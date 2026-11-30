<?php

namespace App\Http\Controllers;

use App\Models\Guests;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestController extends Controller
{
    /**
     * Display a searchable guest directory.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        $guests = Guests::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->withCount('reservations')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('guests.index', [
            'guests' => $guests,
            'search' => $search,
        ]);
    }

    /**
     * Show the form for registering a guest.
     */
    public function create(): View
    {
        return view('guests.create', ['guest' => new Guests]);
    }

    /**
     * Store a newly registered guest.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('guests', 'email')],
            'phone' => ['nullable', 'string', 'max:40'],
            'nationality' => ['nullable', 'string', 'size:2'],
            'id_document' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $guest = Guests::create($validated);

        $this->audit($request, 'guest.created', 'Guests', $guest->id, "Registered {$guest->first_name} {$guest->last_name}");

        return redirect()->route('guests.show', $guest)->with('status', 'Guest profile created.');
    }

    /**
     * Display a guest profile and recent stays.
     */
    public function show(Guests $guest): View
    {
        $guest->load([
            'reservations' => fn ($query) => $query->with('rooms.roomType')->latest('check_in')->limit(10),
        ]);

        return view('guests.show', ['guest' => $guest]);
    }

    /**
     * Show the form for editing a guest profile.
     */
    public function edit(Guests $guest): View
    {
        return view('guests.edit', ['guest' => $guest]);
    }

    /**
     * Update a guest profile.
     */
    public function update(Request $request, Guests $guest): RedirectResponse
    {
        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('guests', 'email')->ignore($guest->id)],
            'phone' => ['nullable', 'string', 'max:40'],
            'nationality' => ['nullable', 'string', 'size:2'],
            'id_document' => ['nullable', 'string', 'max:80'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $guest->update($validated);

        $this->audit($request, 'guest.updated', 'Guests', $guest->id, "Updated {$guest->first_name} {$guest->last_name}");

        return redirect()->route('guests.show', $guest)->with('status', 'Guest profile updated.');
    }

    /**
     * Remove a guest profile with no reservation history.
     */
    public function destroy(Request $request, Guests $guest): RedirectResponse
    {
        if ($guest->reservations()->exists()) {
            return back()->withErrors(['guest' => 'Guests with reservation history cannot be deleted.']);
        }

        $name = $guest->first_name.' '.$guest->last_name;
        $guest->delete();

        $this->audit($request, 'guest.deleted', 'Guests', $guest->id, "Deleted {$name}");

        return redirect()->route('guests.index')->with('status', 'Guest profile deleted.');
    }
}
