# Sistema de Gestión de Servicio Social

Aplicación web en **Laravel 12** para administrar el servicio social universitario. Los profesores asignan actividades, los alumnos registran sus horas con entrada y salida, y el profesor revisa y aprueba cada actividad. El alumno ve su avance hacia la meta de **480 horas**.

> Proyecto personal desarrollado por Luis Alberto Galeana Vargas.

## Funcionalidades por rol

El inicio de sesión redirige a cada usuario a su panel según su rol.

**Administrador**
- Alta, edición y baja de profesores
- Gestión de dependencias, a las que pertenece cada profesor

**Profesor**
- Registro de alumnos y de servicios sociales
- Inscripción de alumnos a un servicio como *Regular* o *Adelantando*
- Creación de actividades **individuales** (para un alumno) o **grupales** (para todo el servicio)
- Revisión de actividades: aprobar o rechazar la actividad, o rechazar un registro de horas específico

**Alumno**
- Lista de actividades ordenadas por fecha límite
- Registro de horas con **check-in / check-out** por actividad
- Envío de la actividad a revisión, con opción de cancelar el envío
- Barra de progreso con las horas aprobadas contra la meta de 480 horas
- Reporte con el listado de sus actividades aprobadas

## Flujo de una actividad

```mermaid
stateDiagram-v2
    [*] --> Activa
    Activa --> EnRevision: el alumno la envía a revisión
    EnRevision --> Activa: el alumno cancela la revisión
    EnRevision --> Aprobada: el profesor aprueba
    EnRevision --> Rechazada: el profesor rechaza
```

## Modelo de datos

```mermaid
erDiagram
    USUARIOS ||--o{ SERVICIOS : "imparte (profesor)"
    USUARIOS ||--o{ ALUMNO_SERVICIO : "se inscribe (alumno)"
    USUARIOS }o--o| DEPENDENCIAS : "pertenece (profesor)"
    SERVICIOS ||--o{ ALUMNO_SERVICIO : tiene
    SERVICIOS ||--o{ PERIODOS : tiene
    SERVICIOS ||--o{ ACTIVIDADES : contiene
    ALUMNO_SERVICIO |o--o{ ACTIVIDADES : "asignada (si es individual)"
    ACTIVIDADES ||--o{ HORAS : registra
    ALUMNO_SERVICIO ||--o{ HORAS : registra
```

Decisiones de diseño:
- **Una sola tabla de usuarios con rol** (`Admin`, `Profesor`, `Alumno`), con llaves foráneas para relacionar a cada alumno con su profesor y a cada profesor con su dependencia.
- **Actividades grupales:** cuando `id_alumno_servicio` es `NULL`, la actividad aplica a todo el servicio, y la tabla `horas` guarda qué alumno registró cada intervalo.
- **Restricción única** en `alumno_servicio (id_alumno, id_servicio)`, para que un alumno no se inscriba dos veces al mismo servicio.
- **Cálculo de horas en minutos** con Carbon, sumando cada intervalo de entrada y salida, para evitar errores de redondeo.
- El esquema creció con **migraciones incrementales**. Por ejemplo, el estado `En Revisión` se agregó después, sin recrear tablas.

## Seguridad

El proyecto corrige una vulnerabilidad de **control de acceso roto** ([OWASP A01](https://owasp.org/Top10/A01_2021-Broken_Access_Control/)): antes, cualquier usuario con sesión iniciada podía entrar a las rutas de otro rol, por ejemplo un alumno creando profesores en `/admin/profesores`.

**Control de acceso por rol.** El middleware `EnsureRole` (`app/Http/Middleware/EnsureRole.php`, alias `role`) recibe uno o más roles y responde **403** si el usuario no tiene ninguno. Las rutas se agrupan por panel, así que cada ruta nueva hereda la protección de su grupo:

| Grupo | Middleware |
|---|---|
| `/admin/*` | `auth`, `role:Admin` |
| `/profesor/*` | `auth`, `role:Profesor` |
| `/usuario`, `/alumno/*` | `auth`, `role:Alumno` |

**Verificación de propiedad (IDOR).** El rol no basta: dos alumnos tienen el mismo rol. Cada controlador filtra por el usuario autenticado. Un alumno solo accede a actividades de sus propias inscripciones (403 si no) y un profesor solo a sus servicios, alumnos y actividades (404, para no revelar si el recurso existe).

**Cabeceras de seguridad.** El middleware `SecurityHeaders` se aplica a todas las rutas web:
- `Content-Security-Policy` con un **nonce por petición** para los scripts inline, sin `'unsafe-inline'` en `script-src`. Las confirmaciones de borrado usan `data-confirm` y un script externo en lugar de `onsubmit` inline. En estilos se permite `'unsafe-inline'` por los atributos `style` de las vistas.
- `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` y `Strict-Transport-Security` (solo en HTTPS).
- No se envía `X-XSS-Protection`, que está obsoleta.

**Tests.** Cada punto anterior tiene pruebas automatizadas: acceso entre roles, IDOR entre usuarios del mismo rol y cabeceras (incluido que el nonce del HTML coincida con el de la CSP).

## Pruebas

Las pruebas usan PHPUnit con una base SQLite en memoria (configurada en `phpunit.xml`), así que no necesitan MySQL ni tocan tus datos.

```bash
php artisan test
```

| Archivo | Qué verifica |
|---|---|
| `tests/Feature/AccesoPorRolTest.php` | Ningún rol entra al panel de otro; cada rol entra al suyo |
| `tests/Feature/EnsureRoleMiddlewareTest.php` | El middleware con uno y con varios roles |
| `tests/Feature/VerificacionPropiedadTest.php` | Un alumno no toca actividades de otro; un profesor no edita servicios de otro |
| `tests/Feature/SecurityHeadersTest.php` | Cabeceras de seguridad, CSP y nonce |
| `tests/Feature/UsuariosDemoSeederTest.php` | El seeder de usuarios de ejemplo |

## Tecnologías

PHP 8.2 · Laravel 12 · Eloquent ORM · Blade · MySQL · Carbon · PHPUnit

## Instalación local

Requisitos: PHP 8.2+, Composer y MySQL (por ejemplo, con XAMPP).

```bash
git clone https://github.com/LuisGaleana9/Gestion-de-servicio-social-.git
cd Gestion-de-servicio-social-
composer install
cp .env.example .env        # configura DB_DATABASE, DB_USERNAME y DB_PASSWORD
php artisan key:generate
php artisan migrate
```

Para desarrollo, carga un usuario de ejemplo por rol (`admin@ejemplo.com`, `profesor@ejemplo.com` y `alumno@ejemplo.com`, todos con contraseña `password`). El seeder no hace nada en producción:

```bash
php artisan db:seed
```

En producción, crea el primer administrador desde Tinker:

```bash
php artisan tinker
>>> App\Models\Usuario::create(['nombre' => 'Admin', 'apellidos_p' => 'Sistema', 'matricula' => 'ADMIN01', 'email' => 'admin@ejemplo.com', 'password' => bcrypt('cambia-esta-clave'), 'rol' => 'Admin']);
```

Levanta el servidor con `php artisan serve` y entra a `http://localhost:8000`.

## Próximos pasos

- [x] Middleware de autorización por rol en las rutas de administrador y profesor
- [ ] Exportar el reporte del alumno a PDF
- [x] Seeder con usuarios de ejemplo para cada rol
- [ ] Pruebas automatizadas de los flujos de check-in, revisión y aprobación
- [ ] Capturas de pantalla en este README
