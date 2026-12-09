<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>POS Payment</title>
   <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background-color: #f4f4f4;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            height: 100vh;
            padding: 20px;
        }

        .pos-container {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            text-align: center;
            width: 100%;
            max-width: 400px;
        }

        h2 {
            margin-bottom: 20px;
            font-size: 22px;
            color: #333;
        }

        .input-group {
            margin-bottom: 15px;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 16px;
            text-align: center;
        }

        button {
            width: 100%;
            padding: 12px;
            background-color: #007BFF;
            color: white;
            font-size: 18px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            margin-top: 10px;
        }

        button:hover {
            background-color: #0056b3;
        }

        .balance {
            margin-top: 15px;
            font-size: 18px;
            color: #28a745;
            font-weight: bold;
        }

        #reader {
            width: 100%;
            max-width: 320px;
            margin-top: 20px;
            display: none;
        }
    </style>
</head>
<body>

    <div class="pos-container">
        <h2>Scan QR Code to Pay</h2>
        
        <div class="input-group">
            <input type="number" id="amount" placeholder="Enter Amount">
            <input type="hidden" id="user_id" value="239">
        </div>

        <button id="payButton">Pay</button>

        <div id="reader"></div>
        <p id="result"></p>

    <div class="balance">Balance: ₦{{$customer?->savings?->available_balance}}</div>
    </div>

    <script>
        const payButton = document.getElementById("payButton");
        const readerDiv = document.getElementById("reader");
        const resultText = document.getElementById("result");
        let html5QrCode = new Html5Qrcode("reader");

        payButton.addEventListener("click", () => {
            readerDiv.style.display = "block";

            html5QrCode.start(
                { facingMode: "environment" }, 
                { fps: 10, qrbox: 250 },
                onScanSuccess,
                onScanFailure
            );
        });

        function onScanSuccess(decodedText) {
            console.log("QR Code detected: ", decodedText);
            resultText.textContent = "Merchant ID: " + decodedText;

            html5QrCode.stop().then(() => console.log("QR scanning stopped."));
            processPayment(decodedText);
        }

        function onScanFailure(error) {
            console.error("Scanning failed:", error);
        }

        function processPayment(merchant_id) {
            let csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");
            const amount = document.getElementById("amount").value;
            const user_id = document.getElementById("user_id").value;

            fetch("/pay", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken 
                },
                body: JSON.stringify({ merchant_id, amount, user_id })
            })
            .then(response => response.json())
            .then(data => {
                alert("Payment Status: " + data.message);
            })
            .catch(error => console.error("Payment Error:", error));
        }
    </script>



<!-- 
    <script>

        // script.js file

        function domReady(fn) {
            if (
                document.readyState === "complete" ||
                document.readyState === "interactive"
            ) {
                setTimeout(fn, 1000);
            } else {
                document.addEventListener("DOMContentLoaded", fn);
            }
        }

        domReady(function () {

            // If found you qr code
            function onScanSuccess(decodeText, decodeResult) {
                console.log("Scan result:", decodeText, decodeResult);
                processPayment(decodeText);
            }

            let htmlscanner = new Html5QrcodeScanner(
                "my-qr-reader",
                { fps: 10, qrbos: 250 }
            );
            htmlscanner.render(onScanSuccess);
        });


        function processPayment(merchantID) {
            fetch("/pay", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ merchant_id: merchantID, amount: 500 })  // Example amount
            })
            .then(response => response.json())
            .then(data => {
                alert("Payment Status: " + data.message);
            })
            .catch(error => console.error("Payment Error:", error));
        }
    </script> -->

<!-- <style>
    /* style.css file*/
    body {
        display: flex;
        justify-content: center;
        margin: 0;
        padding: 0;
        height: 100vh;
        box-sizing: border-box;
        text-align: center;
        background: rgb(128 0 0 / 66%);
    }
    .container {
        width: 100%;
        max-width: 500px;
        margin: 5px;
    }

    .container h1 {
        color: #ffffff;
    }

    .section {
        background-color: #ffffff;
        padding: 50px 30px;
        border: 1.5px solid #b2b2b2;
        border-radius: 0.25em;
        box-shadow: 0 20px 25px rgba(0, 0, 0, 0.25);
    }

    #my-qr-reader {
        padding: 20px !important;
        border: 1.5px solid #b2b2b2 !important;
        border-radius: 8px;
    }

    #my-qr-reader img[alt="Info icon"] {
        display: none;
    }

    #my-qr-reader img[alt="Camera based scan"] {
        width: 100px !important;
        height: 100px !important;
    }

    button {
        padding: 10px 20px;
        border: 1px solid #b2b2b2;
        outline: none;
        border-radius: 0.25em;
        color: white;
        font-size: 15px;
        cursor: pointer;
        margin-top: 15px;
        margin-bottom: 10px;
        background-color: #008000ad;
        transition: 0.3s background-color;
    }

    button:hover {
        background-color: #008000;
    }

    #html5-qrcode-anchor-scan-type-change {
        text-decoration: none !important;
        color: #1d9bf0;
    }

    video {
        width: 100% !important;
        border: 1px solid #b2b2b2 !important;
        border-radius: 0.25em;
    }

</style> -->
<!--  
 <h2>Tap NFC to Pay</h2>
    <input type="number" id="amount" placeholder="Enter amount">
    <button onclick="scanNFC()">Tap to Scan NFC</button>
    <p id="message"></p>

 <br>
    <a href="/merchant">Set a Merchant</a>

    <script>
        async function scanNFC() {
            if ("NDEFReader" in window) {
                try {
                    const ndef = new NDEFReader();
                    await ndef.scan();
                    document.getElementById("message").innerText = "NFC scanning started...";
                    
                    ndef.onreading = event => {
                        const decoder = new TextDecoder();
                        let merchantId = "";
                        for (const record of event.message.records) {
                            merchantId = decoder.decode(record.data);
                        }

                        // Send merchantId to Laravel backend
                        sendToBackend(merchantId);
                    };
                } catch (error) {
                    document.getElementById("message").innerText = "NFC scanning failed: " + error;
                }
            } else {
                document.getElementById("message").innerText = "NFC is not supported on this browser.";
            }
        }

        function sendToBackend(merchantId) {
            const amount = document.getElementById("amount").value;
            fetch("{{ url('/pay')", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    user_id: 1, // Replace with actual user ID
                    merchant_id: merchantId,
                    amount: amount,
                    payment_method: "NFC"
                }),
            })
            .then(response => response.json())
            .then(data => {
                document.getElementById("message").innerText = data.message;
            })
            .catch(error => {
                document.getElementById("message").innerText = "Payment failed.";
            });
        }
    </script> -->

    
</body>
</html>