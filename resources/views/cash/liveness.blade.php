@extends('cash.layout')

@section('title', 'Complete Setup')

@section('content')
<div class="card shadow-sm p-4" style="width: 100%; max-width: 600px;">
    <div class="card-body">
        <h1 class="h3 mb-4 text-center">Complete setup</h1>
        <p class="text-muted mb-4 text-center">Let's confirm your identity</p>

    <form action="/create-acount" method="post">
        @csrf
        <!-- Facial Recognition Section -->
        <div class="mb-4 text-center">
            <h2 class="h5 mb-3">Facial Recognition <span class="text-danger">*</span></h2>
            <button type="button" id="startLiveliness" class="btn btn-primary">Start Liveliness Check</button>
            <p class="mt-2 text-muted">Follow the instructions on the screen</p>

            <video id="video" autoplay></video>
            <canvas id="canvas" style="display: none;"></canvas>

            <p id="instruction" class="mt-3 fw-bold"></p>
            <button type="button" id="captureBtn" class="btn btn-success mt-2" disabled>Capture Photo</button>
        </div>

        <!-- Submit Button -->
         <input type="hidden" id="capturedImage" name="capturedImage">

        <button type="submit" class="btn btn-primary w-100 py-2" disabled id="submitBtn">Create Account</button>
    </form>

    <script>
        let video = document.getElementById('video');
        let canvas = document.getElementById('canvas');
        let captureBtn = document.getElementById('captureBtn');
        let instructionText = document.getElementById('instruction');
        let submitBtn = document.getElementById('submitBtn');
         let capturedImageInput = document.getElementById('capturedImage');
        let livelinessPassed = false;
        let motionDetected = false;

        const instructions = [
            "Turn your head left and right",
            "Smile 😊",
            "Liveliness check complete! You may now capture your photo."
        ];

        let currentStep = 0;

        // Start camera stream
        async function startCamera() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({ video: true });
                video.srcObject = stream;
            } catch (error) {
                alert("Camera access denied. Please allow camera permissions.");
            }
        }

        // Motion detection logic
        function detectMotion() {
            let context = canvas.getContext('2d');
            let previousFrame = null;

            setInterval(() => {
                if (!video.srcObject) return;
                
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                let currentFrame = context.getImageData(0, 0, canvas.width, canvas.height);

                if (previousFrame) {
                    let diff = 0;
                    for (let i = 0; i < currentFrame.data.length; i += 4) {
                        diff += Math.abs(currentFrame.data[i] - previousFrame.data[i]);
                    }
                    if (diff > 1000000) { // Adjust sensitivity threshold
                        motionDetected = true;
                    }
                }

                previousFrame = currentFrame;
            }, 500);
        }

        // Handle liveliness check
        function startLivelinessCheck() {
            currentStep = 0;
            instructionText.textContent = instructions[currentStep];

            let interval = setInterval(() => {
                if (motionDetected && currentStep < 2) {
                    currentStep++;
                    instructionText.textContent = instructions[currentStep];
                    motionDetected = false;
                }
                if (currentStep === 2) {
                    clearInterval(interval);
                    livelinessPassed = true;
                    captureBtn.disabled = false;
                    submitBtn.disabled = false;
                }
            }, 3000);
        }

        // Capture photo logic
        captureBtn.addEventListener('click', () => {
            if (!livelinessPassed) {
                alert("Complete the liveliness check first!");
                return;
            }
            let context = canvas.getContext('2d');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
           
              // Convert image to base64
            let imageData = canvas.toDataURL("image/png");

            // Assign to hidden input
            capturedImageInput.value = imageData;

            alert("Photo captured successfully!");
        });

        document.getElementById('startLiveliness').addEventListener('click', () => {
            startCamera();
            detectMotion();
            startLivelinessCheck();
        });
    </script>


    </div>
</div>
@endsection