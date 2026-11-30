<?php

namespace App\Http\Controllers;

use App\Models\GuestRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GuestRequestController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['open', 'in_progress', 'resolved', 'cancelled'];

    /** @var list<string> */
    private const CATEGORIES = ['housekeeping', 'maintenance', 'front_desk'];

    /**
     * Display requests submitted through the guest portal.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'active');
        $category = (string) $request->query('category', '');

        $requests = GuestRequest::query()
            ->with(['guest', 'reservation', 'room', 'assignedTo'])
            ->when($status === 'active', fn ($query) => $query->whereIn('status', ['open', 'in_progress']))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($category, self::CATEGORIES, true), fn ($query) => $query->where('category', $category))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('guest-requests.index', [
            'requests' => $requests,
            'status' => $status,
            'category' => $category,
            'statuses' => self::STATUSES,
            'categories' => self::CATEGORIES,
            'counts' => [
                'active' => GuestRequest::whereIn('status', ['open', 'in_progress'])->count(),
                'resolved' => GuestRequest::where('status', 'resolved')->count(),
                'all' => GuestRequest::count(),
            ],
        ]);
    }

    /**
     * Update the status and staff notes on a guest request.
     */
    public function update(Request $request, GuestRequest $guestRequest): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
            'staff_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $previousStatus = $guestRequest->status;

        $guestRequest->update($validated + [
            'resolved_at' => $validated['status'] === 'resolved' ? now() : null,
        ]);

        $this->audit(
            $request,
            'guest_request.updated',
            'GuestRequest',
            $guestRequest->id,
            "Guest request status changed from {$previousStatus} to {$guestRequest->status}",
            ['status' => $previousStatus],
            ['status' => $guestRequest->status]
        );

        return back()->with('status', 'Guest request updated.');
    }
}
