# CSV · Verificación documental

CSV significa código seguro de verificación. Una persona puede consultar un código y descargar el PDF asociado. Una cuenta administradora puede emitir códigos sobre PDF, consultar el historial y revocar documentos.

## Estructura

| Ruta | Responsabilidad |
| --- | --- |
| [frontend/](frontend/AGENTS.md) | Aplicación Angular, interfaz pública y panel de administración. |
| [backend/](backend/AGENTS.md) | Laravel, API HTTP, autenticación, permisos, base de datos, PDF y correo. |
| [README.md](README.md) | Preparación, arranque y pruebas en Windows. |
| `.local/` | Datos y material de prueba de esta máquina, incluido SQLite. Git ignora este directorio. |

El portfolio es otro repositorio. Su vista previa local en `http://127.0.0.1:4173/` enlaza a `http://127.0.0.1:8012/app` desde la ficha de CSV. El sitio publicado usa una demo separada con datos ficticios. La rama `laravel-legacy` conserva la implementación anterior con Blade.

## Integración

Angular se compila con `npm run build` desde `frontend/` y deja el resultado en `backend/public/csv-app/`. Laravel sirve ese resultado y la API desde el mismo origen. Las rutas `/` y `/app` llevan a la aplicación. Angular llama a `/api/csv` con rutas relativas al origen. Compara los tipos de `frontend/src/app/models/csv.models.ts` con las respuestas de `backend/app/Http/Controllers/CsvApiController.php` al modificar el contrato.

Laravel controla la sesión. La primera llamada del navegador a `GET /api/csv/session` obtiene el estado de administración y los tipos de documentos, y permite que Laravel inicialice la sesión y la cookie XSRF. El navegador envía la cookie de sesión y Angular añade el encabezado XSRF a las solicitudes de escritura. El portfolio solo navega a CSV. La decisión de permitir operaciones de administración se toma siempre en Laravel.

## Datos y verificación

- Usa PDF y datos ficticios en las pruebas y en cualquier demo pública. Mantén fuera de Git bases locales, documentos cargados, credenciales, cookies y artefactos generados. Evita registrar identificaciones, correos, códigos de verificación o el contenido de documentos.
- Si cambia el flujo entre Angular y Laravel, compila el frontend, ejecuta las pruebas enfocadas del backend y abre CSV desde la ficha del portfolio local. Comprueba el comportamiento afectado con una sesión de invitado y, si aplica, con una cuenta de prueba.
- Ejecuta solo las comprobaciones necesarias para el cambio. Usa Docker únicamente si el usuario lo pide expresamente.
