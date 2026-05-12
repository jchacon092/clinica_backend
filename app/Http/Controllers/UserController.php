<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * GET /api/users
     * Lista usuarios con filtros opcionales: role, is_active, specialty
     */
    public function index(Request $request)
    {
        $query = User::with('roles', 'permissions');

        if ($request->filled('role')) {
            $query->role($request->role);
        }

        if ($request->filled('specialty')) {
            $query->where('specialty', $request->specialty);
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->is_active, FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%$s%")
                  ->orWhere('email', 'like', "%$s%");
            });
        }

        $users = $query->orderBy('name')->paginate($request->get('per_page', 20));

        return response()->json($users);
    }

    /**
     * POST /api/users
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:255'],
            'email'          => ['required', 'email', 'unique:users,email'],
            'password'       => ['required', Password::min(8)->letters()->numbers()],
            'phone'          => ['nullable', 'string', 'max:20'],
            'specialty'      => ['nullable', 'string', 'max:100'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'role'           => ['required', 'string', 'exists:roles,name'],
            'permissions'    => ['nullable', 'array'],
            'permissions.*'  => ['string', 'exists:permissions,name'],
        ]);

        $user = User::create([
            'name'           => $data['name'],
            'email'          => $data['email'],
            'password'       => Hash::make($data['password']),
            'phone'          => $data['phone'] ?? null,
            'specialty'      => $data['specialty'] ?? null,
            'license_number' => $data['license_number'] ?? null,
            'is_active'      => true,
        ]);

        $user->assignRole($data['role']);

        // Permisos adicionales directos (ej: un médico con acceso extra a ginecología)
        if (!empty($data['permissions'])) {
            $user->givePermissionTo($data['permissions']);
        }

        return response()->json($user->toAuthArray(), 201);
    }

    /**
     * GET /api/users/{user}
     */
    public function show(User $user)
    {
        return response()->json($user->toAuthArray());
    }

    /**
     * PUT /api/users/{user}
     */
    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name'           => ['sometimes', 'string', 'max:255'],
            'email'          => ['sometimes', 'email', 'unique:users,email,' . $user->id],
            'phone'          => ['nullable', 'string', 'max:20'],
            'specialty'      => ['nullable', 'string', 'max:100'],
            'license_number' => ['nullable', 'string', 'max:50'],
            'is_active'      => ['sometimes', 'boolean'],
            'role'           => ['sometimes', 'string', 'exists:roles,name'],
            'permissions'    => ['nullable', 'array'],
            'permissions.*'  => ['string', 'exists:permissions,name'],
        ]);

        $user->fill(collect($data)->except(['role', 'permissions'])->toArray());
        $user->save();

        if (isset($data['role'])) {
            $user->syncRoles([$data['role']]);
        }

        if (array_key_exists('permissions', $data)) {
            // Sincroniza solo los permisos directos (los del rol permanecen)
            $user->syncPermissions($data['permissions'] ?? []);
        }

        return response()->json($user->fresh()->toAuthArray());
    }

    /**
     * PATCH /api/users/{user}/password
     */
    public function updatePassword(Request $request, User $user)
    {
        $data = $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);

        // Revocar todos los tokens del usuario para forzar re-login
        $user->tokens()->delete();

        return response()->json(['message' => 'Contraseña actualizada. El usuario deberá iniciar sesión nuevamente.']);
    }

    /**
     * PATCH /api/users/{user}/toggle-active
     */
    public function toggleActive(User $user)
    {
        // No permitir desactivarse a uno mismo
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'No puedes desactivar tu propia cuenta.'], 422);
        }

        $user->update(['is_active' => !$user->is_active]);

        if (!$user->is_active) {
            $user->tokens()->delete(); // Forzar logout si se desactiva
        }

        return response()->json([
            'message'   => $user->is_active ? 'Usuario activado.' : 'Usuario desactivado.',
            'is_active' => $user->is_active,
        ]);
    }

    /**
     * DELETE /api/users/{user}  (soft-delete via desactivación)
     */
    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'No puedes eliminar tu propia cuenta.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }
}
