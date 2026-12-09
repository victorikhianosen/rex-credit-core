require('dotenv').config();

const express    = require('express');
const http       = require('http');
const { Server } = require('socket.io');
const jwt        = require('jsonwebtoken');
const axios      = require('axios');

const app    = express();
const server = http.createServer(app);

app.use(express.json());

// ─── Config ──────────────────────────────────────────────────────────────────

const PORT              = process.env.PORT || 3001;
const SOCKET_JWT_SECRET = process.env.SOCKET_JWT_SECRET;
const SOCKET_SECRET     = process.env.SOCKET_SECRET;

if (!SOCKET_JWT_SECRET || !SOCKET_SECRET) {
  console.error('ERROR: SOCKET_JWT_SECRET and SOCKET_SECRET must be set in .env');
  if (!SOCKET_JWT_SECRET) console.error('  - SOCKET_JWT_SECRET: shared secret used to verify borrower JWTs');
  if (!SOCKET_SECRET)     console.error('  - SOCKET_SECRET: shared secret for Laravel → Node internal HTTP calls');
  process.exit(1);
}

// ─── Socket.io setup ─────────────────────────────────────────────────────────

const io = new Server(server, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST'],
  },
});

/**
 * Auth middleware — two modes:
 *
 *   Mode A (borrowers / mobile app / admin bot tester):
 *     Client provides auth.token (borrower JWT). Verified here; borrowerId stored on socket.
 *
 *   Mode B (admin browser / POS terminal / staff tools):
 *     No JWT. Connection allowed through. Client emits 'subscribe' after connect to join a named room.
 */
io.use((socket, next) => {
  const token = socket.handshake.auth?.token;

  if (!token) {
    return next(); // Mode B — unauthenticated, handled via subscribe event
  }

  try {
    const payload    = jwt.verify(token, SOCKET_JWT_SECRET);
    const borrowerId = payload.sub;

    if (!borrowerId) {
      return next(new Error('Invalid token: missing sub.'));
    }

    socket.borrowerId = String(borrowerId);
    socket.sessionId  = `app:${borrowerId}`;
    console.log(`[auth] verified borrower=${borrowerId}`);
    return next();
  } catch (err) {
    console.error(`[auth] jwt.verify failed: ${err.name} — ${err.message}`);
    return next(new Error('Invalid or expired token.'));
  }
});

// ─── Connection handler ───────────────────────────────────────────────────────

io.on('connection', (socket) => {

  // ── Mode A: JWT-authenticated borrower ─────────────────────────────────────
  if (socket.borrowerId) {
    const { borrowerId, sessionId } = socket;
    console.log(`[connect:borrower] borrower=${borrowerId} socket=${socket.id}`);

    socket.join(sessionId);

    socket.on('message', (data, ack) => {
      const laravelUrl = `${process.env.LARAVEL_APP_URL || 'http://127.0.0.1:8000'}/api/bot/message`;

      axios.post(laravelUrl, {
        borrower_id:  borrowerId,
        message_type: data.message_type || 'text',
        text:         data.text         || null,
        media_url:    data.media_url    || null,
      }, {
        headers: {
          'X-Socket-Secret': SOCKET_SECRET,
          'Content-Type':    'application/json',
          'X-Company-ID':    data.company_id || socket.handshake.auth?.company_id || '1',
        },
      })
      .then(res => {
        if (ack) ack({ ok: true, message_id: res.data?.data?.message_id });
      })
      .catch(err => {
        console.error(`[message] Laravel error for borrower=${borrowerId}:`, err.message);
        if (ack) ack({ ok: false, error: 'Message delivery failed.' });
        socket.emit('error', { message: 'Failed to process your message. Please try again.' });
      });
    });

    socket.on('disconnect', (reason) => {
      console.log(`[disconnect:borrower] borrower=${borrowerId} reason=${reason}`);
    });

    return;
  }

  // ── Mode B: channel-subscribe client (admin, POS terminal, etc.) ───────────
  console.log(`[connect:channel] socket=${socket.id}`);

  socket.on('subscribe', ({ channel } = {}) => {
    if (!channel || typeof channel !== 'string') return;
    socket.join(channel);
    console.log(`[subscribe] socket=${socket.id} joined channel=${channel}`);
  });

  socket.on('disconnect', (reason) => {
    console.log(`[disconnect:channel] socket=${socket.id} reason=${reason}`);
  });
});

// ─── Internal: single emit endpoint (Laravel → Node) ─────────────────────────
//
// Replaces /internal/reply, /internal/wallet, and the old bridge /emit.
// POST body: { room: "app:123", event: "reply", data: {...} }

app.post('/internal/emit', (req, res) => {
  if (req.headers['x-socket-secret'] !== SOCKET_SECRET) {
    return res.status(401).json({ message: 'Unauthorized' });
  }

  const { room, event, data } = req.body;

  if (!room || !event) {
    return res.status(422).json({ message: 'room and event are required.' });
  }

  io.to(room).emit(event, {
    ...(data || {}),
    timestamp: new Date().toISOString(),
  });

  console.log(`[emit] room=${room} event=${event}`);
  res.json({ ok: true });
});

// ─── Health check ─────────────────────────────────────────────────────────────

app.get('/health', (_req, res) => res.json({ ok: true, ts: new Date().toISOString() }));

// ─── Start ────────────────────────────────────────────────────────────────────

server.listen(PORT, () => {
  console.log(`Rex unified socket server running on port ${PORT}`);
});
