@extends('portal.layouts.guest')
@section('title', 'Photo Capture')

@section('content')
<div id="screen-guide">
    <h1 class="auth-card-title">Photo Capture</h1>
    <p class="auth-card-sub">We need a clear photo of your face. Please follow the tips below before proceeding.</p>

    <div style="display:flex;justify-content:center;margin-bottom:24px">
        <div style="width:100px;height:100px;border-radius:50%;background:#e8eef8;display:flex;align-items:center;justify-content:center;position:relative">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="#8fa8c8"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>
            <div style="position:absolute;top:6px;left:6px;width:14px;height:14px;border-top:3px solid #001a4d;border-left:3px solid #001a4d;border-radius:2px 0 0 0"></div>
            <div style="position:absolute;top:6px;right:6px;width:14px;height:14px;border-top:3px solid #001a4d;border-right:3px solid #001a4d;border-radius:0 2px 0 0"></div>
            <div style="position:absolute;bottom:6px;left:6px;width:14px;height:14px;border-bottom:3px solid #001a4d;border-left:3px solid #001a4d;border-radius:0 0 0 2px"></div>
            <div style="position:absolute;bottom:6px;right:6px;width:14px;height:14px;border-bottom:3px solid #001a4d;border-right:3px solid #001a4d;border-radius:0 0 2px 0"></div>
        </div>
    </div>

    <div style="background:#f7f9fc;border:1px solid #e4e9f0;border-radius:16px;padding:20px;margin-bottom:28px">
        <p style="font-size:13px;font-weight:700;color:#001a4d;text-align:center;margin-bottom:16px">We recommend that you</p>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #e4e9f0;font-size:13px;color:#374151">
            <span style="font-size:18px">💡</span> Stay in a brightly lit environment
        </div>
        <div style="display:flex;align-items:center;gap:12px;padding:10px 0;font-size:13px;color:#374151">
            <span style="font-size:18px">🕶️</span> Remove glasses, hats or face coverings
        </div>
    </div>

    <button onclick="openCamera()" class="auth-btn" style="margin-top:0">Take Photo</button>
</div>

<div id="screen-camera" style="display:none">
    <h1 class="auth-card-title">Take a Selfie</h1>
    <p class="auth-card-sub">Position your face within the frame then tap Capture.</p>

    <div style="position:relative;border-radius:16px;overflow:hidden;margin-bottom:16px;background:#000">
        <video id="lv-video" autoplay playsinline muted style="width:100%;display:block;transform:scaleX(-1)"></video>
        <div style="position:absolute;inset:0;pointer-events:none">
            <div style="position:absolute;top:16px;left:16px;width:32px;height:32px;border-top:3px solid #fff;border-left:3px solid #fff;border-radius:4px 0 0 0"></div>
            <div style="position:absolute;top:16px;right:16px;width:32px;height:32px;border-top:3px solid #fff;border-right:3px solid #fff;border-radius:0 4px 0 0"></div>
            <div style="position:absolute;bottom:16px;left:16px;width:32px;height:32px;border-bottom:3px solid #fff;border-left:3px solid #fff;border-radius:0 0 0 4px"></div>
            <div style="position:absolute;bottom:16px;right:16px;width:32px;height:32px;border-bottom:3px solid #fff;border-right:3px solid #fff;border-radius:0 0 4px 0"></div>
        </div>
    </div>
    <canvas id="lv-canvas" style="display:none"></canvas>

    <button onclick="capture()" class="auth-btn" style="margin-top:0;display:flex;align-items:center;justify-content:center;gap:8px">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 15.2A3.2 3.2 0 0 1 8.8 12 3.2 3.2 0 0 1 12 8.8 3.2 3.2 0 0 1 15.2 12 3.2 3.2 0 0 1 12 15.2M12 7a5 5 0 0 0-5 5 5 5 0 0 0 5 5 5 5 0 0 0 5-5 5 5 0 0 0-5-5m0-5.5-1.5 2.2H7A2 2 0 0 0 5 5.7v12.6A2 2 0 0 0 7 20.3h10a2 2 0 0 0 2-2V5.7a2 2 0 0 0-2-2h-3.5z"/></svg>
        Capture Photo
    </button>
</div>

<div id="screen-preview" style="display:none">
    <h1 class="auth-card-title">Photo Captured!</h1>
    <p class="auth-card-sub">Your photo looks good. Click continue to proceed.</p>
    <div style="border-radius:16px;overflow:hidden;margin-bottom:20px">
        <img id="preview-img" style="width:100%;border-radius:16px;display:block;transform:scaleX(-1)" alt="Your selfie">
    </div>
    <form method="POST" action="{{ route('portal.register.face.store') }}" id="face-form">
        @csrf
        <input type="hidden" name="photo_data" id="photo-hidden">
        <div style="display:flex;gap:12px">
            <button type="button" onclick="retake()" style="flex:1;height:52px;border-radius:12px;border:2px solid #001a4d;background:#fff;color:#001a4d;font-size:15px;font-weight:700;cursor:pointer">Retake</button>
            <button type="submit" class="auth-btn" style="flex:2;margin-top:0">Continue</button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(function () {
    var stream;
    var guide  = document.getElementById('screen-guide');
    var camScr = document.getElementById('screen-camera');
    var preScr = document.getElementById('screen-preview');
    var video  = document.getElementById('lv-video');
    var canvas = document.getElementById('lv-canvas');

    window.openCamera = async function () {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
            video.srcObject = stream;
            guide.style.display  = 'none';
            camScr.style.display = '';
        } catch (e) {
            alert('Camera access denied. Please allow camera permission and try again.');
        }
    };

    window.capture = function () {
        canvas.width  = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d').drawImage(video, 0, 0);
        var photo = canvas.toDataURL('image/jpeg', 0.88);
        document.getElementById('photo-hidden').value = photo;
        document.getElementById('preview-img').src    = photo;
        if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
        camScr.style.display = 'none';
        preScr.style.display = '';
    };

    window.retake = async function () {
        preScr.style.display = 'none';
        camScr.style.display = '';
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' } });
            video.srcObject = stream;
        } catch (e) {
            alert('Camera access denied.');
        }
    };
})();
</script>
@endpush
@endsection
