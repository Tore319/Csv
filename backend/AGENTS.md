# Backend Laravel

Laravel sirve la compilación Angular desde `public/csv-app/` y controla la API, la base de datos, las sesiones y los PDF. Ejecuta Composer, Artisan y Pest desde `backend/`. La configuración privada se carga desde `.env`. Usa `.env.example` como referencia para nombres y valores de ejemplo.

## Rutas y contrato

`bootstrap/app.php` registra `routes/web.php`, el grupo web de Laravel y `GET /up`. La API usa el grupo web para disponer de cookies, sesión y protección CSRF. Las excepciones de rutas `api/*` se responden en JSON. `CsvApiController` coordina solicitudes y respuestas. `CsvDocuments` gestiona emisión, búsqueda, descarga y revocación.

| Método y ruta bajo `/api/csv` | Acceso | Resultado |
| --- | --- | --- |
| `GET /session` | Público | `{ admin, types }` e inicialización de la sesión del navegador. |
| `POST /session` | Público con CSRF | Valida credenciales, inicia sesión de administración y devuelve su estado. |
| `DELETE /session` | Autenticado con CSRF | Cierra sesión, invalida la anterior y renueva el token. Devuelve `204`. |
| `POST /verify` | Público con CSRF y límite de solicitudes | Recibe `{ code }` y devuelve código, tipo y fecha de emisión. |
| `POST /download` | Público con CSRF y límite de solicitudes | Recibe `{ code }` y devuelve el PDF asociado. |
| `GET /documents` | Administrador | Lista 12 documentos por página, del más reciente al más antiguo. |
| `POST /documents` | Administrador con CSRF | Recibe datos y PDF por multipart. Devuelve el resumen del documento con `201`. |
| `DELETE /documents/{id}` | Administrador con CSRF | Registra la revocación y limpia el PDF o deja su limpieza pendiente. Devuelve `204`. |

`verify` y `download` llevan `throttle:25,1`. Revisa `routes/web.php`, los Form Requests y las pruebas de API antes de tocar permisos o validación. Actualiza el cliente Angular si cambia el contrato.

## Usuarios, cookies y permisos

- El guard `web` usa el proveedor Eloquent y el modelo `User`. El correo es único. El modelo aplica el cast `hashed` a la contraseña y oculta el hash y `remember_token` al serializar.
- El gate `manage-csv` de `AppServiceProvider` exige `users.rol = 'admin'`. Las rutas de administración usan `auth` y `can:manage-csv`. La API actual ofrece inicio y cierre de sesión. El alta, la edición de usuarios y la recuperación de contraseña carecen de rutas en esta rama.
- `LoginRequest` valida correo y contraseña. El limitador actúa después de cinco intentos fallidos para la combinación de correo normalizado e IP. El controlador regenera la sesión al autenticar y cierra la sesión de inmediato si la cuenta carece del permiso.
- `config/session.php` usa por defecto el driver `database`, la tabla `sessions` y 120 minutos de inactividad. La cookie de sesión tiene por defecto ruta `/`, `HttpOnly` y `SameSite=Lax`. Su nombre se deriva de `APP_NAME` salvo que se configure `SESSION_COOKIE`. El dominio y el atributo `Secure` se configuran con `SESSION_DOMAIN` y `SESSION_SECURE_COOKIE`. En despliegues HTTPS, asegura que se active `Secure`.
- `XSRF-TOKEN` es una cookie distinta y legible por el cliente para que Angular pueda enviar `X-XSRF-TOKEN`. El middleware web de Laravel valida las solicitudes de escritura, también las de un visitante anónimo. Mantén la protección activa si cambian rutas, proxy o puertos. Cambiar solo el puerto no separa las cookies de un mismo host.
- Para preparar una cuenta de prueba, `LocalAdminSeeder` se ejecuta explícitamente con `php artisan db:seed --class=LocalAdminSeeder` desde `backend/`. Solo funciona en entorno local y toma el correo y la contraseña de `CSV_LOCAL_ADMIN_EMAIL` y `CSV_LOCAL_ADMIN_PASSWORD`. Exige una contraseña de al menos 16 caracteres. Usa esas variables fuera del código versionado.

## Base de datos y documentos

- Las migraciones en `database/migrations/` son la referencia del esquema. La instalación local preparada usa SQLite en `../.local/csv.sqlite`, configurado mediante `DB_DATABASE`. `.env.example` parte de MySQL. Conserva la compatibilidad con los motores al modificar migraciones y prueba con datos ficticios.
- `users` contiene identidad, contraseña y rol. `sessions` guarda la sesión, actividad y metadatos de la conexión del navegador. También hay tablas auxiliares para caché, colas y restablecimiento de contraseña.
- `csvs` guarda el código único, la huella y ruta del archivo, el tipo documental, fechas y referencias a los usuarios que emiten y revocan. `active_hash` es único para las emisiones activas y se libera al revocar. Los campos personales de filas antiguas se conservan. La emisión nueva utiliza el correo durante la solicitud para enviar el código y evita guardar DNI, nombre, apellidos o correo. La API pública expone código, tipo y fecha. El listado de administración añade el identificador de fila. Trata el código como dato sensible porque permite descargar el PDF.
- `IssueCsvRequest` valida los campos, el tipo con `Csv::DOCUMENT_TYPES` y el PDF hasta 10 MiB. `CsvDocuments` comprueba duplicados mediante la huella del archivo, conserva la comparación con huellas históricas y usa FPDI/FPDF para colocar el código en cada página. Admite entre 1 y 50 páginas.
- Los PDF nuevos van al disco `local` bajo `storage/app/private/csv-private/`. El modelo resuelve registros antiguos desde el disco `public` por compatibilidad. Conserva la descarga mediante la API con `private, no-store`. Evita publicar el directorio privado o incluir rutas del disco en respuestas.
- La emisión guarda el archivo y luego el registro. Si falla el guardado del registro se intenta retirar el PDF. Después se envía el aviso mediante `CreateMail`. Un fallo del correo queda registrado de forma genérica y el código sigue emitido. La instalación local usa `MAIL_MAILER=array`. La revocación cambia primero el estado y después intenta retirar el archivo. Si falla, `csv:files --retry` puede reintentarlo. Consulta el [procedimiento de copia y recuperación](../README.md#mantenimiento-de-pdf-y-copia-local) antes de migrar o limpiar archivos históricos.

## Verificación

Desde `backend/`, ejecuta `php vendor/bin/pest --do-not-record-test-run-history tests/Feature/CsvApiTest.php tests/Feature/ExampleTest.php`. Las pruebas usan SQLite en memoria y, para el flujo de emisión, almacenamiento y correo simulados. Cubren acceso, roles, emisión, consulta, descarga, revocación y las redirecciones a Angular. Para cambios de cookies o CSRF, verifica también con un navegador o con solicitudes HTTP reales, porque Laravel omite la comprobación CSRF durante sus pruebas de aplicación.
