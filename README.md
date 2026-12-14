# Sistema Escolar Multi-Tenant

Monorepo para un sistema escolar "monstruoso" preparado para **un colegio y muchos colegios** (multi-tenant con `colegio_id`).

## Estado actual

- ✅ **Fase 1:** esquema multi-colegio, 80 módulos + RBAC, login por subdominio, sesión con `colegio_id` y Panel de Módulos oscuro/claro (Tailwind CDN).
- ✅ **Fase 2:** Inscripción (alumnos + apoderados), Matrículas, generación automática de pensiones, estructuras académicas, conceptos de pago, cuentas/cobros y becas.
- ✅ **Fase 3:** asistencia QR en vivo (PHP/MySQL + Node.js/Socket.io), API firmada para lectores, panel de portería, carnéts y notificaciones HMAC al apoderado.
- ✅ **Fase 4:** usuarios, roles/RBAC editable, docentes, cursos y asignación, horarios, evaluaciones, notas (0-20), boletines y reportes PDF/CSV.
- ✅ **Fase 5:** portal del apoderado (solo sus hijos) y notificaciones WhatsApp (webhook firmado o WhatsApp Cloud API).
- ✅ **Fase 6:** recordatorios automáticos de morosidad (CLI/web con anti-spam) y panel de monitoreo en vivo.

## Estructura

```
COLEGIOS-SISTEMA/
├── database/
│   ├── schema.sql                 # Esquema base + catálogo y datos demo
│   ├── migrations/                # 002 a 009: se aplican en orden (el instalador lo hace solo)
│   └── examples/lector_qr.php     # Ejemplo de petición firmada HMAC
├── core-php/
│   ├── config/{config.php,database.php,.env}
│   ├── public/
│   │   ├── index.php              # Front controller (?r=ruta)
│   │   ├── install.php            # Instalador (se desactiva solo)
│   │   └── assets/{css,js}/
│   ├── app/
│   │   ├── Controllers/           # Auth, Dashboard, Inscripción, Matrícula, Académico, Conceptos, Cuentas, Becas
│   │   ├── Models/                # Consultas PDO preparadas, filtradas por colegio_id
│   │   ├── Services/              # PensionService, AsistenciaService, NotifyService
│   │   ├── Middlewares/           # AuthMiddleware, RbacMiddleware
│   │   ├── Core/                  # Router, Controller, Session, Auth, Validator, Signature, helpers
│   │   └── Views/                 # Vistas por módulo + partials/alerts.php
│   └── storage/
└── realtime-node/
    ├── package.json
    ├── .env.example               # Mismo INTERNAL_TOKEN que core-php/config/.env
    └── src/server.js              # Express + Socket.io + HMAC + rate limit + webhook
```

## Instalación rápida

1. Apunta el docroot a `core-php/public/` (o abre `http://localhost/COLEGIOS-SISTEMA/core-php/public/install.php`).
2. Completa el instalador: BD, colegio, subdominio y administrador.
3. Entra con `demo` / `admin@demo.local` / `admin123` (o las credenciales elegidas).

Si **ya instalaste la Fase 1**, aplica la migración antes de usar la Fase 2:

```bash
mysql -u root -p sistema_escolar < database/migrations/002_fase2.sql
```

### Instalación por terminal

```bash
mysql -u root -p -e "CREATE DATABASE sistema_escolar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p sistema_escolar < database/schema.sql
cp core-php/.env.example core-php/config/.env
# edita DB_* y APP_URL y pon APP_INSTALLED="true"
```

## Flujo de la Fase 2

1. **Estructura académica** (`?r=academico`): periodos, niveles y grados/secciones con vacantes.
2. **Conceptos de pago** (`?r=conceptos`): matrícula, pensión mensual, etc. por periodo.
3. **Inscripción** (`?r=inscripcion`): alumno + apoderado; genera `codigo_carnet` único para el futuro QR.
4. **Matrícula** (`?r=matriculas/create`): alumno, periodo, sección y condición. Con «Generar pensiones» activo se crean automáticamente las cuentas.
5. **Becas** (`?r=becas`): porcentaje o monto fijo, asignadas por alumno y periodo; se descuentan al generar.
6. **Cuentas y cobros** (`?r=cuentas`): estado pendiente/parcial/pagado y registro de pagos (efectivo, Yape/Plin, transferencia, tarjeta).

La generación es **idempotente**: nunca duplica una cuenta si el concepto ya tiene una para esa matrícula. El botón «Generar pensiones» del listado procesa todas las matrículas vigentes del periodo.

## Fase 3: asistencia QR en tiempo real

**Arquitectura (segura por diseño):**

```
Lector QR / teclado → PHP (PDO + MySQL) → HTTP interno firmado → Node.js (Socket.io) → Panel de portería
                                                              └→ Webhook WhatsApp firmado → apoderado
```

- Node **no tiene credenciales de MySQL**: PHP es el único que escribe en la BD.
- El secreto `INTERNAL_TOKEN` **nunca viaja por la red**: solo HMAC-SHA256 + timestamp (ventana de 60 s).
- Los navegadores reciben un **token de socket firmado y temporal** (1 h), nunca el secreto.
- Rate limit de 60 eventos/minuto por IP en `/internal/event`.
- Doble control de duplicados: `UNIQUE(matricula_id, fecha)` + comprobación previa.

**Puesta en marcha del microservicio:**

```bash
cd realtime-node
npm install
cp .env.example .env
# IMPORTANTE: INTERNAL_TOKEN debe ser idÉNTICO al de core-php/config/.env
npm start
```

