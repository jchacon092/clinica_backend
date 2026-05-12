# 🏥 Clínica Médica — Auth Backend

Backend de autenticación, roles y permisos para clínica médica.
Construido con **Laravel 12 + Sanctum + Spatie Laravel Permission**.

---

## ⚡ Instalación rápida

```bash
git clone <repo>
cd clinica-backend

composer install

cp .env.example .env
php artisan key:generate

# SQLite (por defecto, sin configuración extra):
touch database/database.sqlite
php artisan migrate --seed

php artisan serve
```

La API queda disponible en `http://localhost:8000/api`

---

## 🗄️ Base de datos

Por defecto usa **SQLite**. Para producción con MySQL, edita `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=clinica_db
DB_USERNAME=root
DB_PASSWORD=tu_password
```

---

## 🔑 Usuarios demo (contraseña: `secret123`)

| Usuario           | Email                        | Rol                 | Especialidad |
|-------------------|------------------------------|---------------------|--------------|
| Super Admin       | superadmin@clinica.test      | superadministrador  | —            |
| Dra. Ana López    | ana.lopez@clinica.test       | medico              | pediatría    |
| Dr. Carlos Méndez | carlos.mendez@clinica.test   | medico              | ginecología  |
| Dr. Roberto Soto  | roberto.soto@clinica.test    | medico              | general      |
| Enf. María García | maria.garcia@clinica.test    | enfermera           | —            |
| Farm. Luis Torres | luis.torres@clinica.test     | farmacia            | —            |
| Recepcionista Sandra | sandra@clinica.test       | recepcionista       | —            |

---

## 📡 Endpoints de la API

### Autenticación (pública)

| Método | Ruta            | Descripción          |
|--------|-----------------|----------------------|
| POST   | /api/auth/login | Iniciar sesión        |

**Login — Body:**
```json
{ "email": "superadmin@clinica.test", "password": "secret123" }
```

**Login — Respuesta:**
```json
{
  "user": {
    "id": 1,
    "name": "Super Admin",
    "email": "superadmin@clinica.test",
    "roles": ["superadministrador"],
    "permissions": ["usuarios.view", "pacientes.view", ...]
  },
  "token": "1|abc123..."
}
```

### Autenticación (requiere token)

Enviar el token en el header: `Authorization: Bearer <token>`

| Método | Ruta              | Descripción             |
|--------|-------------------|-------------------------|
| GET    | /api/auth/me      | Datos del usuario actual |
| POST   | /api/auth/logout  | Cerrar sesión            |
| POST   | /api/auth/refresh | Rotar token              |

---

### Usuarios (solo `superadministrador`)

| Método | Ruta                            | Descripción               |
|--------|---------------------------------|---------------------------|
| GET    | /api/users                      | Listar usuarios            |
| POST   | /api/users                      | Crear usuario              |
| GET    | /api/users/{id}                 | Ver usuario                |
| PUT    | /api/users/{id}                 | Actualizar usuario         |
| PATCH  | /api/users/{id}/password        | Cambiar contraseña         |
| PATCH  | /api/users/{id}/toggle-active   | Activar / desactivar       |
| DELETE | /api/users/{id}                 | Eliminar usuario           |

**GET /api/users — Query params:**
- `?role=medico` — filtrar por rol
- `?specialty=pediatria` — filtrar por especialidad
- `?is_active=true` — solo activos
- `?search=ana` — buscar por nombre o email
- `?per_page=20` — paginación

**POST /api/users — Body:**
```json
{
  "name": "Dr. Juan Pérez",
  "email": "juan.perez@clinica.test",
  "password": "Password123",
  "phone": "+502 1234-5678",
  "specialty": "cardiologia",
  "license_number": "COL-012345",
  "role": "medico",
  "permissions": ["cardiologia.view", "cardiologia.create", "cardiologia.edit"]
}
```

---

### Roles (solo `superadministrador`)

| Método | Ruta            | Descripción          |
|--------|-----------------|----------------------|
| GET    | /api/roles      | Listar roles          |
| POST   | /api/roles      | Crear rol             |
| GET    | /api/roles/{id} | Ver rol               |
| PUT    | /api/roles/{id} | Actualizar rol        |
| DELETE | /api/roles/{id} | Eliminar rol          |

---

### Permisos (solo `superadministrador`)

| Método | Ruta                  | Descripción              |
|--------|-----------------------|--------------------------|
| GET    | /api/permissions      | Listar permisos agrupados |
| POST   | /api/permissions      | Crear nuevo permiso       |
| DELETE | /api/permissions/{id} | Eliminar permiso          |

---

## 🏗️ Arquitectura de permisos

Los permisos siguen el patrón `modulo.accion`:

```
usuarios.view | usuarios.create | usuarios.edit | usuarios.delete
pacientes.view | pacientes.create | pacientes.edit | pacientes.delete
consultas.view | consultas.create | consultas.edit
enfermeria.view | enfermeria.create | enfermeria.edit
farmacia.view | farmacia.dispensar | farmacia.inventario | farmacia.edit
agenda.view | agenda.create | agenda.edit | agenda.delete
reportes.view | reportes.export

# Especialidades médicas
pediatria.view | pediatria.create | pediatria.edit
ginecologia.view | ginecologia.create | ginecologia.edit
cardiologia.view | cardiologia.create | cardiologia.edit
traumatologia.view | traumatologia.create | traumatologia.edit
neurologia.view | neurologia.create | neurologia.edit
urgencias.view | urgencias.create | urgencias.edit
```

### Agregar una nueva especialidad

Solo se necesita:
1. Crear los permisos vía API: `POST /api/permissions` con `{ "name": "oncologia.view" }`
2. Asignar esos permisos directamente al médico: `PUT /api/users/{id}` con `{ "permissions": ["oncologia.view", "oncologia.create"] }`

No se requiere ningún cambio de código.

---

## 🔒 Roles del sistema

| Rol                | Descripción                                          |
|--------------------|------------------------------------------------------|
| superadministrador | Acceso total al sistema                              |
| medico             | Pacientes + consultas. Especialidad vía permisos directos |
| enfermera          | Enfermería + agenda + vista de pacientes             |
| farmacia           | Módulo de farmacia + prescripciones (vista)          |
| recepcionista      | Agenda + registro de pacientes                       |

> **Nota:** Los médicos tienen el rol `medico` y además **permisos directos** de su especialidad (ej: `pediatria.*`). Esto permite que un médico acceda a múltiples especialidades sin crear un rol nuevo.

---

## 🚀 Despliegue en Railway

```bash
# Conectar Railway
railway login
railway new
railway up
```

El `nixpacks.toml` ya está configurado para auto-deploy.

---

## 📦 Stack

- PHP 8.2
- Laravel 12
- Laravel Sanctum (tokens de API)
- Spatie Laravel Permission (roles y permisos)
- SQLite / MySQL / PostgreSQL
