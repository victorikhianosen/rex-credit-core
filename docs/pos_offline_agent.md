# POS Offline Agent (Windows)

This agent reads offline payment messages from a USB/COM port and forwards them to `/api/pos/offline` using the same POS bearer token.

## Message format
Each line on the serial port should be:

`APPROVED|AMOUNT|RRN|STATUSCODE`

Example:

`APPROVED|1000|461031652883|00`

## Requirements
- Python 3.10+
- `pyserial`
- `requests`

Install:

```bash
pip install pyserial requests
```

## Configuration
Set environment variables (PowerShell examples):

```powershell
$env:POS_API_BASE_URL = "https://your-domain"
$env:POS_SERIAL_PORT = "COM3"
$env:POS_SERIAL_BAUD = "9600"
$env:POS_SERIAL_NO = "SERIAL-1"
$env:POS_CLIENT_ID = "..."
$env:POS_CLIENT_SECRET = "..."
$env:POS_SOURCE_CODE = "APPBAWEB"
```

Optional:
- `POS_SERIAL_TIMEOUT` (default `1.0`)
- `POS_POLL_INTERVAL` (default `0.2`)
- `POS_MAX_RETRY_DELAY` (default `10`)
- `POS_QUEUE_FILE` (default `pos_offline_queue.jsonl`)

## Run

```bash
python tools/pos_offline_agent.py
```

## Running as a Windows service
Use NSSM or the Windows Task Scheduler to run the script at startup. Example with NSSM:

```bash
nssm install PosOfflineAgent "C:\Python311\python.exe" "C:\path\to\tools\pos_offline_agent.py"
```

## Notes
- The agent buffers failed messages to `POS_QUEUE_FILE` and retries.
- Authentication uses `/api/pos/get-identity?serialNo=...` with the configured headers.