El panel en vivo está en `?r=asistencia/porteria`; el generador de QR en `?r=asistencia/carnets` y las reglas de puntualidad en `?r=asistencia/config`.

**Lector externo:** usa `database/examples/lector_qr.php` como referencia. Cada petición lleva `X-Api-Token`, `X-Timestamp` y `X-Signature = HMAC_SHA256(timestamp + "." + body, api_token)`. El token del colegio se ve en `?r=asistencia/config`.

Si vienes de la Fase 2: `mysql -u root -p sistema_escolar < database/migrations/003_fase3.sql`.

## Roles

`rol_modulo` controla las tarjetas visibles y el acceso a cada ruta (`RbacMiddleware`):

| Rol | Acceso Fase 2 |
|---|---|
| superadmin | todo |
| director | académico, matrículas, inscripción, pagos y becas |
| secretaria | inscripción, matrículas, pagos |
| tesoreria | pagos, reportes, becas |
| docente | evaluaciones, notas, boletines y asistencia (solo su carga académica) |
| apoderado | solo portal/avisos |

Para dar acceso a un módulo, usa `?r=roles` (Roles y Permisos) o edita `rol_modulo`.

## Fase 4: administración, notas y reportes

- `?r=usuarios` / `?r=roles`: cuentas por colegio y matriz de permisos por módulo.
- `?r=docentes` / `?r=cursos` / `?r=cursos/asignacion`: carga académica por sección y periodo.
- `?r=horarios`: programación de clases.
- `?r=evaluaciones`: evaluaciones ponderadas por curso y bimestre (I-IV).
- `?r=notas`: matriz alumno × evaluación en escala 0-20; solo se pueden calificar matrículas de la propia sección.
- `?r=boletines`: consolidado por alumno con promedios por bimestre, logro literal (AD/A/B/C) y asistencia.
- `?r=reportes`: 10 reportes (financiero, morosidad, asistencia, ocupación, matrículas, pensiones, alumnos, ingresos…) con **PDF** y **CSV**.

La instalación nueva aplica `schema.sql` y todas las migraciones automáticamente. Si vienes de una versión anterior, aplica `database/migrations/*.sql` que falten en orden.

## Fase 5: portal del apoderado y WhatsApp

- Durante la inscripción se puede marcar **«Dar acceso al portal»**: se crea un usuario `apoderado` con su correo y contraseña, vinculado al `apoderado_id`.
- Login normal (`subdominio + correo + contraseña`); la sesión guarda `auth_apoderado_id`.
- `?r=portal`, `?r=portal/pagos`, `?r=portal/asistencia`, `?r=portal/notas`, `?r=portal/perfil`: **todas las consultas filtran por el vínculo real alumno-apoderado**. Un `alumno_id` ajeno es ignorado.
- `?r=notificaciones`: envío de avisos e historial. El aviso se registra en `notificaciones` y se envía al Node con evento firmado `notificacion:whatsapp`.
- Proveedores en `realtime-node/.env`:
  - `WHATSAPP_PROVIDER=webhook` → gateway propio con HMAC-SHA256 (`X-Timestamp` + `X-Signature`).
  - `WHATSAPP_PROVIDER=meta` → WhatsApp Cloud API (Graph): `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_NUMBER_ID` y `WHATSAPP_TEMPLATE` opcional.

Migración: `database/migrations/010_fase5.sql` (el instalador la aplica sola).

## Fase 6: recordatorios y monitoreo

**Recordatorios de morosidad**

```bash
# Simular sin escribir nada
php core-php/bin/recordatorios.php --dry-run

# Envío real (máximo 1 aviso por apoderado/periodo cada 7 días)
php core-php/bin/recordatorios.php --dias=7

# Forzar reenvío / un solo colegio
php core-php/bin/recordatorios.php --colegio=1 --force
```

Cron recomendado (lunes a las 8:00):

```cron
0 8 * * 1 /usr/bin/php /var/www/html/COLEGIOS-SISTEMA/core-php/bin/recordatorios.php --dias=7 >> /var/log/colegios-recordatorios.log 2>&1
```

También hay un disparo manual en `?r=morosidad` (RBAC + CSRF). El anti-spam vive en `recordatorio_envios`.

**Monitoreo**

`?r=monitoreo` muestra estado de MySQL y del Node, métricas del colegio, actividad reciente y eventos Socket.io en vivo. El endpoint `?r=monitoreo/health` devuelve JSON para sondeo (cada 15 s desde el navegador).

Migración: `database/migrations/011_fase6.sql` (agrega el módulo 81 «Monitoreo» y sus permisos).

## Seguridad

- `password_hash()` / `password_verify()`, PDO prepared statements, CSRF en todos los POST.
- Cookies `httponly` + `samesite=Lax`; filtro `colegio_id` en cada consulta.
- `install.php` se bloquea con `APP_INSTALLED=true`.
- Producción: `APP_DEBUG="false"`, `APP_SECURE_COOKIES="true"` con HTTPS.

## Roadmap

1. ✅ Fase 1 — cimientos, login, RBAC y panel.
2. ✅ Fase 2 — inscripción, matrícula y pensiones automáticas.
3. ✅ Fase 3 — asistencia QR en tiempo real (PHP + MySQL + Node.js/Socket.io) y notificaciones WhatsApp.
4. ✅ Fase 4 — administración, evaluaciones/notas/boletines y reportes PDF/CSV.
5. ✅ Fase 5 — portal del apoderado y notificaciones WhatsApp reales.
6. ✅ Fase 6 — recordatorios automáticos de morosidad y panel de monitoreo.
7. ⏭️ Siguiente — recordatorios por vencimiento (diario), exportación masiva y pulido de UX.
