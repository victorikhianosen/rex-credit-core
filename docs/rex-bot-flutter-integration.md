# Rex In-App Bot — Flutter Integration Guide

**Base URL:** `https://live.rexgo.co`  
**Socket Server:** `https://rexgo-socket.onrender.com`  
**Company ID:** `9`

---

## 1. Add Dependencies

```yaml
# pubspec.yaml
dependencies:
  socket_io_client: ^2.0.3+1
  http: ^1.2.0
```

```bash
flutter pub get
```

---

## 2. Login & Get Token

The bot uses the same JWT token as the rest of the app. If the user is already
logged in, reuse their existing token — no need to log in again.

`POST https://live.rexgo.co/api/customer/login`

```dart
import 'dart:convert';
import 'package:http/http.dart' as http;

Future<String> loginBorrower(String email, String password) async {
  final res = await http.post(
    Uri.parse('https://live.rexgo.co/api/customer/login'),
    headers: {
      'Content-Type': 'application/json',
      'X-Company-ID': '9',
    },
    body: jsonEncode({'email': email, 'password': password}),
  );

  final data = jsonDecode(res.body);
  if (data['status'] != 'success') {
    throw Exception(data['message'] ?? 'Login failed');
  }
  return data['data']['access_token'];
}
```

**Response:**
```json
{
  "status": "success",
  "data": {
    "access_token": "eyJ...",
    "expires_in": 192000
  }
}
```

---

## 3. Bot Service Class

Create `lib/services/rex_bot_service.dart`:

```dart
import 'package:socket_io_client/socket_io_client.dart' as IO;

class RexBotService {
  static const _socketUrl = 'https://rexgo-socket.onrender.com';
  static const _companyId = '9';

  IO.Socket? _socket;

  /// Called when a bot reply arrives — update your chat UI here.
  void Function(String message)? onReply;

  /// Called on connect / disconnect / error — use to update a status indicator.
  void Function(String status)? onStatusChange;

  bool get isConnected => _socket?.connected ?? false;

  void connect(String accessToken) {
    _socket = IO.io(
      _socketUrl,
      IO.OptionBuilder()
          .setTransports(['websocket'])   // websocket only, no polling
          .disableAutoConnect()
          .setAuth({'token': accessToken, 'company_id': _companyId})
          .build(),
    );

    _socket!.onConnect((_) {
      onStatusChange?.call('connected');
    });

    _socket!.onDisconnect((_) {
      onStatusChange?.call('disconnected');
    });

    _socket!.onConnectError((err) {
      onStatusChange?.call('error: $err');
    });

    // Bot reply arrives here
    _socket!.on('reply', (data) {
      final message = data['message'] as String? ?? '';
      onReply?.call(message);
    });

    _socket!.connect();
  }

  void sendMessage(String text) {
    if (_socket == null || !_socket!.connected) return;

    _socket!.emitWithAck(
      'message',
      {
        'message_type': 'text',
        'text': text,
        'company_id': _companyId,
      },
      ack: (ack) {
        if (ack != null && ack['ok'] == false) {
          onReply?.call('⚠️ ${ack['error'] ?? 'Message delivery failed'}');
        }
        // On success: bot reply comes via the 'reply' event above
      },
    );
  }

  void disconnect() {
    _socket?.disconnect();
    _socket = null;
  }
}
```

---

## 4. Wire It Up in a Screen

