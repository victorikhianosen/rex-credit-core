<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Registration</title>
</head>
<body>

    <!-- Step 1: Phone Number Input -->
    <div id="step1">
        <h3>Enter Phone Number</h3>
        <input type="text" id="phone" placeholder="Enter phone number">
        <button onclick="sendOTP()">Send OTP</button>
    </div>

    <!-- Step 2: OTP Verification -->
    <div id="step2" style="display: none;">
        <h3>Enter OTP</h3>
        <input type="text" id="otp" placeholder="Enter OTP">
        <button onclick="verifyOTP()">Verify OTP</button>
    </div>

    <!-- Step 3: User Details -->
    <div id="step3" style="display: none;">
        <h3>Enter Your Details</h3>
        <input type="text" id="firstname" placeholder="First Name">
        <input type="text" id="lastname" placeholder="Last Name">
        <input type="text" id="bvn" placeholder="BVN">
        <input type="text" id="pin" placeholder="6 Digit Pin" maxlength="6" pattern="\d{6}" required oninput="validatePin(this)">
        <small style="color: red; display: none;" id="pinError">PIN must be exactly 6 digits.</small>

        <button onclick="startCamera()">Open Camera</button>
    </div>

    <!-- Step 4: Live Image Capture -->
    <div id="step4" style="display: none;">
        <video id="video" autoplay></video>
        <button onclick="capturePhoto()">Capture Photo</button>
        <canvas id="canvas" style="display: none;"></canvas>
        <button onclick="submitRegistration()">Submit Registration</button>
    </div>

    
    <script>
        function validatePin(input) {
            const pinError = document.getElementById("pinError");

            // Remove non-numeric characters
            input.value = input.value.replace(/\D/g, '');

            // Ensure length does not exceed 6
            if (input.value.length !== 6) {
                pinError.style.display = "block";
            } else {
                pinError.style.display = "none";
            }
        }
    </script>

    <script>
        let phoneNumber, otpCode, imageData;

        function sendOTP() {
            phoneNumber = document.getElementById("phone").value;
              let csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");

            fetch("/send-otp", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken 
                },
                body: JSON.stringify({ phone: phoneNumber })
            })
            .then(response => response.json())
            .then(data => {
                alert(data.message);
                console.log(data);
                if (data.success) {
                    document.getElementById("step1").style.display = "none";
                    document.getElementById("step2").style.display = "block";
                } 
            })
            .catch(error => console.error("OTP Error:", error));
        }

        function verifyOTP() {
            otpCode = document.getElementById("otp").value;
              let csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");

            fetch("/verify-otp", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken 
                },
                body: JSON.stringify({ phone: phoneNumber, otp: otpCode })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    document.getElementById("step2").style.display = "none";
                    document.getElementById("step3").style.display = "block";
                } else {
                    alert("OTP verification failed");
                }
            })
            .catch(error => console.error("Verification Error:", error));
        }

        function startCamera() {
            document.getElementById("step3").style.display = "none";
            document.getElementById("step4").style.display = "block";

            const video = document.getElementById("video");
            navigator.mediaDevices.getUserMedia({ video: true })
                .then(stream => { video.srcObject = stream; })
                .catch(err => console.error("Camera access error:", err));
        }

        function capturePhoto() {
            const video = document.getElementById("video");
            const canvas = document.getElementById("canvas");
            const context = canvas.getContext("2d");

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);

            imageData = canvas.toDataURL("image/png"); // Convert image to Base64
            //coonfirm picture taken
            console.log(imageData);
            alert("Picture taken successfully!");
        }

        function submitRegistration() {
            const userDetails = {
                phone: phoneNumber,
                firstname: document.getElementById("firstname").value,
                lastname: document.getElementById("lastname").value,
                bvn: document.getElementById("bvn").value,
                pin: document.getElementById("pin").value,
                image: imageData
            };
            let csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute("content");

            fetch("/register-user", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken 
                },
                body: JSON.stringify(userDetails)
            })
            .then(response => response.json())
            .then(data => alert(data.message))
            .catch(error => console.error("Registration Error:", error));
        }
    </script>

</body>
</html>
