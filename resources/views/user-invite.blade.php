<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>You're invited · StreamZone</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
                background: #f8fafc;
                color: #0f172a;
                font-family: 'Segoe UI', system-ui, -apple-system, Arial, sans-serif;
            }
            .card {
                width: 100%;
                max-width: 420px;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                padding: 32px;
                box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
            }
            .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 22px; }
            .mark {
                display: inline-flex; align-items: center; justify-content: center;
                width: 36px; height: 36px; border-radius: 10px;
                background: #059669; color: #fff; font-weight: 800;
            }
            .brand-name { font-weight: 700; letter-spacing: -0.01em; color: #0f172a; }
            .brand-tag {
                display: block; font-size: 10px; letter-spacing: 0.12em;
                text-transform: uppercase; color: #0f766e; font-weight: 700;
            }
            h1 { font-size: 22px; margin: 0 0 6px; letter-spacing: -0.02em; }
            p.lead { margin: 0 0 22px; color: #64748b; font-size: 14px; line-height: 1.5; }
            label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #334155; }
            input {
                width: 100%; padding: 10px 12px; margin-bottom: 16px;
                border-radius: 8px; border: 1px solid #cbd5e1;
                background: #ffffff; color: #0f172a; font-size: 14px;
            }
            input[readonly] { background: #f1f5f9; color: #64748b; }
            input:focus { outline: 2px solid #10b981; outline-offset: 1px; border-color: transparent; }
            button {
                width: 100%; padding: 11px 16px; border: none; border-radius: 8px;
                background: #059669; color: #ffffff; font-weight: 700; font-size: 14px;
                cursor: pointer;
            }
            button:hover { background: #047857; }
            .error {
                background: #fef2f2; border: 1px solid #fecaca;
                color: #b91c1c; border-radius: 8px; padding: 10px 12px; font-size: 13px;
                margin-bottom: 18px; line-height: 1.45;
            }
            .errors { color: #b91c1c; font-size: 12px; margin: -10px 0 12px; padding-left: 16px; }
            a { color: #047857; font-weight: 600; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class="card">
            <div class="brand">
                <span class="mark">SZ</span>
                <div>
                    <span class="brand-name">StreamZone</span>
                    <span class="brand-tag">You're invited</span>
                </div>
            </div>

            <h1>Join StreamZone</h1>
            <p class="lead">
                You've been invited to create an account for
                <strong>{{ $invitation->email }}</strong>. Choose a name and password to get started.
            </p>

            @if ($error)
                <div class="error">{{ $error }}</div>
                <p style="font-size:13px;color:#64748b;">
                    <a href="/login">Go to the login page</a>
                </p>
            @else
                <form method="POST" action="{{ route('user-invitations.accept.store', ['token' => $token]) }}">
                    @csrf

                    <label for="email">Email</label>
                    <input id="email" type="email" value="{{ $invitation->email }}" readonly>

                    <label for="name">Your name</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus>

                    @error('name')
                        <ul class="errors"><li>{{ $message }}</li></ul>
                    @enderror

                    <label for="password">Choose a password</label>
                    <input id="password" name="password" type="password" required autocomplete="new-password">

                    @error('password')
                        <ul class="errors"><li>{{ $message }}</li></ul>
                    @enderror

                    <label for="password_confirmation">Confirm password</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password">

                    <button type="submit">Create my account</button>
                </form>
            @endif
        </div>
    </body>
</html>
