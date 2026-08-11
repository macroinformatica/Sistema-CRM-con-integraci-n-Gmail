# Capa 2 — Importación y limpieza de contactos (Excel/CSV)

Construida sobre el esquema de la Capa 1. Cubre los requisitos #1 (importar),
#2 (limpiar/normalizar), #3 (detectar duplicados), #4 (validar estructura de
email) y #5 (registrar consentimiento).

## Qué se agregó

| Archivo | Rol |
|---|---|
| `app/Libraries/ContactImportService.php` | Motor de importación: lee el archivo, mapea columnas, limpia, valida, deduplica, guarda. |
| `app/Controllers/Admin/ContactImportController.php` | Sube el archivo, dispara el servicio, muestra reporte e historial. |
| `app/Views/admin/contacts/import_form.php` | Formulario de carga. |
| `app/Views/admin/contacts/import_index.php` | Historial de lotes importados. |
| `app/Views/admin/contacts/import_report.php` | Reporte de un lote: totales + detalle de filas con incidencia. |
| Rutas en `app/Config/Routes.php` | `contactos/importar`, `contactos/importar/nuevo`, `contactos/importar/subir`, `contactos/importar/reporte/{id}` (protegidas por el filtro `AuthCheck` ya existente). |
| Ítem de menú en `app/Views/layouts/admin.php` | "Contactos" en el sidebar. |

## Flujo

1. El usuario sube un `.xlsx`, `.xls` o `.csv` (máx. 10 MB) desde `contactos/importar/nuevo`.
2. Se crea una fila en `contact_import_batches` con estado `processing`.
3. `ContactImportService` lee el archivo con PhpSpreadsheet y reconoce columnas por nombre (tolerante a acentos, mayúsculas y orden — ver tabla de alias abajo). Solo **email** es obligatoria.
4. Por cada fila:
   - Vacía → se ignora (no cuenta como error).
   - Sin email o con formato inválido (`filter_var(..., FILTER_VALIDATE_EMAIL)`) → error `missing_required_field` / `invalid_email`, va a `contact_import_errors`.
   - Email repetido dentro del mismo archivo → error `duplicate_in_file`.
   - Email ya existente en la base → **no se crea un contacto nuevo**; se completan solo los campos que el contacto existente tenía vacíos (nunca se sobreescribe un dato ya cargado), se registra `duplicate_in_db` y un evento en `contact_activity_log`.
   - Email nuevo y válido → se inserta en `contacts` con `status = active`, `email_valid = true`, y el estado de consentimiento que traiga el archivo (o `unknown` si no hay columna de consentimiento).
5. Al terminar, se recorren los contactos recién importados y se busca coincidencia exacta de **apellido + empresa** contra el resto de la base; cada coincidencia se encola en `contact_duplicates` con `match_type = name_company_fuzzy` para que un humano decida fusionar o ignorar — **nada se fusiona automáticamente**.
6. El lote pasa a `completed` o `completed_with_errors`, y el usuario ve el reporte con conteos y el detalle fila por fila.

## Columnas reconocidas (alias)

| Campo | Alias aceptados |
|---|---|
| `email` *(obligatoria)* | email, correo, correo electrónico, e-mail, mail |
| `first_name` | nombre, nombres, first name |
| `last_name` | apellido, apellidos, last name |
| `phone` | teléfono, celular, phone, móvil |
| `company` | empresa, company, organización |
| `job_title` | cargo, puesto, job title, position |
| `country` | país, country |
| `consent` | consentimiento, consent, permiso, autorización — valores tipo sí/no |

Si el archivo trae una columna de consentimiento con un valor afirmativo
(sí/yes/x/otorgado) o negativo (no/revocado), se guarda `consent_status`,
`consent_source` (referencia al archivo importado) y `consent_date`. Si no
hay columna o el valor no se reconoce, queda `unknown` — nunca se asume
consentimiento por defecto.

## Qué NO hace esta capa (a propósito)

- No envía correos ni toca Gmail.
- No fusiona duplicados automáticamente — solo los encola para revisión.
- No asume `consent_status = granted` cuando no hay información: eso
  quedaría en manos del usuario, evitando enviar campañas a quien no dio
  permiso explícito.

## Siguiente paso (Capa 3)

Con contactos ya limpios e importados, la Capa 3 construye:
- Alta/edición de campañas (`campaigns`).
- Selector de contactos por filtro (estado, consentimiento, etiquetas) para
  poblar `campaign_contacts`, excluyendo automáticamente los que estén en
  `suppression_list` o sin consentimiento si la campaña lo requiere.

Avísame cuando quieras que continúe.
