/**
 * Microservicio de tiempo real — Fase 3.
 *
 * Seguridad:
 *  - El secreto INTERNAL_TOKEN nunca viaja por la red: solo se envía una firma HMAC-SHA256.
 *  - Anti-replay: timestamp con ventana de 60 s.
 *  - Rate limit por IP en /internal/event.
 *  - Los clientes Socket.io se autentican con un token firmado por PHP (expira en 1 h).
 *  - El microservicio NO tiene credenciales de MySQL: PHP es el único que escribe en la BD.
 */
import express from 'express';
import { createServer } from 'node:http';
import { Server } from 'socket.io';
import { createHmac, timingSafeEqual } from 'node:crypto';
import fs from 'node:fs';
import path from 'node:path';

const PORT = Number(process.env.PORT || 3001);
const SECRET = process.env.INTERNAL_TOKEN || '';
const WEBHOOK = process.env.WHATSAPP_WEBHOOK_URL || '';
const WA_PROVIDER = String(process.env.WHATSAPP_PROVIDER || 'webhook').toLowerCase();
const WA_GRAPH_URL = String(process.env.WHATSAPP_GRAPH_URL || 'https://graph.facebook.com/v21.0').replace(/\/$/, '');
const WA_TOKEN = process.env.WHATSAPP_TOKEN || '';
const WA_PHONE_ID = process.env.WHATSAPP_PHONE_NUMBER_ID || '';
const WA_TEMPLATE = process.env.WHATSAPP_TEMPLATE || '';
const LOG_DIR = path.resolve(process.env.NODE_LOG_DIR || './logs');
const CORS_ORIGIN = process.env.CORS_ORIGIN
  ? process.env.CORS_ORIGIN.split(',').map((s) => s.trim()).filter(Boolean)
  : '*';

if (!SECRET) {
  console.error('[fatal] INTERNAL_TOKEN no configurado en .env');
  process.exit(1);
}
fs.mkdirSync(LOG_DIR, { recursive: true });

const app = express();
const httpServer = createServer(app);
const io = new Server(httpServer, {
  maxHttpBufferSize: 1e5,
  cors: {
    origin: CORS_ORIGIN,
    methods: ['GET', 'POST'],
  },
});

function sign(data) {
  return createHmac('sha256', SECRET).update(data).digest('hex');
}

function safeEqualHex(a = '', b = '') {
  const left = Buffer.from(String(a));
  const right = Buffer.from(String(b));
  return left.length === 64 && right.length === 64 && timingSafeEqual(left, right);
}

function timestampOk(ts) {
  if (!/^\d{10}$/.test(String(ts))) return false;
  return Math.abs(Math.floor(Date.now() / 1000) - Number(ts)) <= 60;
}

function log(line) {
  const entry = `${new Date().toISOString()} ${line}\n`;
  fs.appendFile(path.join(LOG_DIR, 'eventos.log'), entry, () => {});
  console.log(entry.trim());
}

/* ---------------- Rate limit simple (por IP) ---------------- */
const hits = new Map();
function rateLimited(ip) {
  const now = Date.now();
  const entry = hits.get(ip) || { count: 0, reset: now + 60000 };
  if (now > entry.reset) {
    entry.count = 0;
    entry.reset = now + 60000;
  }
  entry.count += 1;
  hits.set(ip, entry);
  if (hits.size > 5000) {
    for (const [key, value] of hits) if (now > value.reset) hits.delete(key);
  }
  return entry.count > 60;
}

/* ---------------- HTTP ---------------- */
app.get('/health', (_req, res) => {
  res.json({ ok: true, service: 'realtime-node', clients: io.engine.clientsCount });
});

app.post('/internal/event', express.raw({ type: '*/*', limit: '32kb' }), (req, res) => {
  const ip = req.ip || req.socket.remoteAddress || 'unknown';
  if (rateLimited(ip)) {
    log(`rate_limit ip=${ip}`);
    return res.status(429).json({ ok: false, error: 'Demasiadas peticiones' });
  }

  const ts = req.get('X-Timestamp') || '';
  const signature = req.get('X-Signature') || '';
  const raw = Buffer.isBuffer(req.body) ? req.body.toString('utf8') : '';

  if (!timestampOk(ts) || !safeEqualHex(signature, sign(`${ts}.${raw}`))) {
    log(`firma_rechazada ip=${ip}`);
    return res.status(401).json({ ok: false, error: 'Firma inválida o expirada' });
  }

  let payload;
  try {
    payload = JSON.parse(raw);
  } catch {
    return res.status(400).json({ ok: false, error: 'JSON inválido' });
  }

  const colegioId = Number(payload.colegio_id);
  const data = payload.data || {};
  if (!Number.isInteger(colegioId) || colegioId <= 0) {
    return res.status(400).json({ ok: false, error: 'colegio_id inválido' });
  }

  const event = payload.event || 'asistencia:nueva';
  io.to(`colegio:${colegioId}`).emit(event, { data, at: new Date().toISOString() });
  log(`evento=${event} colegio=${colegioId} alumno="${data.alumno || ''}" estado=${data.estado || ''} origen=${data.origen || ''}`);

  if (event === 'asistencia:nueva') {
    notifyApoderado(colegioId, data);
  } else if (event === 'notificacion:whatsapp') {
    sendWhatsapp(colegioId, data.telefono || data.apoderado?.telefono, data.mensaje || data.titulo || '', data);
  }

  res.json({ ok: true, delivered: true });
});

