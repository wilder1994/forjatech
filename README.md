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
| `/ordenes` | Órdenes de servicio, ficha, abonos, PDF, exportar, importar y formato Excel |
| `/indumil` | Reporte INDUMIL |
| `/clientes` | Directorio y ficha del cliente |
| `/catalogo/{personalizacion\|mantenimiento\|reparacion}` | Catálogo de servicios |
| `/usuarios` | Personal y permisos por módulo |
| `/configuracion` | Datos del taller, catálogos, licencia e importación Excel |
| `/notificaciones` | Avisos |

La plataforma central (dominios de `CENTRAL_DOMAINS`) administra licencias. El soporte de las instalaciones se hace desde WCodex.

## Producción

Publicado en [https://forjatech.wcodex.cloud](https://forjatech.wcodex.cloud). Ese host es el taller. Las licencias se crean en el panel de WCodex. Una marca blanca queda en `{subdominio}.forjatech.wcodex.cloud`, nunca en `{subdominio}.wcodex.cloud`.

`WORKSHOP_HOST=forjatech.wcodex.cloud`. `CENTRAL_DOMAINS` no incluye ese host: si lo incluye, la raíz vuelve a la pantalla de licencias. No correr `DatabaseSeeder` en ese servidor.

## Marca

En configuración, Logo y Header aceptan seleccionar, pegar o arrastrar una imagen. El recorte gira, hace zoom, cambia de forma (redondo, cuadrado, rombo, esquinas redondas) y estira el marco desde bordes y esquinas. El logo se sirve en `/marca/logo` y el header en `/marca/header`.

Al cargar el header, el recorte muestra la imagen completa y el marco cubre todo el ancho. El archivo se guarda con los píxeles del recorte. La barra superior mantiene su alto y pinta esa misma imagen de fondo, sin un segundo recorte. Si el header actual se guardó antes, hay que volver a cargarlo para recuperar la resolución.

El logo y el header quedan en la caché del navegador. Al cambiar de página no se vuelven a descargar. La URL solo cambia cuando se guarda una imagen nueva.

## Inicio

Los indicadores del año abren el listado ya filtrado:

- Órdenes, Entregadas, En proceso y Pendientes van a `/ordenes` con el año y sin anuladas.
- Clientes abre `/clientes` con el listado de clientes activos.

## Órdenes

El número de orden se sugiere al crear, se puede cambiar solo en ese momento y después queda fijo. Se muestra sin ceros a la izquierda.

Cada fila de la grilla toma el color del estado: pendiente `#FF5D5D`, en proceso `#F79646`, entregado `#92D050`, anulado `#3F3F46`.

Los encabezados filtran como una tabla de Excel: ordenar, buscar y marcar valores. El pie pagina en español, con contraste sobre el tema oscuro.

Al cargar un PDF se abre un modal para guardar con el nombre original o renombrarlo. Ver abre la vista previa en un modal. El listado muestra icono, nombre y las acciones Ver, Descargar y Eliminar.

Junto a Nueva orden están Exportar, Importar y Formato. Exportar descarga las órdenes del filtro actual. Formato descarga la plantilla vacía. Ambos usan 15 columnas: Fecha, Mes, Número de Orden, Número de Documento, Nombre / Razón Social, Clase de Arma, Marca, Calibre, Número de Permiso, Número de Serie, Procedimiento, Valor, Fecha de Entrega, Tipo de Pago y ESTADO. Las columnas de enlace de orden y de salvoconducto quedan fuera.

Importar acepta seleccionar, pegar o arrastrar un Excel (`.xlsx`, `.xlsm`, `.xls`) o pegar la tabla. Antes de cargar se abre una vista previa de 16 columnas: las 15 del formato y Observaciones. Las filas van en una sola línea. El color marca la acción: azul claro si se crea, verde claro si no hay cambios, ámbar si se actualiza y rojo claro si no se carga. La casilla que cambia lleva un borde neon degradado del mismo color de la fila, en un tono más fuerte.

La clave de cruce es el año de Fecha más Número de Orden. Cargar crea o actualiza cliente, arma y orden, omite las filas sin cambios y las de error, y deja el movimiento en el historial como importación. Si falta un dato obligatorio o la fecha queda fuera de rango, la fila no se carga.

## Reporte INDUMIL

El PDF del reporte incluye el logo del taller cuando está cargado en configuración.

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
- `app/Services/OrderImportService.php` vista previa y carga de órdenes
- `app/Exports/OrderBoardExport.php` y `OrderBoardTemplate.php` exportación y formato de 15 columnas
- `app/Support/Orders/OrderSheet.php` encabezados del Excel de órdenes
- `app/Repositories` acceso a datos
- `database/migrations` esquema central
- `database/migrations/tenant` esquema de cada armería
- `resources/js/logo-cropper.js` recorte de logo y header
- `resources/js/order-import.js` selección, pegado y arrastre del Excel de órdenes
