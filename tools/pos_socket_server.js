const express = require('express');
const http = require('http');
const { Server } = require('socket.io');

const PORT = process.env.POS_SOCKET_SERVER_PORT || 3001;
const BRIDGE_TOKEN = process.env.POS_SOCKET_BRIDGE_TOKEN || '';

const app = express();
app.use(express.json());

const server = http.createServer(app);
const io = new Server(server, {
  cors: {
    origin: '*',
    methods: ['GET', 'POST'],
  },
});

io.on('connection', (socket) => {
  socket.on('subscribe', (payload) => {
    const channel = payload && payload.channel ? String(payload.channel) : null;
    if (!channel) {
      return;
    }
    socket.join(channel);
  });
});

app.post('/emit', (req, res) => {
  if (BRIDGE_TOKEN && req.header('X-Bridge-Token') !== BRIDGE_TOKEN) {
    return res.status(401).json({ status: 'error', message: 'Unauthorized' });
  }

  const channel = req.body.channel;
  const event = req.body.event;
  const data = req.body.data;

  if (!channel || !event) {
    return res.status(400).json({ status: 'error', message: 'channel and event are required' });
  }

  io.to(channel).emit(event, data || {});
  return res.json({ status: 'ok' });
});

server.listen(PORT, () => {
  console.log(`POS socket server listening on ${PORT}`);
});
