# POS Socket Server

This Node service hosts a Socket.IO server for POS terminals and exposes an HTTP `/emit` endpoint for Laravel to publish events.

## Install

```bash
npm install express socket.io
```

## Run

```bash
POS_SOCKET_SERVER_PORT=3001 POS_SOCKET_BRIDGE_TOKEN=yourtoken node tools/pos_socket_server.js
```

## Terminal subscription (POS)

```dart
socket.onConnect((_) {
  socket.emit('subscribe', {'channel': 'rexmfb-channel'});
});

socket.on('inward-notification', (data) async {});
socket.on('invoice-notification', (data) async {});
```

## Laravel -> Socket server
Laravel calls the HTTP endpoint:

`POST http://localhost:3001/emit`

Payload:
```json
{
  "channel": "rexmfb-channel",
  "event": "inward-notification",
  "data": {"...": "..."}
}
```

## Security
Set `POS_SOCKET_BRIDGE_TOKEN` and configure Laravel with `POS_SOCKET_BRIDGE_TOKEN` to require the header `X-Bridge-Token`.
