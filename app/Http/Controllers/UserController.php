<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /** Role yang dikenal aplikasi. */
    private const ROLES = ['admin', 'resepsionis', 'tamu'];

    /** Role yang boleh dipilih pada halaman Edit Role (maksimal level resepsionis). */
    private const EDITABLE_ROLES = ['tamu', 'resepsionis'];

    /** Role yang boleh dipilih saat Admin membuat akun staf baru. */
    private const STAFF_ROLES = ['admin', 'resepsionis'];

    public function index(Request $request)
    {
        $filterRole = in_array($request->query('role'), [...self::ROLES, 'none'], true)
            ? $request->query('role')
            : null;

        $search = $request->query('cari', $request->query('search'));

        $users = User::query()
            ->with('roles:id,name')
            ->when($search, function ($q) use ($search) {
                $term = '%' . $search . '%';
                $q->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($filterRole === 'none', fn ($q) => $q->doesntHave('roles'))
            ->when($filterRole && $filterRole !== 'none', fn ($q) => $q->role($filterRole))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        // Hitung jumlah akun per role untuk tab & kartu ringkasan
        $roleCounts = Role::withCount('users')->pluck('users_count', 'name');
        $counts = [
            'all' => User::count(),
            'admin' => (int) $roleCounts->get('admin', 0),
            'resepsionis' => (int) $roleCounts->get('resepsionis', 0),
            'tamu' => (int) $roleCounts->get('tamu', 0),
            'none' => User::doesntHave('roles')->count(),
        ];

        return view('users.index', compact('users', 'counts', 'filterRole'));
    }

    /**
     * Buat akun staf baru (admin / resepsionis) oleh Admin.
     */
    public function store(Request $request)
    {
        abort_unless($request->user()->hasRole('admin'), 403, 'Hanya Admin yang dapat menambahkan akun staf.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in(self::STAFF_ROLES)],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [], [
            'name' => 'nama lengkap',
            'email' => 'email',
            'phone' => 'nomor telepon',
            'role' => 'role',
            'password' => 'kata sandi',
        ]);

        $user = DB::transaction(function () use ($validated) {
            $attributes = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
            ];

            if (Schema::hasColumn('users', 'role')) {
                $attributes['role'] = $validated['role'];
            }

            $user = User::create($attributes);
            $user->assignRole($validated['role']);

            return $user;
        });

        return redirect()->route('users.index')
            ->with('success', 'Akun ' . $validated['role'] . ' "' . $user->name . '" berhasil dibuat.');
    }

    /**
     * Ubah role pengguna (maksimal level resepsionis).
     * Pengaman: Akun berstatus admin tidak dapat diubah role-nya (proteksi sesama admin).
     */
    public function updateRole(Request $request, User $user)
    {
        // Tolak upaya mengubah akun milik sendiri maupun sesama akun admin
        if ($user->is($request->user()) || $user->hasRole('admin') || ($user->role ?? null) === 'admin') {
            abort(403, 'Akun dengan role Admin tidak dapat diubah.');
        }

        $validated = $request->validate([
            'role' => ['required', Rule::in(self::EDITABLE_ROLES)],
        ], [
            'role.in' => 'Perubahan role dibatasi maksimal sampai level Resepsionis.',
        ]);

        DB::transaction(function () use ($user, $validated) {
            $user->syncRoles([$validated['role']]);

            if (Schema::hasColumn('users', 'role')) {
                $user->update(['role' => $validated['role']]);
            }
        });

        return back()->with('success', 'Role "' . $user->name . '" berhasil diubah menjadi ' . $validated['role'] . '.');
    }
}