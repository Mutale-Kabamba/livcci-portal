<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RoleSwitchController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($user?->can_switch_roles, 403);

        $data = $request->validate([
            'role' => ['required', Rule::in(array_keys(User::SWITCHABLE_ROLES))],
        ]);

        $user->switchRole($data['role']);

        return redirect($data['role'] === 'member' ? '/dashboard' : '/admin')
            ->with('status', 'Now viewing as ' . User::SWITCHABLE_ROLES[$data['role']] . '.');
    }
}
