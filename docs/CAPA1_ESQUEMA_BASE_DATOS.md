# Capa 1 — Esquema de base de datos (MySQL)

Esta capa es la fundación del sistema: define **dónde vive cada dato** antes de
construir importación, campañas o el conector de Gmail. MySQL es la única
fuente de verdad (requisito #16) — Gmail nunca almacena estado del negocio,
solo se usa como canal de envío en capas posteriores.

> Nota: las restricciones `CHECK` que usan las migraciones requieren
> **MySQL 8.0.16 o superior** (o MariaDB 10.2+ con `CHECK` habilitado). Si usas
> una versión más antigua, esas líneas `ALTER TABLE ... ADD CONSTRAINT CHECK`
> se ignorarán silenciosamente en MySQL <8.0.16 — avísame si es tu caso y las
> cambio por validación solo a nivel de aplicación (Model).

## Qué se agregó en esta entrega

- `app/Config/Database.php` y `.env` → conexión por defecto configurada para `MySQLi` (puerto 3306, utf8mb4).
- 12 migraciones nuevas en `app/Database/Migrations/2026-01-10-*`.
- 13 modelos nuevos en `app/Models/`.
- Este documento.

## Cómo aplicar las migraciones

```bash
# 1. Crear la base de datos en MySQL
mysql -u root -p -e "CREATE DATABASE gestion_contactos CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;"

# 2. Configurar credenciales reales en .env (database.default.*)

# 3. Generar la clave de cifrado (se usará en la Capa 4 para los tokens OAuth de Gmail)
php spark key:generate

# 4. Ejecutar las migraciones
php spark migrate
```

## Mapa de tablas

### Núcleo de contactos
| Tabla | Propósito |
|---|---|
| `contacts` | Tabla central del CRM. Un registro por persona: datos de contacto, estado (`active/unsubscribed/bounced/invalid/suppressed`), estado de **consentimiento** explícito, hash de deduplicación, campos personalizados en JSONB. Soft-delete. |
| `contact_import_batches` | Un registro por cada archivo Excel/CSV importado: totales, válidos, inválidos, duplicados, estado del proceso. |
| `contact_import_errors` | Detalle fila por fila de lo que falló en una importación (email inválido, campo faltante, duplicado en el propio archivo, etc.), para que el usuario pueda corregir el Excel original. |
| `contact_duplicates` | Cola de revisión de posibles duplicados (email exacto / teléfono / nombre+empresa aproximado). No se fusiona nada automáticamente — un humano decide `merged` o `ignored`. |
| `tags` / `contact_tags` | Etiquetas simples para segmentar contactos al armar campañas. |

### Cumplimiento y control de envío
| Tabla | Propósito |
|---|---|
| `suppression_list` | Lista de supresión global (requisito #13). Cualquier email aquí **nunca** debe recibir un envío, sin importar en qué campaña o contacto aparezca. Es independiente de `contacts.status` a propósito: es una segunda barrera que el motor de envío debe consultar siempre. |
| `gmail_accounts` | Cuentas Gmail conectadas por OAuth 2.0. Solo tokens (cifrados a nivel de aplicación), **nunca contraseñas**. Incluye cuota diaria propia (`daily_send_quota`) para que la app se autolimite, no para evadir límites de Google. |

### Campañas y envíos
| Tabla | Propósito |
|---|---|
| `campaigns` | Definición de una campaña: plantilla de asunto/cuerpo, cuenta Gmail remitente, si requiere consentimiento, límite de envíos por hora, estado. |
| `campaign_contacts` | Asociación contacto↔campaña con estado individual (`pending/queued/sent/failed/skipped_suppressed/skipped_no_consent/skipped_invalid_email/bounced/replied/unsubscribed`). Los "skips" quedan registrados explícitamente, nunca se omiten en silencio. |
| `email_sends` | Un registro por cada intento real de envío vía Gmail API: `gmail_message_id`, `gmail_thread_id`, éxito/error. |
| `email_events` | Eventos detectados sobre un envío: rebote duro/blando, respuesta, queja, click en "darse de baja". Guarda el payload original en `raw_data` para auditoría. |
| `contact_activity_log` | Línea de tiempo completa por contacto (requisito #14): creado, importado, consentimiento otorgado/revocado, agregado a campaña, enviado, rebotado, respondido, suprimido, fusionado, nota manual. |

## Decisiones de diseño relevantes

- **Email normalizado siempre en minúsculas** antes de insertar/actualizar (`ContactModel::normalizeEmail`), para que el `UNIQUE` y la detección de duplicados sean confiables (MySQL con `utf8mb4_general_ci` ya compara sin distinguir mayúsculas/minúsculas, pero se normaliza igual para que sea explícito y portable).
- **`dedupe_hash`** (SHA-256 del email normalizado) se recalcula automáticamente en cada guardado, para que la Capa 2 (importación) pueda comparar duplicados sin tener que normalizar en cada consulta.
- **Restricciones `CHECK`** (vía `$this->db->query()` tras `createTable`, soportadas desde MySQL 8.0.16) en vez de `ENUM`, para poder ampliar los valores permitidos sin reescribir la definición de columna, y para que los estados (`status`, `consent_status`, etc.) no puedan tener valores inválidos a nivel de base de datos, no solo de aplicación.
- **`JSON`** para `custom_fields`, `raw_data` y `metadata`: permite flexibilidad (campos personalizados por cliente, payloads de Gmail) sin romper el esquema relacional del resto.
- **Nunca se guarda contraseña de Gmail**: `gmail_accounts` solo tiene columnas `*_encrypted` para los tokens OAuth 2.0, que se cifrarán a nivel de aplicación en la Capa 4 usando el servicio de `Encryption` de CodeIgniter y `encryption.key`.
- **Doble barrera anti-envío indebido**: antes de enviar, el motor (Capa 4) deberá comprobar tanto `contacts.status`/`consent_status` como `suppression_list` — dos tablas independientes, para que un fallo en una no permita saltarse la otra.

## Siguiente paso (Capa 2)

Con este esquema ya se puede construir la importación de Excel/CSV
(`phpoffice/phpspreadsheet`, ya está en `composer.json`), que:
1. Crea un `contact_import_batches`.
2. Valida estructura de email por fila (`ContactModel::isStructurallyValidEmail`).
3. Detecta duplicados contra `dedupe_hash` existente y entre filas del mismo archivo.
4. Inserta contactos válidos, registra errores en `contact_import_errors`.
5. Escribe un evento `imported` en `contact_activity_log` por cada contacto nuevo.

Avísame cuando quieras que continúe con la Capa 2.
