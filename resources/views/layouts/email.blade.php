<!DOCTYPE html>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=0" />
    <title>@yield('title', config('app.name'))</title>
    <style type="text/css">
        body, table, td, p, a { -webkit-text-size-adjust:100%; -ms-text-size-adjust:100%; }
        table { border-collapse:collapse !important; }
        img { border:0; height:auto; line-height:100%; outline:none; text-decoration:none; }

        body {
            margin:0; padding:0; width:100% !important;
            background-color:#EEF1FC;
            font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Helvetica, Arial, sans-serif;
        }

        p {
            margin:0 0 16px;
            color:#33384A;
            font-size:15px;
            line-height:1.6;
            text-align:left;
        }

        .btn {
            display:block;
            max-width:fit-content;
            background:#002766;
            color:#ffffff !important;
            font-size:15px;
            font-weight:600;
            text-align:center;
            text-decoration:none !important;
            padding:14px 24px;
            border-radius:8px;
            margin:24px 0;
        }

        .code-box {
            text-align:center;
            background:#EEF1FC;
            border-radius:8px;
            padding:20px;
            margin:20px 0;
            font-size:32px;
            font-weight:700;
            letter-spacing:12px;
            color:#002766;
        }

        @media only screen and (max-width:480px) {
            .email-container { width:100% !important; }
        }
    </style>
</head>
<body>
<center>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#EEF1FC;">
    <tr>
        <td align="center" style="padding:24px 12px;">
            <table role="presentation" class="email-container" width="600" cellpadding="0" cellspacing="0"
                   style="max-width:600px;width:100%;">

                {{-- ── Header ── --}}
                <tr>
                    <td style="background-color:#002766;border-radius:16px 16px 0 0;padding:32px 20px 28px;text-align:center;">

                        {{-- Logo: text-based to avoid broken images --}}
                        <div style="font-size:28px;font-weight:800;color:#ffffff;letter-spacing:-1px;line-height:1;">
                            rex
                        </div>
                        <div style="font-size:9px;font-weight:600;color:#a9b8e3;letter-spacing:3px;text-transform:uppercase;margin:4px 0 20px;">
                            Microfinance Bank
                        </div>

                        {{-- Email title --}}
                        <div style="display:inline-block;font-size:14px;font-weight:700;color:#ffffff;
                                    border:1px solid rgba(255,255,255,0.3);border-radius:6px;
                                    padding:6px 20px;letter-spacing:0.3px;">
                            @yield('title')
                        </div>
                    </td>
                </tr>

                {{-- ── Body ── --}}
                <tr>
                    <td style="background-color:#ffffff;padding:36px 32px;">
                        @yield('body')

                        <hr style="border:none;border-top:1px solid #EEEEEE;margin:32px 0 24px;">

                        <p style="text-align:center;font-style:italic;color:#333333;font-size:14px;margin:0 0 10px;">
                            Thank you for banking with REX Microfinance Bank
                        </p>
                        <p style="text-align:center;font-style:italic;color:#555555;font-size:13px;margin:0;">
                            If you experience any problems kindly contact us at
                            <a href="mailto:contact@rexmfbank.com" style="color:#002766;font-style:normal;font-weight:600;">contact@rexmfbank.com</a>
                            or send us a WhatsApp message at <strong>070004REXBANK</strong> or <strong>07049054042</strong>
                        </p>
                    </td>
                </tr>

                {{-- ── Footer ── --}}
                <tr>
                    <td style="background-color:#002766;border-radius:0 0 16px 16px;padding:24px;text-align:center;">
                        <p style="text-align:center;color:#ffffff;font-size:13px;margin:0 0 14px;">Follow us on:</p>
                        <table role="presentation" align="center" cellpadding="0" cellspacing="0">
                            <tr>
                                <td style="padding:0 6px;">
                                    <a href="https://www.facebook.com/share/14iCyGp6def/?mibextid=wwXIfr" target="_blank" style="text-decoration:none;">
                                        <span style="display:inline-block;width:36px;height:36px;line-height:36px;border-radius:50%;background:#3B5998;color:#ffffff;text-align:center;font-size:15px;font-family:Arial,sans-serif;font-weight:bold;">f</span>
                                    </a>
                                </td>
                                <td style="padding:0 6px;">
                                    <a href="https://www.linkedin.com/company/rexafrica/" target="_blank" style="text-decoration:none;">
                                        <span style="display:inline-block;width:36px;height:36px;line-height:36px;border-radius:50%;background:#0077B5;color:#ffffff;text-align:center;font-size:12px;font-family:Arial,sans-serif;font-weight:bold;">in</span>
                                    </a>
                                </td>
                                <td style="padding:0 6px;">
                                    <a href="https://www.tiktok.com/@rexafrica_?_r=1&_t=ZS-98IYtCUlztc" target="_blank" style="text-decoration:none;">
                                        <span style="display:inline-block;width:36px;height:36px;line-height:36px;border-radius:50%;background:#000000;color:#ffffff;text-align:center;font-size:15px;">&#9658;</span>
                                    </a>
                                </td>
                                <td style="padding:0 6px;">
                                    <a href="https://www.instagram.com/rex.africa_?igsh=MTljYnU5Z2xyeWJqNQ%3D%3D&utm_source=qr" target="_blank" style="text-decoration:none;">
                                        <span style="display:inline-block;width:36px;height:36px;line-height:36px;border-radius:50%;background:#D6249F;color:#ffffff;text-align:center;font-size:15px;">&#9673;</span>
                                    </a>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>

            </table>
        </td>
    </tr>
</table>
</center>
</body>
</html>
