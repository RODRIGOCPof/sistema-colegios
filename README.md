# Sistema Escolar Multi-Tenant

Monorepo para un sistema escolar "monstruoso" preparado para **un colegio y muchos colegios** (multi-tenant con `colegio_id`).

## Estado actual

- ✅ **Fase 1:** esquema multi-colegio, catálogo de módulos + RBAC (82 módulos), login por subdominio, sesión con `colegio_id` y Panel de Módulos oscuro/claro (Tailwind CDN).
- ✅ **Fase 2:** Inscripción (alumnos + apoderados), Matrículas, generación automática de pensiones, estructuras académicas, conceptos de pago, cuentas/cobros y becas.
- ✅ **Fase 3:** asistencia QR en vivo (PHP/MySQL + Node.js/Socket.io), API firmada para lectores, panel de portería, carnéts y notificaciones HMAC al apoderado.
- ✅ **Fase 4:** usuarios, roles/RBAC editable, docentes, cursos y asignación, horarios, evaluaciones, notas (0-20), boletines y reportes PDF/CSV.
- ✅ **Fase 5:** portal del apoderado (solo sus hijos) y notificaciones WhatsApp (webhook firmado o WhatsApp Cloud API).
- ✅ **Fase 6:** recordatorios automáticos de morosidad (CLI/web con anti-spam) y panel de monitoreo en vivo.
- ✅ **Fase 7:** avisos diarios por fecha de vencimiento y comprobantes de pago PDF (individual y en lote).
- ✅ **Fase 8:** conciliación de pagos (duplicados, sobrepagos, estados) y reportes de cobranza (antigüedad y recaudación).
- ✅ **Fase 9:** gastos con comprobante, anulación auditada y caja chica con fondo, reposiciones y movimientos.
- ✅ **Fase 10:** presupuesto por partidas con aprobación y control de ejecución de gastos.
- ✅ **Fase 11:** facturación electrónica con series/correlativos, emisión desde pagos, firma verificable y PDF.
- ✅ **Fase 12:** reporte financiero consolidado (ingresos, egresos, presupuesto y facturación en PDF/CSV).

## Estructura

```
COLEGIOS-SISTEMA/
├── database/
│   ├── schema.sql                 # Esquema base + catálogo y datos demo
│   ├── migrations/                # 002 a 016: se aplican en orden (el instalador lo hace solo)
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
│   │   ├── Services/              # PensionService, AsistenciaService, NotifyService, Morosidad, Vencimiento, Comprobante, Conciliación, Gasto, Presupuesto, Facturación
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

## Fase 7: vencimientos y comprobantes PDF

**Avisos por vencimiento** (cuentas con fecha ya pasada y saldo pendiente)

```bash
# Simular
php core-php/bin/vencimientos.php --dry-run

# Envío real (1 aviso por apoderado/periodo cada 7 días)
php core-php/bin/vencimientos.php --dias=7

