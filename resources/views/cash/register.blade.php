<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Get a Rex Account</title>
    
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <style>
        body {
            background-color: #f5f7ff;
        }
        .form-container {
            max-width: 400px;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0px 4px 10px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background-color: #002b5c;
            border: none;
        }
        .btn-primary:hover {
            background-color: #001f3f;
        }
        .form-check-label a {
            color: #002b5c;
            text-decoration: none;
            font-weight: bold;
        }
        .form-check-label a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container d-flex justify-content-center align-items-center min-vh-100">
      
        <div class="form-container">
            <h3 class="fw-bold text-primary">Get a Rex account</h3>
            <p class="text-muted">Create an account in 1 minute</p>
            
            <form action="" method="post">
                @csrf
                <div class="mb-3">
                    <label class="form-label">First Name</label>
                    <input name="firstname" type="text" class="form-control" placeholder="" value="{{ old('firstname') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Last Name</label>
                    <input name="lastname" type="text" class="form-control" placeholder="" value="{{ old('lastname')}}" required>
                </div>
               
                <div class="mb-3">
                    <label class="form-label">BVN</label>
                    <input name="bvn_field" type="text" class="form-control" placeholder=""  value="{{ old('bvn-field') }}" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Create Password</label>
                    <input name="pwd_field" type="password" class="form-control" placeholder="" value="{{ old('pwd-field') }}" required>
                </div>
                <div class="mb-3 form-check">
                    <input name="terms" required type="checkbox" class="form-check-input" id="terms" value="{{ old('terms') }}" >
                    <label class="form-check-label" for="terms">I accept Rex’s <a href="#">terms of use</a> and <a href="#">privacy policy</a></label>
                </div>
                <input type="hidden" name="phone" value="{{ ($phone) }}">
                <button type="submit" class="btn btn-primary w-100 py-2">Next</button>
            </form>
            <p class="text-center mt-3">Already have an account? <a href="#" class="fw-bold">Log in</a></p>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
