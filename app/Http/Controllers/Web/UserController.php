<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** User profile and admin user management. */
class UserController extends Controller
{
    /**
     * Display the authenticated user's profile.
     */
    public function profile(): View
    {
        return view('profile.edit', [
            'user' => request()->user(),
        ]);
    }

    /**
     * Update the authenticated user's profile.
     */
    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => [
                'required_with:password',
                'current_password',
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $user->name = $data['name'];
        $user->email = $data['email'];

        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    /**
     * Display the admin user list.
     */
    public function index(): View
    {
        return view('users.index', [
            'users' => User::orderBy('name')->paginate(15),
            'roles' => UserRole::cases(),
        ]);
    }

    /**
     * Update a user's role and active status (admin only).
     */
    public function update(
        Request $request,
        User $user,
        AuditLogger $audit
    ): RedirectResponse {
        $data = $request->validate([
            'role' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['required', 'boolean'],
        ]);

        if (
            $user->id === $request->user()->id &&
            (
                $data['role'] !== UserRole::ADMIN->value ||
                !$data['is_active']
            )
        ) {
            return back()->withErrors([
                'user' => 'Kamu tidak bisa menurunkan peran atau menonaktifkan akunmu sendiri.',
            ]);
        }

        $old = [
            'role' => $user->role->value,
            'is_active' => $user->is_active,
        ];

        // Role and active status are intentionally assigned explicitly.
        $user->role = UserRole::from($data['role']);
        $user->is_active = (bool) $data['is_active'];
        $user->save();

        $audit->log(
            $request->user(),
            'user.updated',
            $user,
            $old,
            [
                'role' => $user->role->value,
                'is_active' => $user->is_active,
            ]
        );

        return back()->with('status', 'Pengguna berhasil diperbarui.');
    }
}