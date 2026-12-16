# Forjatech

Taller de armería con licencia por tenant. Cada armería entra por su subdominio, con órdenes de servicio, clientes, catálogo, reporte INDUMIL y configuración de marca.

## Stack

- PHP 8.2, Laravel 11, Livewire 4
- stancl/tenancy (subdominio, una base por tenant: `forjatech_{id}`)
- Tailwind 3 y Vite
- DomPDF y Maatwebsite Excel

## Módulos del taller

| Ruta | Uso |
| --- | --- |
| `/ingresar` | Acceso del personal |
| `/` | Inicio |
| `/ordenes` | Órdenes de servicio, ficha, abonos y PDF |
| `/indumil` | Reporte INDUMIL |
| `/clientes` | Directorio y ficha del cliente |
| `/catalogo/{personalizacion\|mantenimiento\|reparacion}` | Catálogo de servicios |
| `/usuarios` | Personal y permisos por módulo |
| `/configuracion` | Datos del taller, catálogos, licencia e importación Excel |
| `/notificaciones` | Avisos |

La plataforma central (dominios de `CENTRAL_DOMAINS`) administra licencias y puede entrar a un taller en soporte.

## Producción

Publicado el 16 dic 2026 en [https://forjatech.wcodex.cloud](https://forjatech.wcodex.cloud). CloudPanel, PHP 8.3, usuario del sitio `wcodex-forjatech`, base `forjatech`, certificado Let's Encrypt del propio nombre. `APP_URL` y `CENTRAL_DOMAINS` son `forjatech.wcodex.cloud`. La raíz muestra el ingreso de plataforma.

No correr `DatabaseSeeder` en ese servidor: crea el tenant `demo` y pide permiso para crear otra base. Un taller nuevo irá en `{slug}.forjatech.wcodex.cloud`, nunca en `{slug}.wcodex.cloud`. La clave de plataforma no va en el repositorio.

## Marca

En configuración, Logo y Header aceptan seleccionar, pegar o arrastrar una imagen. El recorte gira, hace zoom, cambia de forma (redondo, cuadrado, rombo, esquinas redondas) y estira el marco desde bordes y esquinas. El logo se sirve en `/marca/logo` y el header en `/marca/header`, que queda de fondo en la barra superior con la proporción del recorte.

## Entorno local (Laragon)

1. Clonar el repo y copiar el entorno:

```bash
cp .env.example .env
php artisan key:generate
```

2. En `.env`, usar MySQL de Laragon y los dominios centrales:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=forjatech
DB_USERNAME=root
DB_PASSWORD=

CENTRAL_DOMAINS=localhost,127.0.0.1,forjatech.test
```

3. Crear la base central `forjatech` y preparar datos:

```bash
php artisan migrate --seed
php artisan tenants:migrate
npm install
npm run build
php artisan serve
```

4. Apuntar el subdominio del tenant demo a esta máquina (`demo.localhost` o `demo.forjatech.test`).

El seeder crea la plataforma y, si no existe, el tenant `demo`:

| Acceso | Usuario | Clave |
| --- | --- | --- |
| Plataforma | `plataforma@forjatech.test` | `Forja2026*` |
| Taller demo | `admin@armeria.test` | `Admin2026*` |

Esas claves son solo del entorno local que genera `DatabaseSeeder`. Cámbielas fuera de desarrollo.

## Estructura

- `app/Livewire` pantallas
- `app/Services` reglas de negocio
- `app/Repositories` acceso a datos
- `database/migrations` esquema central
- `database/migrations/tenant` esquema de cada armería
- `resources/js/logo-cropper.js` recorte de logo y header
