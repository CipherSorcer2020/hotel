<?php

namespace App\Http\Controllers;

use App\Models\HousekeepingTask;
use App\Models\MaintenanceRequest;
use App\Models\Reservations;
use App\Models\Rooms;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['open', 'assigned', 'in_progress', 'resolved', 'closed', 'cancelled'];

    /** @var list<string> */
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /**
     * Display the maintenance request board.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'active');
        $priority = (string) $request->query('priority', '');

        $requests = MaintenanceRequest::query()
            ->with(['room.roomType', 'room.floor', 'reportedBy', 'assignedTo'])
            ->when($status === 'active', fn ($query) => $query->whereIn('status', ['open', 'assigned', 'in_progress']))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($priority, self::PRIORITIES, true), fn ($query) => $query->where('priority', $priority))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('maintenance.index', [
            'requests' => $requests,
            'status' => $status,
            'priority' => $priority,
            'statuses' => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'technicians' => User::query()
                ->where('role', 'maintenance')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'counts' => [
                'active' => MaintenanceRequest::whereIn('status', ['open', 'assigned', 'in_progress'])->count(),
                'resolved' => MaintenanceRequest::whereIn('status', ['resolved', 'closed'])->count(),
                'all' => MaintenanceRequest::count(),
            ],
        ]);
    }

    /**
     * Show the manual maintenance request form.
     */
    public function create(): View
    {
        return view('maintenance.create', [
            'rooms' => Rooms::with(['roomType', 'floor'])->orderBy('room_number')->get(),
            'technicians' => User::query()
                ->where('role', 'maintenance')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'priorities' => self::PRIORITIES,
        ]);
    }

    /**
     * Report a maintenance issue.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')],
            'title' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'priority' => ['required', Rule::in(self::PRIORITIES)],
            'estimated_cost' => ['nullable', 'numeric', 'min:0'],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'maintenance'))],
        ]);

        $maintenanceRequest = MaintenanceRequest::create($validated + [
            'reported_by' => $request->user()?->id,
            'assigned_to' => null,
            'status' => isset($validated['assigned_to']) && $validated['assigned_to'] ? 'assigned' : 'open',
        ]);

        $room = Rooms::findOrFail($validated['room_id']);

        if ($room->status === 'available') {
            $room->update(['status' => 'maintenance']);
        }

        $this->audit(
            $request,
            'maintenance.created',
            'MaintenanceRequest',
            $maintenanceRequest->id,
            "Reported issue in room {$room->room_number}: {$maintenanceRequest->title}"
        );

        return redirect()->route('maintenance-requests.index')->with('status', 'Maintenance request reported.');
    }

    /**
     * Assign a request to a technician.
     */
    public function assign(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'maintenance'))],
        ]);

        $maintenanceRequest->update($validated + ['status' => 'assigned']);

        $this->audit(
            $request,
            'maintenance.assigned',
            'MaintenanceRequest',
            $maintenanceRequest->id,
            'Request assigned to '.$maintenanceRequest->assignedTo?->name
        );

        return back()->with('status', 'Request assigned.');
    }

    /**
     * Start work on a request.
     */
    public function start(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        if (! in_array($maintenanceRequest->status, ['open', 'assigned'], true)) {
            return back()->withErrors(['request' => 'This request cannot be started.']);
        }

        $assignee = $request->user()?->role === 'maintenance'
            ? $request->user()?->id
            : $maintenanceRequest->assigned_to;

        $maintenanceRequest->update([
            'status' => 'in_progress',
            'assigned_to' => $assignee,
        ]);

        $maintenanceRequest->room?->update(['status' => 'maintenance']);

        $this->audit($request, 'maintenance.started', 'MaintenanceRequest', $maintenanceRequest->id, 'Work started');

        return back()->with('status', 'Work started.');
    }

    /**
     * Resolve a request and release the room when appropriate.
     */
    public function resolve(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        if (in_array($maintenanceRequest->status, ['resolved', 'closed', 'cancelled'], true)) {
            return back()->withErrors(['request' => 'This request is already closed.']);
        }

        $validated = $request->validate([
            'actual_cost' => ['nullable', 'numeric', 'min:0'],
            'resolution_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $maintenanceRequest->update($validated + [
            'status' => 'resolved',
            'resolved_at' => now(),
        ]);

        $maintenanceRequest->room?->update(['status' => $this->roomStatusAfterRequest($maintenanceRequest)]);

        $this->audit($request, 'maintenance.resolved', 'MaintenanceRequest', $maintenanceRequest->id, 'Request resolved');

        return back()->with('status', 'Request resolved. Room status updated.');
    }

    /**
     * Cancel a request and recalculate the room status.
     */
    public function cancel(Request $request, MaintenanceRequest $maintenanceRequest): RedirectResponse
    {
        if (in_array($maintenanceRequest->status, ['resolved', 'closed', 'cancelled'], true)) {
            return back()->withErrors(['request' => 'This request is already closed.']);
        }

        $maintenanceRequest->update(['status' => 'cancelled']);
        $maintenanceRequest->room?->update(['status' => $this->roomStatusAfterRequest($maintenanceRequest)]);

        $this->audit($request, 'maintenance.cancelled', 'MaintenanceRequest', $maintenanceRequest->id, 'Request cancelled');

        return back()->with('status', 'Request cancelled.');
    }

    /**
     * Decide what status the room should have once this request is closed.
     */
    private function roomStatusAfterRequest(MaintenanceRequest $maintenanceRequest): string
    {
        $roomId = $maintenanceRequest->room_id;

        if ($roomId === null) {
            return 'available';
        }

        if (Reservations::whereHas('rooms', fn ($query) => $query->where('rooms.id', $roomId))
            ->where('status', 'checked_in')
            ->exists()) {
            return 'occupied';
        }

        if (HousekeepingTask::where('room_id', $roomId)
            ->whereIn('status', ['pending', 'assigned', 'in_progress'])
            ->exists()) {
            return 'cleaning';
        }

        if (MaintenanceRequest::where('room_id', $roomId)
            ->whereKeyNot($maintenanceRequest->id)
            ->whereIn('status', ['open', 'assigned', 'in_progress'])
            ->exists()) {
            return 'maintenance';
        }

        return 'available';
    }
}
