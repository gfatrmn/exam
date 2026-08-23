<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query();

        if ($search = trim($request->input('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('name', 'asc')->paginate(10)->withQueryString();
        $totalAdmins = User::count();

        return view('admin.users.index', compact('users', 'totalAdmins', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
        ]);

        $user = User::create([
            'name' => strip_tags($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
        ]);

        AuditLog::log(
            'user.create',
            "Menambahkan administrator baru: {$user->name} ({$user->email})",
            ['admin_id' => $user->id, 'email' => $user->email]
        );

        return redirect()->back()->with('success', "Akun administrator '{$user->name}' berhasil ditambahkan.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', Password::min(8)],
        ]);

        $oldName = $user->name;
        $oldEmail = $user->email;

        $user->name = strip_tags($validated['name']);
        $user->email = strtolower(trim($validated['email']));

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        AuditLog::log(
            'user.update',
            "Perubahan data administrator: {$user->name} ({$user->email})",
            [
                'admin_id' => $user->id,
                'old_name' => $oldName,
                'old_email' => $oldEmail,
                'password_changed' => ! empty($validated['password']),
            ]
        );

        return redirect()->back()->with('success', "Data administrator '{$user->name}' berhasil diperbarui.");
    }

    public function destroy(User $user): RedirectResponse
    {
        if (Auth::guard('web')->id() === $user->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun administrator Anda sendiri yang sedang aktif.');
        }

        if (User::count() <= 1) {
            return redirect()->back()->with('error', 'Tidak dapat menghapus administrator terakhir dalam sistem.');
        }

        $name = $user->name;
        $email = $user->email;
        $deletedId = $user->id;

        $user->delete();

        AuditLog::log(
            'user.delete',
            "Menghapus administrator: {$name} ({$email})",
            ['deleted_admin_id' => $deletedId, 'email' => $email]
        );

        return redirect()->back()->with('success', "Akun administrator '{$name}' berhasil dihapus.");
    }
}
