<?php

namespace App\Http\Controllers\Accadmin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Role;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $ownerRole = Role::query()->where('name', 'Owner')->firstOrFail();

        return view('accadmin.dashboard', [
            'ownerInvitations' => Invitation::query()
                ->where('role_id', $ownerRole->role_id)
                ->whereNull('used_at')
                ->whereDoesntHave('invitee', fn ($query) => $query->where('role_id', $ownerRole->role_id))
                ->orderBy('expires_at')
                ->get(),
            'owners' => User::query()
                ->where('role_id', $ownerRole->role_id)
                ->where('is_active', true)
                ->withCount('transientHouses')
                ->orderByDesc('registered_at')
                ->orderByDesc('user_id')
                ->get(),
            'deactivatedOwners' => User::query()
                ->where('role_id', $ownerRole->role_id)
                ->where('is_active', false)
                ->withCount('transientHouses')
                ->orderByDesc('deactivated_at')
                ->orderByDesc('user_id')
                ->get(),
        ]);
    }
}
