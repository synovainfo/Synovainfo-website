<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Http\Requests\Admin\UserRequest;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = User::query()->latest('created_at');

        $this->applySearch($query, $request, ['name', 'email']);

        $users = $query->paginate(15)->withQueryString();
        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = UserRole::labels();
        return view('admin.users.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRequest $request)
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role'] = $data['role'] ?? UserRole::EDITOR->value;

        $user = User::create($data);
        $this->syncSpatieRole($user, $data['role']);
        AuditLogger::record('CREATE', 'User', (string) $user->id, ['role' => $data['role']]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        $roles = UserRole::labels();
        $currentRole = UserRole::fromLoose($user->role)?->value ?? $user->effectiveRole()->value;
        $userRole = [$currentRole];

        return view('admin.users.edit', compact('user', 'roles', 'userRole'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRequest $request, User $user)
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            $data = \Illuminate\Support\Arr::except($data, ['password']);
        }

        if (empty($data['role'])) {
            $data = \Illuminate\Support\Arr::except($data, ['role']);
        }

        // Nobody may lock themselves out or change their own role.
        if ($user->id === auth()->id()) {
            $data = \Illuminate\Support\Arr::except($data, ['role', 'is_active']);
        }

        $previousRole = $user->effectiveRole()->value;
        $user->update($data);

        if (! empty($data['role'])) {
            $this->syncSpatieRole($user, $data['role']);
        }

        AuditLogger::record('UPDATE', 'User', (string) $user->id, [
            'previous_role' => $previousRole,
            'role' => $user->effectiveRole()->value,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'You cannot delete yourself.');
        }

        $targetId = (string) $user->id;
        $user->delete();
        AuditLogger::record('DELETE', 'User', $targetId);

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    private function syncSpatieRole(User $user, string $roleValue): void
    {
        $role = UserRole::fromLoose($roleValue);
        if (! $role) {
            return;
        }

        try {
            $user->syncRoles([$role->label()]);
        } catch (\Throwable $e) {
            // Spatie tables/roles may not be seeded yet; users.role remains authoritative.
        }
    }
}
