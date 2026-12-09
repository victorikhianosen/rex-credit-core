<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Write to NFC Tag</title>
</head>
<body>
    <h2>Write NFC Tag</h2>
    <input type="text" id="merchantId" placeholder="Enter Merchant ID">
    <button onclick="writeNFC()">Write NFC</button>
    <p id="status"></p>

    <br>
    <a href="/pay">Make a Payment</a>
    <script>
        async function writeNFC() {
            if ("NDEFReader" in window) {
                try {
                    const ndef = new NDEFReader();
                    await ndef.write(document.getElementById("merchantId").value);
                    document.getElementById("status").innerText = " NFC Tag written successfully!";
                } catch (error) {
                    document.getElementById("status").innerText = "❌ Writing to NFC failed: " + error;
                }
            } else {
                document.getElementById("status").innerText = "❌ NFC not supported on this device.";
            }
        }
    </script>
</body>
</html>