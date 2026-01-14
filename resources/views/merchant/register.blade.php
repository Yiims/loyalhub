<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>LoyalHub | Merchant Register</title>

<style>
    body {
        background: #e5e7eb; /* light grey to match portal look */
        font-family: Arial, sans-serif;
        display: flex;
        justify-content: center;
        align-items: center;
        height: 100vh;
        margin: 0;
    }

    .card {
        background: white;
        width: 420px;
        padding: 30px 36px;
        border-radius: 12px;
        box-shadow: 0 6px 18px rgba(0,0,0,0.08);
        text-align: center;
    }

    .brand {
        font-weight: 700;
        font-size: 22px;
        margin-bottom: 6px;
        color: #111827;
    }

    .title {
        font-size: 16px;
        color: #374151;
        margin-bottom: 18px;
    }

    label {
        display:block;
        text-align:left;
        font-size:13px;
        margin-top:8px;
        color:#374151;
    }

    input[type="text"],
    input[type="email"],
    input[type="password"] {
        width: 100%;
        padding: 10px 12px;
        margin-top:6px;
        border-radius: 6px;
        border: 1px solid #d1d5db;
        font-size: 14px;
        box-sizing: border-box;
    }

    input:focus {
        border-color: #2563eb;
        outline: none;
    }

    .btn-primary {
        background: #007bff;
        color: #fff;
        border: none;
        padding: 10px 14px;
        width: 100%;
        border-radius: 6px;
        margin-top: 16px;
        font-weight: 700;
        cursor: pointer;
        font-size: 15px;
    }

    .btn-primary:hover { background:#005dc1; }

    .helper {
        margin-top: 12px;
        font-size: 13px;
        color:#6b7280;
    }

    .small-link {
        color: #007bff;
        text-decoration: none;
        font-weight: 600;
    }

    .errors {
        color: #dc2626;
        text-align: left;
        margin-bottom: 8px;
        font-size: 13px;
    }

    .small-note {
        font-size: 12px;
        color: #6b7280;
        margin-top: 8px;
        text-align: left;
    }
</style>
</head>
<body>

<div class="card">
    <div class="brand">LoyalHub</div>
    <div class="title">Create a merchant account</div>

    @if ($errors->any())
        <div class="errors">
            <ul style="margin:0; padding-left:18px;">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('merchant.register.submit') }}">
        @csrf

        <label for="name">Business / Merchant Name</label>
        <input type="text" name="name" id="name" value="{{ old('name') }}" required>

        <label for="email">Email address</label>
        <input type="email" name="email" id="email" value="{{ old('email') }}" required>

        <label for="password">Password</label>
        <input type="password" name="password" id="password" required>

        <label for="password_confirmation">Confirm Password</label>
        <input type="password" name="password_confirmation" id="password_confirmation" required>

        <label for="business_address">Business Address (optional)</label>
        <input type="text" name="business_address" id="business_address" value="{{ old('business_address') }}">

        <label for="industry">Industry (optional)</label>
        <input type="text" name="industry" id="industry" value="{{ old('industry') }}">

        <button type="submit" class="btn-primary">Register</button>

        <div class="helper">
            Already have an account?
            <a href="{{ route('merchant.login.form') }}" class="small-link">Sign in</a>
        </div>

        <div class="small-note">
            By registering, you agree to the terms and conditions of LoyalHub.
        </div>
    </form>
</div>

</body>
</html>
