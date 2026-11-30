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

class HousekeepingController extends Controller
{
    /** @var list<string> */
    private const STATUSES = ['pending', 'assigned', 'in_progress', 'completed', 'cancelled'];

    /** @var list<string> */
    private const TASK_TYPES = ['checkout_cleaning', 'regular_cleaning', 'deep_cleaning', 'inspection', 'restocking'];

    /** @var list<string> */
    private const PRIORITIES = ['low', 'normal', 'high', 'urgent'];

    /**
     * Display the housekeeping task board.
     */
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'active');
        $priority = (string) $request->query('priority', '');

        $tasks = HousekeepingTask::query()
            ->with(['room.roomType', 'room.floor', 'assignedTo'])
            ->when($status === 'active', fn ($query) => $query->whereIn('status', ['pending', 'assigned', 'in_progress']))
            ->when(in_array($status, self::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->when(in_array($priority, self::PRIORITIES, true), fn ($query) => $query->where('priority', $priority))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('housekeeping.index', [
            'tasks' => $tasks,
            'status' => $status,
            'priority' => $priority,
            'statuses' => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'housekeepers' => User::query()
                ->where('role', 'housekeeper')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'counts' => [
                'active' => HousekeepingTask::whereIn('status', ['pending', 'assigned', 'in_progress'])->count(),
                'completed' => HousekeepingTask::where('status', 'completed')->count(),
                'all' => HousekeepingTask::count(),
            ],
        ]);
    }

    /**
     * Show the manual task form.
     */
    public function create(): View
    {
        return view('housekeeping.create', [
            'rooms' => Rooms::with(['roomType', 'floor'])->orderBy('room_number')->get(),
            'housekeepers' => User::query()
                ->where('role', 'housekeeper')
                ->where('is_active', true)
                ->orderBy('name')
                ->get(),
            'taskTypes' => self::TASK_TYPES,
            'priorities' => self::PRIORITIES,
        ]);
    }

    /**
     * Create a housekeeping task manually.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'room_id' => ['required', Rule::exists('rooms', 'id')],
            'task_type' => ['required', Rule::in(self::TASK_TYPES)],
            'priority' => ['required', Rule::in(self::PRIORITIES)],
            'assigned_to' => ['nullable', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'housekeeper'))],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $task = HousekeepingTask::create($validated + [
            'assigned_to' => null,
            'status' => isset($validated['assigned_to']) && $validated['assigned_to'] ? 'assigned' : 'pending',
        ]);

        if (in_array($validated['task_type'], ['checkout_cleaning', 'regular_cleaning', 'deep_cleaning'], true)) {
            $room = Rooms::findOrFail($validated['room_id']);

            if ($room->status === 'available') {
                $room->update(['status' => 'cleaning']);
            }
        }

        $this->audit(
            $request,
            'housekeeping.created',
            'HousekeepingTask',
            $task->id,
            "Created {$validated['task_type']} task for room {$task->room->room_number}"
        );

        return redirect()->route('housekeeping-tasks.index')->with('status', 'Housekeeping task created.');
    }

    /**
     * Assign a task to a housekeeper.
     */
    public function assign(Request $request, HousekeepingTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'assigned_to' => ['required', Rule::exists('users', 'id')->where(fn ($query) => $query->where('role', 'housekeeper'))],
        ]);

        $task->update($validated + ['status' => 'assigned']);

        $this->audit($request, 'housekeeping.assigned', 'HousekeepingTask', $task->id, 'Task assigned to '.$task->assignedTo?->name);

        return back()->with('status', 'Task assigned.');
    }

    /**
     * Start a task and mark its room as cleaning.
     */
    public function start(Request $request, HousekeepingTask $task): RedirectResponse
    {
        if (! in_array($task->status, ['pending', 'assigned'], true)) {
            return back()->withErrors(['task' => 'This task cannot be started.']);
        }

        $assignee = $request->user()?->role === 'housekeeper'
            ? $request->user()?->id
            : $task->assigned_to;

        $task->update([
            'status' => 'in_progress',
            'assigned_to' => $assignee,
            'started_at' => now(),
        ]);

        $task->room->update(['status' => 'cleaning']);

        $this->audit($request, 'housekeeping.started', 'HousekeepingTask', $task->id, 'Task started');

        return back()->with('status', 'Task started.');
    }

    /**
     * Complete a task and release the room when it is ready.
     */
    public function complete(Request $request, HousekeepingTask $task): RedirectResponse
    {
        if ($task->status === 'completed' || $task->status === 'cancelled') {
            return back()->withErrors(['task' => 'This task is already closed.']);
        }

        $task->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        $task->room->update(['status' => $this->roomStatusAfterTask($task)]);

        $this->audit($request, 'housekeeping.completed', 'HousekeepingTask', $task->id, 'Task completed');

        return back()->with('status', 'Task completed. Room status updated.');
    }

    /**
     * Cancel a task and recalculate the room status.
     */
    public function cancel(Request $request, HousekeepingTask $task): RedirectResponse
    {
        if ($task->status === 'completed' || $task->status === 'cancelled') {
            return back()->withErrors(['task' => 'This task is already closed.']);
        }

        $task->update(['status' => 'cancelled']);
        $task->room->update(['status' => $this->roomStatusAfterTask($task)]);

        $this->audit($request, 'housekeeping.cancelled', 'HousekeepingTask', $task->id, 'Task cancelled');

        return back()->with('status', 'Task cancelled.');
    }

    /**
     * Decide what status the room should have once this task is closed.
     */
    private function roomStatusAfterTask(HousekeepingTask $task): string
    {
        $roomId = $task->room_id;

        if (Reservations::whereHas('rooms', fn ($query) => $query->where('rooms.id', $roomId))
            ->where('status', 'checked_in')
            ->exists()) {
            return 'occupied';
        }

        if (MaintenanceRequest::where('room_id', $roomId)
            ->whereIn('status', ['open', 'assigned', 'in_progress'])
            ->exists()) {
            return 'maintenance';
        }

        if (HousekeepingTask::where('room_id', $roomId)
            ->whereKeyNot($task->id)
            ->whereIn('status', ['pending', 'assigned', 'in_progress'])
            ->exists()) {
            return 'cleaning';
        }

        return 'available';
    }
}
