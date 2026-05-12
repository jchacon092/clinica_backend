<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    /**
     * GET /api/roles
     */
    public function index()
    {
        $roles = Role::with('permissions')->orderBy('name')->get()->map(function (Role $role) {
            return [
                'id'          => $role->id,
                'name'        => $role->name,
                'permissions' => $role->permissions->pluck('name'),
            ];
        });

        return response()->json($roles);
    }

    /**
     * POST /api/roles
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:100', 'unique:roles,name'],
            'permissions'    => ['nullable', 'array'],
            'permissions.*'  => ['string', 'exists:permissions,name'],
        ]);

        $role = Role::create(['name' => $data['name']]);

        if (!empty($data['permissions'])) {
            $role->syncPermissions($data['permissions']);
        }

        return response()->json([
            'id'          => $role->id,
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ], 201);
    }

    /**
     * GET /api/roles/{role}
     */
    public function show(Role $role)
    {
        $role->load('permissions');
        return response()->json([
            'id'          => $role->id,
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    /**
     * PUT /api/roles/{role}
     */
    public function update(Request $request, Role $role)
    {
        // Proteger el rol superadministrador
        if ($role->name === 'superadministrador') {
            return response()->json(['message' => 'El rol superadministrador no puede modificarse.'], 422);
        }

        $data = $request->validate([
            'name'           => ['sometimes', 'string', 'max:100', 'unique:roles,name,' . $role->id],
            'permissions'    => ['nullable', 'array'],
            'permissions.*'  => ['string', 'exists:permissions,name'],
        ]);

        if (isset($data['name'])) {
            $role->update(['name' => $data['name']]);
        }

        if (array_key_exists('permissions', $data)) {
            $role->syncPermissions($data['permissions'] ?? []);
        }

        $role->load('permissions');
        return response()->json([
            'id'          => $role->id,
            'name'        => $role->name,
            'permissions' => $role->permissions->pluck('name'),
        ]);
    }

    /**
     * DELETE /api/roles/{role}
     */
    public function destroy(Role $role)
    {
        $protectedRoles = ['superadministrador', 'medico', 'enfermera', 'farmacia'];
        if (in_array($role->name, $protectedRoles)) {
            return response()->json(['message' => "El rol '{$role->name}' es un rol del sistema y no puede eliminarse."], 422);
        }

        $role->delete();

        return response()->json(['message' => 'Rol eliminado correctamente.']);
    }
}
