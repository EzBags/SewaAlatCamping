<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** Manajemen akun admin, staff, dan user (khusus admin). */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = $request->query('peran');
        $search = trim((string) $request->query('q'));

        return view('admin.users.index', [
            'users' => User::query()
                ->when(array_key_exists($role, User::ROLE_LABELS), fn ($q) => $q->where('role', $role))
                ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%")))
                ->orderByRaw("case role when 'admin' then 0 when 'staff' then 1 else 2 end")
                ->orderBy('name')
                ->paginate(20)->withQueryString(),
            'role' => $role,
            'search' => $search,
            'counts' => User::selectRaw('role, count(*) as total')->groupBy('role')->pluck('total', 'role'),
        ]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => User::ROLE_STAFF, 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = User::create($data);
        ActivityLogger::log('user.created', "Membuat akun {$user->email} sebagai {$user->roleLabel()}", $user);

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->email} dibuat.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && ($data['role'] !== User::ROLE_ADMIN || ! $data['is_active'])) {
            return back()->withInput()->withErrors(['role' => 'Anda tidak bisa menurunkan peran atau menonaktifkan akun sendiri.']);
        }

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $oldRole = $user->roleLabel();
        $user->update($data);
        ActivityLogger::log('user.updated', "Mengubah akun {$user->email} ({$oldRole} menjadi {$user->roleLabel()}, ".($user->is_active ? 'aktif' : 'nonaktif').')', $user);

        return redirect()->route('admin.users.index')->with('status', "Akun {$user->email} disimpan.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['user' => 'Anda tidak bisa menghapus akun sendiri.']);
        }

        $email = $user->email;
        $user->delete(); // booking tetap ada (user_id di-null-kan), riwayat tetap utuh
        ActivityLogger::log('user.deleted', "Menghapus akun {$email}");

        return back()->with('status', "Akun {$email} dihapus.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'role' => ['required', Rule::in(array_keys(User::ROLE_LABELS))],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)->letters()->numbers()],
        ], ['phone.regex' => 'Gunakan nomor HP Indonesia, mis. 081234567890.'], ['name' => 'nama', 'role' => 'peran', 'phone' => 'nomor HP']);

        $data['email'] = Str::lower($data['email']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
