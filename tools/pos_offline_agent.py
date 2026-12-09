import os
import time
import json
import queue
import threading
from typing import Optional

import requests
import serial

API_BASE_URL = os.getenv("POS_API_BASE_URL", "http://localhost")
SERIAL_PORT = os.getenv("POS_SERIAL_PORT", "COM3")
SERIAL_BAUD = int(os.getenv("POS_SERIAL_BAUD", "9600"))
SERIAL_TIMEOUT = float(os.getenv("POS_SERIAL_TIMEOUT", "1.0"))
SERIAL_NO = os.getenv("POS_SERIAL_NO", "SERIAL-1")

CLIENT_ID = os.getenv("POS_CLIENT_ID", "")
CLIENT_SECRET = os.getenv("POS_CLIENT_SECRET", "")
SOURCE_CODE = os.getenv("POS_SOURCE_CODE", "APPBAWEB")

POLL_INTERVAL = float(os.getenv("POS_POLL_INTERVAL", "0.2"))
MAX_RETRY_DELAY = float(os.getenv("POS_MAX_RETRY_DELAY", "10"))

QUEUE_FILE = os.getenv("POS_QUEUE_FILE", "pos_offline_queue.jsonl")


class OfflineAgent:
    def __init__(self) -> None:
        self._token: Optional[str] = None
        self._queue = queue.Queue()
        self._stop = threading.Event()

    def run(self) -> None:
        self._load_queue()
        worker = threading.Thread(target=self._drain_queue, daemon=True)
        worker.start()

        while not self._stop.is_set():
            try:
                with serial.Serial(
                    SERIAL_PORT,
                    SERIAL_BAUD,
                    timeout=SERIAL_TIMEOUT,
                ) as ser:
                    print(f"Listening on {SERIAL_PORT} @ {SERIAL_BAUD} baud")
                    while not self._stop.is_set():
                        line = ser.readline()
                        if not line:
                            time.sleep(POLL_INTERVAL)
                            continue
                        message = line.decode(errors="ignore").strip()
                        if message:
                            self._queue.put(message)
            except serial.SerialException as exc:
                print(f"Serial error: {exc}. Retrying...")
                time.sleep(2)

    def stop(self) -> None:
        self._stop.set()

    def _load_queue(self) -> None:
        if not os.path.exists(QUEUE_FILE):
            return
        with open(QUEUE_FILE, "r", encoding="utf-8") as handle:
            for line in handle:
                message = line.strip()
                if message:
                    self._queue.put(message)

    def _persist_message(self, message: str) -> None:
        with open(QUEUE_FILE, "a", encoding="utf-8") as handle:
            handle.write(message + "\n")

    def _drain_queue(self) -> None:
        retry_delay = 1.0
        while not self._stop.is_set():
            try:
                message = self._queue.get(timeout=1)
            except queue.Empty:
                continue

            success = self._send_message(message)
            if success:
                retry_delay = 1.0
                self._rewrite_queue_file()
            else:
                self._persist_message(message)
                time.sleep(min(retry_delay, MAX_RETRY_DELAY))
                retry_delay *= 2

    def _rewrite_queue_file(self) -> None:
        pending = []
        while not self._queue.empty():
            pending.append(self._queue.get())
        with open(QUEUE_FILE, "w", encoding="utf-8") as handle:
            for message in pending:
                handle.write(message + "\n")
        for message in pending:
            self._queue.put(message)

    def _send_message(self, message: str) -> bool:
        if not self._token:
            self._token = self._authenticate()
            if not self._token:
                return False

        response = self._post_offline(message)
        if response is None:
            return False

        if response.status_code in (401, 403):
            self._token = self._authenticate()
            if not self._token:
                return False
            response = self._post_offline(message)

        if response is None:
            return False

        if response.status_code >= 400:
            print(f"HTTP error {response.status_code}: {response.text}")
            return False

        body = response.json()
        if body.get("responseCode") != "000":
            print(f"POS error: {body}")
            return False

        return True

    def _authenticate(self) -> Optional[str]:
        if not CLIENT_ID or not CLIENT_SECRET:
            print("Missing POS_CLIENT_ID or POS_CLIENT_SECRET")
            return None

        url = f"{API_BASE_URL}/api/pos/get-identity"
        headers = {
            "x-client-id": CLIENT_ID,
            "x-client-secret": CLIENT_SECRET,
            "x-source-code": SOURCE_CODE,
        }
        params = {"serialNo": SERIAL_NO}
        try:
            response = requests.get(url, headers=headers, params=params, timeout=10)
        except requests.RequestException as exc:
            print(f"Auth request failed: {exc}")
            return None

        if response.status_code >= 400:
            print(f"Auth HTTP error {response.status_code}: {response.text}")
            return None

        body = response.json()
        if body.get("responseCode") != "000":
            print(f"Auth error: {body}")
            return None

        return body.get("data")

    def _post_offline(self, message: str) -> Optional[requests.Response]:
        url = f"{API_BASE_URL}/api/pos/offline"
        headers = {
            "Authorization": f"Bearer {self._token}",
            "Content-Type": "application/json",
        }
        payload = {"message": message}

        try:
            return requests.post(url, headers=headers, json=payload, timeout=10)
        except requests.RequestException as exc:
            print(f"Offline post failed: {exc}")
            return None


if __name__ == "__main__":
    agent = OfflineAgent()
    try:
        agent.run()
    except KeyboardInterrupt:
        agent.stop()
