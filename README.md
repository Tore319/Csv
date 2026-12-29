# CSV · Verificación documental

La interfaz Angular vive en `frontend/` y se abre desde `/` o `/app`. Laravel sirve la compilación y la API `/api/csv` en el mismo origen. La rama `laravel-legacy` conserva la aplicación original con las vistas Blade.

## Prueba local en Windows

Desde el repositorio, con PHP y Composer preparados y una base SQLite local:

```powershell
npm.cmd --prefix frontend ci
npm.cmd --prefix frontend run build
& "$env:LOCALAPPDATA\CsvLocalDev\php\php.exe" artisan serve --host=127.0.0.1 --port=8012
```

Abre `http://127.0.0.1:8012/app`. La prueba preparada usa la cuenta de `.local/acceso.txt` y el PDF ficticio de `.local/documento-prueba.pdf`. En **Administración**, emite un documento con datos ficticios. El código generado permite verificar y descargar el PDF en **Consultar CSV**. La opción **Revocar** retira el código y el documento.

La configuración local usa SQLite y `MAIL_MAILER=array`. Los PDF nuevos se guardan en el disco privado. El seeder `LocalAdminSeeder` se ejecuta en el entorno local y recibe el correo y la contraseña por las variables `CSV_LOCAL_ADMIN_EMAIL` y `CSV_LOCAL_ADMIN_PASSWORD`.

## Comprobación enfocada

```powershell
& "$env:LOCALAPPDATA\CsvLocalDev\php\php.exe" vendor/bin/pest tests/Feature/CsvApiTest.php
```
