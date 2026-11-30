<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Send each staff member to the workspace for their role.
     */
    public function index(Request $request): RedirectResponse
    {
        $role = $request->user()?->role;

        if ($role === 'guest') {
            return redirect()->route('guest.portal');
        }

        return redirect()->route(match ($role) {
            'housekeeper' => 'rooms.housekeeping',
            'maintenance' => 'rooms.maintenance',
            default => 'rooms.index',
        });
    }
}
