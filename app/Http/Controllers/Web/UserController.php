<?php

namespace App\Http\Controllers\Web;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin only: manage users (role + active flag). */
class UserController extends Controller
{
    public function index(): View
    {
        return view('users.index', ['users' => User::orderBy('name')->paginate(15), 'roles' => UserRole::cases()]);
    }

    public function update(Request $request, User $user, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in(UserRole::values())],
            'is_active' => ['required', 'boolean'],
        ]);

        if ($user->id === $request->user()->id && ($data['role'] !== UserRole::ADMIN->value || ! $data['is_active'])) {
            return back()->withErrors(['user' => 'Kamu tidak bisa menurunkan peran atau menonaktifkan akunmu sendiri.']);
        }

        $old = ['role' => $user->role->value, 'is_active' => $user->is_active];

        // role / is_active are not mass-assignable on purpose: set explicitly here.
        $user->role = UserRole::from($data['role']);
        $user->is_active = (bool) $data['is_active'];
        $user->save();

        $audit->log($request->user(), 'user.updated', $user, $old, ['role' => $user->role->value, 'is_active' => $user->is_active]);

        return back()->with('status', 'Pengguna berhasil diperbarui.');
    }
}