```dart
import 'package:flutter/material.dart';
import '../services/rex_bot_service.dart';

class BotChatScreen extends StatefulWidget {
  final String accessToken; // pass from your auth state
  const BotChatScreen({super.key, required this.accessToken});

  @override
  State<BotChatScreen> createState() => _BotChatScreenState();
}

class _BotChatScreenState extends State<BotChatScreen> {
  final _botService   = RexBotService();
  final _inputCtrl    = TextEditingController();
  final _scrollCtrl   = ScrollController();
  final List<Map<String, String>> _messages = [];
  String _status = 'connecting';

  @override
  void initState() {
    super.initState();

    _botService.onReply = (msg) {
      setState(() => _messages.add({'role': 'bot', 'text': msg}));
      _scrollToBottom();
    };

    _botService.onStatusChange = (status) {
      setState(() => _status = status);
    };

    _botService.connect(widget.accessToken);
  }

  @override
  void dispose() {
    _botService.disconnect();
    _inputCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  void _send() {
    final text = _inputCtrl.text.trim();
    if (text.isEmpty || !_botService.isConnected) return;

    setState(() => _messages.add({'role': 'user', 'text': text}));
    _inputCtrl.clear();
    _botService.sendMessage(text);
    _scrollToBottom();
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollCtrl.hasClients) {
        _scrollCtrl.animateTo(
          _scrollCtrl.position.maxScrollExtent,
          duration: const Duration(milliseconds: 300),
          curve: Curves.easeOut,
        );
      }
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Rex Bot'),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(20),
          child: Text(
            _status,
            style: TextStyle(
              fontSize: 11,
              color: _status == 'connected' ? Colors.greenAccent : Colors.orangeAccent,
            ),
          ),
        ),
      ),
      body: Column(
        children: [
          Expanded(
            child: ListView.builder(
              controller: _scrollCtrl,
              padding: const EdgeInsets.all(12),
              itemCount: _messages.length,
              itemBuilder: (_, i) {
                final msg    = _messages[i];
                final isUser = msg['role'] == 'user';
                return Align(
                  alignment: isUser ? Alignment.centerRight : Alignment.centerLeft,
                  child: Container(
                    margin: const EdgeInsets.symmetric(vertical: 4),
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                    constraints: BoxConstraints(
                      maxWidth: MediaQuery.of(context).size.width * 0.75,
                    ),
                    decoration: BoxDecoration(
                      color: isUser ? const Color(0xFF1a73e8) : Colors.white,
                      borderRadius: BorderRadius.only(
                        topLeft:     const Radius.circular(16),
                        topRight:    const Radius.circular(16),
                        bottomLeft:  Radius.circular(isUser ? 16 : 4),
                        bottomRight: Radius.circular(isUser ? 4 : 16),
                      ),
                      border: isUser ? null : Border.all(color: Colors.grey.shade200),
                    ),
                    child: Text(
                      msg['text'] ?? '',
                      style: TextStyle(
                        color: isUser ? Colors.white : Colors.black87,
                        fontSize: 14,
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
          const Divider(height: 1),
          Padding(
            padding: const EdgeInsets.fromLTRB(12, 8, 8, 12),
            child: Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _inputCtrl,
                    onSubmitted: (_) => _send(),
                    textInputAction: TextInputAction.send,
                    decoration: InputDecoration(
                      hintText: 'Type a message…',
                      contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(24)),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                FloatingActionButton(
                  mini: true,
                  onPressed: _botService.isConnected ? _send : null,
                  child: const Icon(Icons.send),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
```

---

## 5. Navigate to the Chat Screen

```dart
// After login, pass the token directly:
Navigator.push(
  context,
  MaterialPageRoute(
    builder: (_) => BotChatScreen(accessToken: yourSavedToken),
  ),
);
```

---

## Quick Reference

| | |
|---|---|
| **Login endpoint** | `POST https://live.rexgo.co/api/customer/login` |
| **Socket server** | `https://rexgo-socket.onrender.com` |
| **Transport** | `websocket` only |
| **Auth** | `{ token: accessToken, company_id: '9' }` |
| **Send event** | `message` → `{ message_type: 'text', text, company_id }` |
| **Receive event** | `reply` → `{ message, session_id, timestamp }` |
| **Package** | `socket_io_client: ^2.0.3+1` |

---

## Notes

- The JWT token from login is the same token used for all other API calls — no separate bot auth needed.
- The bot remembers conversation state per user session. Sending `reset`, `cancel`, or `start over` clears the session.
- The free Render instance sleeps after 15 minutes of inactivity. The first connection after sleep can take up to **50 seconds**. Show a connecting indicator until `onStatusChange` returns `'connected'`.
- All monetary amounts in bot replies use the `₦` symbol and comma formatting (e.g. `₦5,000.00`).
