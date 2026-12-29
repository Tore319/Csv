# CSV · Verificación documental

La interfaz Angular vive en `frontend/` y Laravel en `backend/`. Angular compila en `backend/public/csv-app/`. Laravel sirve la interfaz desde `/` o `/app` y la API desde `/api/csv`, en el mismo origen. La rama `laravel-legacy` conserva la aplicación original con las vistas Blade.

## Prueba local en Windows

Desde la raíz del repositorio, con PHP 8.4.29, Composer y una base SQLite local. La configuración de Laravel se carga desde `backend/.env`. Si preparas un entorno nuevo, parte de `backend/.env.example`.

```powershell
$csvTools = "$env:LOCALAPPDATA\CsvLocalDev"
$csvPhp = "$csvTools\php-8.4.29\php.exe"
& $csvPhp "$csvTools\composer.phar" --working-dir=backend install
npm.cmd --prefix frontend ci
npm.cmd --prefix frontend run build
Set-Location backend
& $csvPhp artisan serve --host=127.0.0.1 --port=8012
```

Abre `http://127.0.0.1:8012/app`. La prueba preparada usa la cuenta de `.local/acceso.txt` y el PDF ficticio de `.local/documento-prueba.pdf`. En **Administración**, emite un documento con datos ficticios. El código generado permite verificar y descargar el PDF en **Consultar CSV**. La opción **Revocar** retira el código y el documento.

La configuración local usa SQLite y `MAIL_MAILER=array`. Los PDF nuevos se guardan en el disco privado. El seeder `LocalAdminSeeder` se ejecuta explícitamente con `php artisan db:seed --class=LocalAdminSeeder` y recibe el correo y la contraseña del entorno mediante `CSV_LOCAL_ADMIN_EMAIL` y `CSV_LOCAL_ADMIN_PASSWORD`.

## Mantenimiento de PDF y copia local

Desde `backend/`, `php artisan csv:files` comprueba referencias, archivos históricos y limpiezas pendientes. `--retry` reintenta retirar los PDF revocados. `--migrate-legacy` copia los PDF históricos activos al disco privado, valida el contenido y actualiza las referencias antes de retirar los originales sin otras referencias. Ejecuta las tareas de mantenimiento con la aplicación detenida y después de guardar una copia. El informe muestra totales. Los archivos sin referencia requieren revisión antes de borrarlos.

1. Detén el servidor y cualquier proceso que escriba en CSV. Crea una copia coherente de SQLite con su función de copia de seguridad, por ejemplo `.backup` desde la herramienta oficial `sqlite3`. En el mismo directorio privado de respaldo, copia `backend/storage/app/` para conservar los discos `private` y `public`. Guarda la configuración del entorno de forma segura si hay que recuperar una instalación completa.
2. Restaura la base y los PDF bajo un directorio aislado. Pon la copia de `app/` bajo un nuevo directorio `storage/`. Crea `storage/framework/cache/data`, `storage/framework/sessions`, `storage/framework/views` y `storage/logs`.
3. En una terminal dedicada, apunta `DB_DATABASE` y `LARAVEL_STORAGE_PATH` a las rutas absolutas restauradas. Desde `backend/`, ejecuta `php artisan csv:files` y comprueba la descarga de un PDF de prueba desde un servidor en un puerto libre. Conserva la copia previa a la migración para la recuperación del entorno.

## Comprobación enfocada

Desde `backend/`:

```powershell
& "$env:LOCALAPPDATA\CsvLocalDev\php-8.4.29\php.exe" vendor/bin/pest --do-not-record-test-run-history tests/Feature/CsvApiTest.php tests/Feature/ExampleTest.php
```