# Forzar reenvío / un solo colegio
php core-php/bin/vencimientos.php --colegio=1 --force
```

Cron diario recomendado (8:00):

```cron
0 8 * * * /usr/bin/php /var/www/html/COLEGIOS-SISTEMA/core-php/bin/vencimientos.php --dias=7 >> /var/log/colegios-vencimientos.log 2>&1
```

También se dispara desde `?r=vencimientos` (solo superadmin, director, secretaría y tesorería; CSRF obligatorio). Los avisos se guardan como `notificaciones.tipo = 'vencimiento'` y el anti-spam usa `recordatorio_envios.tipo`.

**Comprobantes de pago**

`?r=comprobantes` lista los pagos con filtros por periodo, fechas y método. Cada fila descarga su PDF (`?r=comprobantes/pdf&id=N`) y el botón «Descargar lote» genera un PDF con hasta 200 comprobantes, uno por página. El módulo reutiliza «Control de PDF» y está limitado a superadmin, director, secretaría y tesorería.

Migración: `database/migrations/012_fase7.sql` (agrega `vencimiento` al ENUM de notificaciones y el tipo a `recordatorio_envios`).

## Fase 8: conciliación y reportes de cobranza

**Conciliación de pagos**

`?r=conciliacion` detecta y muestra:

- Posibles pagos duplicados (misma cuenta, monto, método y día).
- Números de operación repetidos (incluso entre cuentas distintas).
- Sobrepagos (total pagado mayor al monto final).
- Cuentas cuyo estado no coincide con su saldo (pagadas con deuda o pendientes ya cubiertas).

Cada anomalía se puede marcar como revisada con una nota (`?r=conciliacion/revisar`, CSRF). La revisión queda registrada en `conciliacion_revisiones` con usuario y fecha; **no modifica ni elimina pagos**. Módulo 82, restringido a superadmin, director y tesorería.

**Reportes de cobranza**

Dentro de `?r=reportes` se agregaron:

- **Antigüedad de deuda**: saldo por alumno en tramos corriente, 1-30, 31-60, 61-90 y +90 días, con total por columna.
- **Recaudación por método**: operaciones, monto total y fechas primera/última por método, filtrable por periodo, método y rango de fechas.

Ambos exportan a PDF y CSV con los filtros existentes.

Migración: `database/migrations/013_fase8.sql` (tabla `conciliacion_revisiones` y módulo 82).

## Fase 9: gastos y caja chica

**Gastos**

`?r=gastos` registra egresos con periodo, categoría, descripción, proveedor, comprobante (tipo y número), monto, método de pago y fecha. Permite filtrar por periodo, estado, categoría y texto, y muestra el total registrado, comprobantes, anulados y el desglose por categoría.

Cada gasto puede cargarse a una caja chica: en ese caso se valida el saldo disponible y se crea automáticamente el movimiento de egreso dentro de una transacción. Si el saldo no alcanza, no se registra nada.

**Anulación auditada**

Anular un gasto (`?r=gastos/anular`, CSRF) exige motivo y no borra registros: marca el gasto como `anulado` con usuario y fecha. Si había salido de caja chica, se agrega un ingreso de reversión, conservando el egreso original para auditoría.

**Caja chica**

`?r=caja_chica` administra varias cajas por colegio con fondo inicial, responsable, estado y saldo calculado. Permite crear cajas, registrar ingresos/reposiciones y desactivar cajas. Los movimientos muestran fecha, tipo, descripción, usuario y monto. Al crear un colegio se genera «Caja Chica General» automáticamente.

Ambos módulos (49 y 50) están restringidos por RBAC y por rol a superadmin, director y tesorería.

Migración: `database/migrations/014_fase9.sql` (tablas `cajas_chicas`, `gastos`, `caja_chica_movimientos`, rutas y permisos).

## Fase 10: presupuesto por partidas

`?r=presupuesto` permite crear presupuestos por periodo, agregar partidas por categoría y aprobarlos. Mientras está en **borrador**, se pueden editar o eliminar partidas y el presupuesto; al **aprobarlo** queda bloqueado para cambios y empieza a controlar los gastos; al **cerrarlo** deja de controlarlos (cierre del periodo).

La ejecución se calcula en tiempo real sumando los gastos `registrado` de la misma categoría y periodo del colegio. Al registrar un gasto, `GastoService` valida la partida aprobada correspondiente con la fila bloqueada: si el monto supera lo disponible, no se registra el gasto. Anular un gasto libera automáticamente el monto ejecutado. Las categorías sin partida no se controlan y se listan como «Gastos del periodo sin partida».

La vista muestra monto aprobado, ejecutado, disponible, avance por partida y partidas excedidas. Módulo 52, limitado a superadmin, director y tesorería.

Migración: `database/migrations/015_fase10.sql` (tablas `presupuestos` y `presupuesto_partidas`, ruta y permisos).

## Fase 11: facturación electrónica

`?r=facturacion` emite boletas y facturas desde pagos registrados que aún no tienen comprobante. Incluye:

- **Series y correlativos** por colegio y tipo (`B001`, `F001` por defecto). Se pueden crear series nuevas y activar/desactivar las existentes. El correlativo se reserva con la fila bloqueada dentro de la transacción, por lo que no se duplica.
- **Emisión** con cliente (apoderado responsable de pago, o alumno), documento, fecha, moneda PEN y monto tomados del pago. Un pago solo puede facturarse una vez.
- **Firma HMAC-SHA256** sobre una representación canónica del comprobante, usando `INTERNAL_TOKEN`. El botón «Verificar» recalcula la firma y detecta cualquier modificación del comprobante. Anular no cambia la firma porque el estado no forma parte del payload.
- **Anulación auditada** con motivo, usuario y fecha; el correlativo **no** se reutiliza. Los comprobantes anulados siguen disponibles para consulta y PDF.
- **PDF** individual y filtros por tipo, estado, rango de fechas y texto.

El proveedor queda abstraido como `simulado` (`respuesta = SIMULADO-OK`), de modo que se puede sustituir por SUNAT u otro sin cambiar el modelo de datos. Módulo 51, restringido a superadmin, director y tesorería.

Migración: `database/migrations/016_fase11.sql` (tablas `facturacion_series` y `comprobantes_electronicos`, series iniciales, ruta y permisos).

## Fase 12: reporte financiero consolidado

`?r=reportes&tipo=consolidado` reúne en una sola tabla los cuatro flujos financieros del sistema:

- **Resumen:** ingresos cobrados (pagos), egresos registrados (gastos), resultado operativo y sus volúmenes de operaciones/comprobantes.
- **Presupuesto:** monto aprobado, ejecutado, disponible, avance y partidas excedidas del presupuesto aprobado del periodo.
- **Facturación:** montos y cantidades de comprobantes electrónicos emitidos y anulados.
- **Mensual:** saldo por mes con el desglose de ingresos y egresos.
- **Por categoría:** gasto ejecutado frente a partida aprobada y saldo disponible.

Acepta los filtros existentes de periodo y rango de fechas y exporta a PDF y CSV con el mismo botón que los demás reportes. No agrega tablas ni migraciones: solo consulta los módulos ya implementados.

## Seguridad

- `password_hash()` / `password_verify()`, PDO prepared statements, CSRF en todos los POST.
- Cookies `httponly` + `samesite=Lax`; filtro `colegio_id` en cada consulta.
- Morosidad y vencimientos están restringidos por rol además del módulo: docente no puede ver deudas globales.
- Conciliación y reportes de cobranza solo están disponibles para superadmin, director y tesorería; las revisiones se validan contra anomalías del mismo colegio.
- Gastos y caja chica validan periodo, caja y montos contra el colegio de la sesión; la anulación exige motivo y no elimina movimientos.
- Los presupuestos se validan por colegio y periodo; el control de ejecución bloquea la partida aprobada dentro de la transacción del gasto.
- La facturación reserva correlativos con bloqueo de fila, prohibe refacturar un pago, firma cada comprobante con HMAC y verifica la firma antes de darlo por válido.
- `install.php` se bloquea con `APP_INSTALLED=true`.
- Producción: `APP_DEBUG="false"`, `APP_SECURE_COOKIES="true"` con HTTPS.

## Roadmap

1. ✅ Fase 1 — cimientos, login, RBAC y panel.
2. ✅ Fase 2 — inscripción, matrícula y pensiones automáticas.
3. ✅ Fase 3 — asistencia QR en tiempo real (PHP + MySQL + Node.js/Socket.io) y notificaciones WhatsApp.
4. ✅ Fase 4 — administración, evaluaciones/notas/boletines y reportes PDF/CSV.
5. ✅ Fase 5 — portal del apoderado y notificaciones WhatsApp reales.
6. ✅ Fase 6 — recordatorios automáticos de morosidad y panel de monitoreo.
7. ✅ Fase 7 — avisos por vencimiento y comprobantes de pago PDF (individual y lote).
8. ✅ Fase 8 — conciliación de pagos y reportes de cobranza (antigüedad y recaudación).
9. ✅ Fase 9 — gastos, anulación auditada y caja chica (fondo, reposiciones y movimientos).
10. ✅ Fase 10 — presupuesto por partidas con aprobación y control de ejecución.
11. ✅ Fase 11 — facturación electrónica: series, firma verificable, anulación y PDF.
12. ✅ Fase 12 — reporte financiero consolidado con PDF/CSV.
13. ⏭️ Siguiente — integración con proveedor real (SUNAT/API) o cierre contable por periodo.
