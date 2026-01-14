<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>LoyalHub | Merchant Login</title>

<style>
    body {
        background: #e5e7eb; /* light grey */
        font-family: Arial, sans-serif;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .login-container {
        background: white;
        width: 380px;
        padding: 35px 40px;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        text-align: center;
    }

    h1 {
        font-size: 24px;
        font-weight: bold;
        margin-bottom: 4px;
        color: #111827;
    }

    .subtitle {
        font-size: 16px;
        margin-bottom: 25px;
        color: #374151;
    }

    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding-top: 12px;
        padding-bottom: 12px;
        padding-left: 10px;
        margin: 8px 0 15px 0;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
    }

    input:focus {
        border-color: #2563eb;
        outline: none;
    }

    .btn-login {
        background: #007bff;
        color: white;
        border: none;
        width: 100%;
        padding: 10px;
        border-radius: 6px;
        font-size: 15px;
        cursor: pointer;
        font-weight: bold;
        transition: background 0.2s;
    }

    .btn-login:hover {
        background: #005dc1;
    }

    .helper-links {
        font-size: 14px;
        text-align: right;
        margin-top: -10px;
        margin-bottom: 10px;
    }

    .helper-links a {
        text-decoration: none;
        color: #007bff;
    }

    .helper-links a:hover {
        text-decoration: underline;
    }

    .join-merchant {
        margin-top: 20px;
        text-align: center;
        font-size: 14px;
    }

    .join-merchant a {
        color: #007bff;
        text-decoration: none;
        font-weight: 600;
    }

    .join-merchant a:hover {
        text-decoration: underline;
    }

    .remember-wrap {
        display: flex;
        gap: 6px;
        align-items: center;
        margin-bottom: 16px;
        font-size: 14px;
    }
</style>
</head>
<body>

<div class="login-container">
    <h1>LoyalHub</h1>
    <div class="subtitle">Sign in to Merchant Portal</div>

    @if(session('success'))
        <div style="background:#e6ffed; border:1px solid #9be7b6; color:#064e2b; padding:8px 10px; margin-bottom:12px; border-radius:6px;">
            {{ session('success') }}
        </div>
    @endif


    @if ($errors->any())
        <div style="color:#dc2626; margin-bottom:12px; font-size:14px;">
            {{ $errors->first() }}
        </div>
    @endif

    <form action="{{ route('merchant.login.submit') }}" method="POST">
        @csrf

        <label for="email" style="font-size:14px;">Email address</label>
        <input type="email" name="email" placeholder="Enter email" required>

        <label for="password" style="font-size:14px;">Password</label>
        <input type="password" name="password" placeholder="Enter password" required>

        <div class="remember-wrap">
            <input type="checkbox" name="remember">
            <label>Remember me</label>
        </div>

        <button type="submit" class="btn-login">Sign in</button>
    </form>

    <div class="join-merchant">
        or <br>
        <a href="{{ route('merchant.register.form') }}">Join us as a merchant now!</a>
    </div>
    <div class="customer-login-link" style="margin-top:14px; text-align:center; font-size:14px;">
    <span style="color:#6b7280;">Are you a customer?</span><br>
    <a href="{{ route('customer.login') }}"
       style="color:#2563eb; font-weight:600; text-decoration:none;">
        Go to Customer Portal
    </a>
</div>
</div>

</body>
</html>
