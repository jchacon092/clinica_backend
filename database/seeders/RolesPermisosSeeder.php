<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;

/**
 * Seeder de Roles, Permisos y Usuarios para la Clínica Médica.
 *
 * ARQUITECTURA DE PERMISOS
 * ========================
 * Los permisos siguen el patrón:  modulo.accion
 *
 * Módulos base del sistema:
 *   - usuarios.*          → gestión de cuentas
 *   - roles.*             → gestión de roles
 *   - pacientes.*         → expedientes de pacientes (general)
 *   - consultas.*         → consultas / atención
 *   - enfermeria.*        → signos vitales, notas de enfermería
 *   - farmacia.*          → despacho, inventario de medicamentos
 *   - agenda.*            → citas y programación
 *   - reportes.*          → estadísticas e informes
 *
 * Módulos de especialidad médica (escalables, se agregan sin tocar código):
 *   - pediatria.*         → expedientes pediátricos
 *   - ginecologia.*       → expedientes ginecológicos
 *   - cardiologia.*       → expedientes de cardiología
 *   - traumatologia.*     → expedientes de traumatología
 *   - neurologia.*        → expedientes neurológicos
 *   - urgencias.*         → urgencias y emergencias
 *   (se pueden agregar más en el futuro sin cambiar roles)
 *
 * ROLES DEL SISTEMA
 * =================
 *   superadministrador  → acceso total
 *   medico              → acceso a su especialidad + consultas + pacientes
 *   enfermera           → enfermeria + agenda + pacientes (view)
 *   farmacia            → farmacia.*
 *   recepcionista       → agenda + pacientes (view)
 *
 * Un médico puede recibir PERMISOS DIRECTOS adicionales para otras especialidades
 * sin necesidad de crear un nuevo rol. Ejemplo: un médico general puede tener
 * acceso a pediatria.* y ginecologia.* a la vez.
 */
class RolesPermisosSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. PERMISOS ──────────────────────────────────────────────────────
        $permissions = [
            // Gestión del sistema
            'usuarios.view', 'usuarios.create', 'usuarios.edit', 'usuarios.delete',
            'roles.view', 'roles.create', 'roles.edit', 'roles.delete',

            // Pacientes / Expedientes generales
            'pacientes.view', 'pacientes.create', 'pacientes.edit', 'pacientes.delete',

            // Consultas médicas
            'consultas.view', 'consultas.create', 'consultas.edit',

            // Enfermería
            'enfermeria.view', 'enfermeria.create', 'enfermeria.edit',

            // Farmacia
            'farmacia.view', 'farmacia.dispensar', 'farmacia.inventario', 'farmacia.edit',

            // Agenda / Citas
            'agenda.view', 'agenda.create', 'agenda.edit', 'agenda.delete',

            // Reportes
            'reportes.view', 'reportes.export',

            // ── Especialidades médicas ─────────────────────────────────────
            // Pediatría
            'pediatria.view', 'pediatria.create', 'pediatria.edit',

            // Ginecología
            'ginecologia.view', 'ginecologia.create', 'ginecologia.edit',

            // Cardiología
            'cardiologia.view', 'cardiologia.create', 'cardiologia.edit',

            // Traumatología
            'traumatologia.view', 'traumatologia.create', 'traumatologia.edit',

            // Neurología
            'neurologia.view', 'neurologia.create', 'neurologia.edit',

            // Urgencias
            'urgencias.view', 'urgencias.create', 'urgencias.edit',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'sanctum']);
        }

        // ── 2. ROLES ─────────────────────────────────────────────────────────
        $roles = [
            'superadministrador' => Permission::all()->pluck('name')->toArray(),

            'medico' => [
                // Un médico base puede ver pacientes y hacer consultas
                // Sus permisos de especialidad se asignan DIRECTAMENTE al usuario
                'pacientes.view', 'pacientes.create', 'pacientes.edit',
                'consultas.view', 'consultas.create', 'consultas.edit',
                'agenda.view',
            ],

            'enfermera' => [
                'pacientes.view',
                'enfermeria.view', 'enfermeria.create', 'enfermeria.edit',
                'agenda.view', 'agenda.create', 'agenda.edit',
                'consultas.view',
            ],

            'farmacia' => [
                'pacientes.view',
                'farmacia.view', 'farmacia.dispensar', 'farmacia.inventario', 'farmacia.edit',
                'consultas.view', // para ver prescripciones
            ],

            'recepcionista' => [
                'pacientes.view', 'pacientes.create',
                'agenda.view', 'agenda.create', 'agenda.edit', 'agenda.delete',
            ],
        ];

        foreach ($roles as $roleName => $rolePerms) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'sanctum']);
            $role->syncPermissions($rolePerms);
        }

        // ── 3. USUARIOS DEMO ─────────────────────────────────────────────────
        $users = [
            [
                'name'           => 'Super Admin',
                'email'          => 'superadmin@clinica.test',
                'role'           => 'superadministrador',
                'specialty'      => null,
                'license_number' => null,
                'extra_permissions' => [],
            ],
            [
                'name'           => 'Dra. Ana López',
                'email'          => 'ana.lopez@clinica.test',
                'role'           => 'medico',
                'specialty'      => 'pediatria',
                'license_number' => 'COL-001234',
                // Permisos directos de su especialidad
                'extra_permissions' => ['pediatria.view', 'pediatria.create', 'pediatria.edit'],
            ],
            [
                'name'           => 'Dr. Carlos Méndez',
                'email'          => 'carlos.mendez@clinica.test',
                'role'           => 'medico',
                'specialty'      => 'ginecologia',
                'license_number' => 'COL-005678',
                'extra_permissions' => ['ginecologia.view', 'ginecologia.create', 'ginecologia.edit'],
            ],
            [
                'name'           => 'Dr. Roberto Soto',
                'email'          => 'roberto.soto@clinica.test',
                'role'           => 'medico',
                'specialty'      => 'general',
                'license_number' => 'COL-009012',
                // Médico general con acceso a múltiples módulos
                'extra_permissions' => [
                    'pediatria.view', 'pediatria.create',
                    'urgencias.view', 'urgencias.create', 'urgencias.edit',
                ],
            ],
            [
                'name'           => 'Enf. María García',
                'email'          => 'maria.garcia@clinica.test',
                'role'           => 'enfermera',
                'specialty'      => null,
                'license_number' => null,
                'extra_permissions' => [],
            ],
            [
                'name'           => 'Farm. Luis Torres',
                'email'          => 'luis.torres@clinica.test',
                'role'           => 'farmacia',
                'specialty'      => null,
                'license_number' => null,
                'extra_permissions' => [],
            ],
            [
                'name'           => 'Recepcionista Sandra',
                'email'          => 'sandra@clinica.test',
                'role'           => 'recepcionista',
                'specialty'      => null,
                'license_number' => null,
                'extra_permissions' => [],
            ],
        ];

        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name'           => $u['name'],
                    'password'       => Hash::make('secret123'),
                    'specialty'      => $u['specialty'],
                    'license_number' => $u['license_number'],
                    'is_active'      => true,
                ]
            );

            $user->syncRoles([$u['role']]);

            if (!empty($u['extra_permissions'])) {
                $user->syncPermissions($u['extra_permissions']);
            }
        }

        $this->command->info('✅ Roles, permisos y usuarios demo creados correctamente.');
        $this->command->table(
            ['Usuario', 'Email', 'Rol', 'Especialidad'],
            collect($users)->map(fn($u) => [
                $u['name'], $u['email'], $u['role'], $u['specialty'] ?? '-'
            ])->toArray()
        );
        $this->command->newLine();
        $this->command->info('🔑 Contraseña para todos los usuarios demo: secret123');
    }
}
