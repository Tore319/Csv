# Plan del proyecto CSV

## Estado actual

- La aplicación de Código Seguro de Verificación vive en un solo repositorio. Angular está en `frontend/` y Laravel en `backend/`. Laravel sirve la aplicación y `/api/csv` desde el mismo origen, con sesión por cookies, protección CSRF y permisos de administración. La rama de trabajo es `feat/angular-laravel-local`. `laravel-legacy` conserva la aplicación original con Blade. [Arranque y pruebas](README.md) · [Contexto del repositorio](AGENTS.md) · [Frontend](frontend/AGENTS.md) · [Backend](backend/AGENTS.md)
- El backend pasó a Laravel **13.49.0**. Composer actualizó las dependencias directas, retiró los paquetes sin uso y dejó `vendor/` fuera de Git. La auditoría de Composer de esa actualización no encontró avisos. CSV se probó con **PHP 8.4.29**. La instalación global de Windows y el portfolio local usan **Node.js 24.24.0 LTS** con **npm 11.21.3**.
- El portfolio local en el puerto `4173` abre CSV en el puerto `8012`. En Edge se verificó el enlace en español e inglés. Pasaron la compilación Angular y las siete pruebas enfocadas de Laravel, con 64 comprobaciones. Cubren acceso, roles, emisión, consulta, descarga, revocación, unicidad y manejo de PDF históricos. La demo pública de Sites usa datos ficticios. [Demo en Sites](https://demo-csv-juanjo-torres.skippinggerbil32.chatgpt.site/)
- La aplicación local usa SQLite y correo simulado (`MAIL_MAILER=array`). La revisión previa encontró un registro de verificación con su PDF privado correspondiente. La migración de ciclo de vida se aplicó a la instalación local y a una copia aislada. El informe de archivos dio cero incidencias en ambas. Los PDF nuevos van a `backend/storage/app/private/csv-private/`.

## Hito 1 · Base de datos e integridad

- [x] Mantener **SQLite** como base local y revisar el registro existente antes de migrar. Guardar una copia recuperable y conservar el código histórico.
- [x] Garantizar la unicidad del código y de la huella activa. Dos solicitudes concurrentes del mismo PDF en SQLite devuelven `201` y `422`, sin un archivo sobrante. Tras revocar se puede volver a emitir con un código nuevo.
- [x] Dejar de pedir identificación, nombre y apellidos en nuevas emisiones y usar el correo solo durante el envío del aviso. Conservar los datos históricos y acordar su retención antes del despliegue. Mantener las tablas auxiliares de Laravel.
- [ ] Aplazado por decisión del proyecto. Preparar **MySQL Community Server 8.4 LTS**, habilitar `pdo_mysql` y ejecutar las migraciones y pruebas de integración en una base `csv_dev` independiente. Comparar entre motores el tratamiento de los códigos históricos. [Instalador oficial de MySQL](https://dev.mysql.com/downloads/mysql/8.4.html?os=3)

**Verificación.** SQLite completa el flujo con datos ficticios. Dos emisiones simultáneas del mismo PDF dejan exactamente un código activo y un archivo válido. MySQL queda pendiente de la fase de integración.

## Hito 2 · Revocación y almacenamiento privado

- [x] Registrar quién emite y quién revoca, con sus fechas. Conservar la revocación y excluir códigos revocados de consulta, descarga y listado activo.
- [x] Mantener los PDF nuevos en el disco privado. Añadir `csv:files --migrate-legacy` y probar con un documento histórico ficticio que se conserva el código, se verifica la copia y se retira el original. Ejecutarlo en cada entorno con datos históricos antes de cerrar esa compatibilidad.
- [x] Añadir `csv:files` para detectar problemas por totales y `--retry` para reintentar el borrado de PDF revocados. Probar que el código deja de funcionar aunque falle el borrado.
- [x] Documentar copia y restauración conjunta. Ensayar la restauración de SQLite y los PDF en un entorno aislado y descargar el PDF que ya existía en la copia. [Procedimiento de mantenimiento](README.md#mantenimiento-de-pdf-y-copia-local)

**Criterio de aceptación.** Un fallo al borrar el PDF mantiene la revocación efectiva y deja trabajo recuperable. Los documentos históricos válidos siguen accesibles por la API y la restauración conserva la correspondencia entre registros y PDF.

## Hito 3 · Interfaz y revisión de rama

- [x] Revisar el prototipo de v0 con el agente de diseño y adaptar la interfaz Angular con panel de consulta claro, controles de mayor contraste y diálogo de revocación accesible.
- [x] Reorganizar Angular siguiendo la separación por vistas y servicios de Alquerieta y Maverick Template. `main.ts` arranca la aplicación, el componente raíz gestiona navegación y sesión, `CsvApiService` centraliza las peticiones y cada vista controla sus formularios y estados. Repetir en Edge el flujo tras el refactor a 1366 y 375 px.
- [x] Probar el recorrido local desde el portfolio y el flujo de emisión, descarga y revocación con SQLite, incluidos permisos, archivos inválidos, duplicados y códigos revocados.
- [x] Preparar para revisión la rama `feat/angular-laravel-local`, con la comprobación de datos históricos, las pruebas enfocadas y la verificación de exclusiones de Git. [PR en borrador](https://github.com/Tore319/Csv/pull/1)

## Antes de publicar la aplicación completa

- Decidir quién puede consultar y descargar PDF. Hoy un código válido permite descargar su documento sin iniciar sesión.
- Elegir el alojamiento del backend y el almacenamiento según el número de instancias. Acordar la retención de documentos y metadatos y el procedimiento de recuperación.
- Decidir si habrá avisos por correo real y qué transporte usar. La demo de Sites sigue siendo la referencia pública con datos ficticios.
