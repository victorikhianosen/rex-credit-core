<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generating Credit Assessment Memo...</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: linear-gradient(135deg, #1e3a8a 0%, #1e40af 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
        }

        .card {
            background: rgba(255, 255, 255, 0.08);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.15);
            border-radius: 16px;
            padding: 48px 56px;
            text-align: center;
            max-width: 460px;
            width: 90%;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }

        .spinner {
            width: 64px;
            height: 64px;
            border: 5px solid rgba(255,255,255,0.2);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
            margin: 0 auto 28px;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        h2 {
            font-size: 1.4rem;
            font-weight: 600;
            margin-bottom: 10px;
        }

        p {
            font-size: 0.95rem;
            color: rgba(255,255,255,0.75);
            line-height: 1.6;
        }

        .dots::after {
            content: '';
            animation: dots 1.5s steps(4, end) infinite;
        }

        @keyframes dots {
            0%   { content: ''; }
            25%  { content: '.'; }
            50%  { content: '..'; }
            75%  { content: '...'; }
            100% { content: ''; }
        }

        .error-box {
            display: none;
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(220, 38, 38, 0.5);
            border-radius: 8px;
            padding: 14px 18px;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #fca5a5;
        }
    </style>
</head>
<body>
    <div class="card">
        <div class="spinner"></div>
        <h2>Generating Memo<span class="dots"></span></h2>
        <p>Analysing the loan application and preparing the credit assessment memo. This may take a moment.</p>
        <div class="error-box" id="error-box"></div>
    </div>

    <script>
        fetch('{{ $processUrl }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json',
                'Content-Type': 'application/json',
            },
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data.redirect) {
                window.location.href = data.redirect;
            } else {
                showError(data.message || 'An unexpected error occurred.');
            }
        })
        .catch(function() {
            showError('Failed to connect to the server. Please close this tab and try again.');
        });

        function showError(msg) {
            document.querySelector('.spinner').style.display = 'none';
            document.querySelector('h2').textContent = 'Generation Failed';
            document.querySelector('p').textContent = 'The memo could not be generated.';
            var box = document.getElementById('error-box');
            box.textContent = msg;
            box.style.display = 'block';
        }
    </script>
</body>
</html>
