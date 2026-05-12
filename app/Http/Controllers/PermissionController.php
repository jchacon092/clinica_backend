<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    /**
     * GET /api/permissions
     * Devuelve todos los permisos agrupados por módulo.
     */
    public function index()
    {
        $permissions = Permission::orderBy('name')->get();

        // Agrupar por módulo (la parte antes del primer '.')
        $grouped = $permissions->groupBy(function ($p) {
            return explode('.', $p->name)[0];
        })->map(function ($group, $module) {
            return [
                'module'      => $module,
                'permissions' => $group->pluck('name')->values(),
            ];
        })->values();

        return response()->json([
            'all'     => $permissions->pluck('name'),
            'grouped' => $grouped,
        ]);
    }

    /**
     * POST /api/permissions
     * Crear un nuevo permiso (para módulos futuros).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:permissions,name'],
        ]);

        $permission = Permission::create(['name' => $data['name']]);

        return response()->json($permission, 201);
    }

    /**
     * DELETE /api/permissions/{permission}
     */
    public function destroy(Permission $permission)
    {
        $permission->delete();
        return response()->json(['message' => 'Permiso eliminado.']);
    }
}