/* ---------------- Notificaciones WhatsApp ---------------- */
function notifyApoderado(colegioId, data) {
  if (!data.apoderado?.telefono) return;
  const mensaje = `*${data.estado === 'tardanza' ? '⚠️ Tardanza' : '✅ Ingreso'}* — ${data.alumno}\n`
    + `Curso: ${data.curso || '-'}\nHora: ${String(data.hora || '').substring(0, 5)}\n`
    + `Registrado por: ${data.origen === 'lector' ? 'lector QR' : 'portería web'}`;
  sendWhatsapp(colegioId, data.apoderado.telefono, mensaje, data);
}

/**
 * Proveedores soportados:
 *  - meta: WhatsApp Cloud API (Graph). Requiere WHATSAPP_TOKEN y WHATSAPP_PHONE_NUMBER_ID.
 *  - webhook: gateway propio, con petición firmada HMAC (valor por defecto).
 */
function sendWhatsapp(colegioId, to, mensaje, extra = {}) {
  if (!to || !mensaje) {
    log(`whatsapp omitido colegio=${colegioId} (sin destinatario o mensaje)`);
    return;
  }

  let url;
  let body;
  let headers;

  if (WA_PROVIDER === 'meta') {
    if (!WA_TOKEN || !WA_PHONE_ID) {
      log('whatsapp error: faltan WHATSAPP_TOKEN / WHATSAPP_PHONE_NUMBER_ID');
      return;
    }
    url = `${WA_GRAPH_URL}/${WA_PHONE_ID}/messages`;
    body = JSON.stringify(WA_TEMPLATE
      ? {
          messaging_product: 'whatsapp', to, type: 'template',
          template: {
            name: WA_TEMPLATE, language: { code: 'es' },
            components: [{ type: 'body', parameters: [
              { type: 'text', text: mensaje }, { type: 'text', text: String(extra.alumno || '') },
            ] }],
          },
        }
      : { messaging_product: 'whatsapp', to, type: 'text', text: { body: mensaje } });
    headers = { Authorization: `Bearer ${WA_TOKEN}`, 'Content-Type': 'application/json' };
  } else {
    if (!WEBHOOK) {
      log('whatsapp omitido: WHATSAPP_WEBHOOK_URL vacío');
      return;
    }
    url = WEBHOOK;
    body = JSON.stringify({
      to, mensaje, colegio_id: colegioId,
      alumno: extra.alumno || '', tipo: extra.tipo || '',
    });
    const ts = String(Math.floor(Date.now() / 1000));
    headers = { 'Content-Type': 'application/json', 'X-Timestamp': ts, 'X-Signature': sign(`${ts}.${body}`) };
  }

  fetch(url, { method: 'POST', headers, body, signal: AbortSignal.timeout(3000) })
    .then((res) => log(`whatsapp ${WA_PROVIDER} enviado a=${to} status=${res.status}`))
    .catch((err) => log(`whatsapp error a=${to} msg=${err.message}`));
}

/* ---------------- Socket.io autenticado ---------------- */
io.use((socket, next) => {
  const auth = socket.handshake.auth || {};
  const colegioId = Number(auth.colegio_id);
  const token = String(auth.token || '');
  const parts = token.split('.');

  if (!Number.isInteger(colegioId) || parts.length !== 2) {
    return next(new Error('no autorizado'));
  }
  if (!safeEqualHex(parts[1], sign(parts[0]))) {
    return next(new Error('firma inválida'));
  }

  try {
    const payload = JSON.parse(Buffer.from(parts[0], 'base64url').toString('utf8'));
    if (payload.c !== colegioId || Number(payload.e) < Math.floor(Date.now() / 1000)) {
      return next(new Error('token expirado'));
    }
    socket.data.colegioId = colegioId;
    next();
  } catch {
    next(new Error('token malformado'));
  }
});

io.on('connection', (socket) => {
  const colegioId = socket.data.colegioId;
  socket.join(`colegio:${colegioId}`);
  log(`socket conectado id=${socket.id} colegio=${colegioId}`);
  socket.on('disconnect', () => log(`socket desconectado id=${socket.id}`));
});

httpServer.listen(PORT, () => {
  console.log(`[realtime-node] escuchando en http://localhost:${PORT}`);
});
