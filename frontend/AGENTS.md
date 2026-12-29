# Frontend Angular

La aplicación tiene dos vistas, `Consultar CSV` y `Administración`. `src/main.ts` arranca Angular y registra `HttpClient`. `src/app/app.component.ts` guarda la navegación y la sesión compartida. Cada vista tiene su componente y plantilla en `src/app/views/` y controla sus formularios, mensajes y estados de carga. `src/styles.css` contiene el tema común y `src/index.html` es el documento de entrada.

## API y sesión

- `src/app/services/csv-api.service.ts` concentra las peticiones mediante `HttpClient` y rutas relativas como `/api/csv/session`. Los tipos de respuesta y credenciales están en `src/app/models/csv.models.ts`. En el arranque, el componente raíz carga `{ admin, types }`. Los formularios de verificación e inicio de sesión esperan a esta respuesta. Los tipos de documento vienen del backend.
- La cookie de sesión es `HttpOnly` por defecto. El navegador la adjunta a las solicitudes del mismo origen. Angular lee `XSRF-TOKEN` con el soporte XSRF de `HttpClient` y envía `X-XSRF-TOKEN` en métodos de escritura. Conserva estas convenciones para los formularios y evita persistir credenciales, cookies, códigos y datos de documentos en almacenamiento del navegador.
- `admin` indica qué controles mostrar. El permiso efectivo se valida en Laravel para cada operación. Tras iniciar sesión se carga el listado paginado. Al cerrar sesión se limpia el listado y el código recién emitido, y se vuelve a consultar el estado de sesión.
- `POST /api/csv/verify` envía el código en JSON. `POST /api/csv/download` lo envía en el cuerpo y recibe un PDF como `Blob`. El cliente crea una URL de objeto temporal para la descarga y luego la revoca. Mantén los códigos fuera de URLs y parámetros de consulta.
- La emisión usa `FormData` con `correo`, `tipoDocumento` y `archivo`. Deja que el navegador genere el encabezado multipart con su delimitador. El listado usa `GET /api/csv/documents?page=…`. La revocación pide confirmación y usa el identificador de fila en `DELETE /api/csv/documents/{id}`.
- La interfaz muestra errores de validación devueltos por Laravel y distingue sesión caducada o CSRF (`401`, `419`), falta de permisos (`403`) y límite de solicitudes (`429`). La validación HTML ayuda al usuario. Las reglas definitivas están en Laravel.

## Compilación y pruebas

Desde `frontend/`, instala con `npm ci` y compila con `npm run build`. `angular.json` apunta a `../backend/public/csv-app` con base pública `/csv-app/`. Edita los archivos de `src/` y vuelve a compilar para probar el resultado servido por Laravel. Si usas un servidor de desarrollo de Angular, mantén las llamadas a la API en el mismo origen visible mediante un proxy que conserve cookies y encabezados XSRF.

Para comprobar la integración, abre la ficha de CSV desde el portfolio local y verifica que carguen la interfaz y la sesión. Para cambios de formularios, comprueba los estados de error y éxito con datos ficticios y revisa el contrato del [backend](../backend/AGENTS.md).
