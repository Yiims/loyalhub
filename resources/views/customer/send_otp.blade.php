{{-- resources/views/customer/send_otp.blade.php --}}
@extends('customer.layouts.app')

@section('title', 'LoyalHub - Customer Portal')

@section('content')
<div class="phone-screen">
  <div class="phone-body auth-phone-body">
    <div class="auth-wrap">
      <div class="card auth-card" role="main" aria-labelledby="brand-title">
        <div class="brand">
          <h1 id="brand-title">LoyalHub — Customer Portal</h1>
          <p class="muted">Login / Sign up by keying in your email address</p>
        </div>

        {{-- errors / flashes --}}
        @if ($errors->any())
          <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
        @endif
        @if (session('status'))
          <div class="alert success">{{ session('status') }}</div>
        @endif

        <form method="post" action="{{ route('customer.sendOtp') }}">
          @csrf
          <label for="email">Email:</label>
          <input id="email" name="email" type="email" placeholder="example@email.com"
                 value="{{ old('email') ?? session('email') ?? '' }}" required />

          <button type="submit" class="btn-primary">Login</button>
        </form>

        <div class="meta">
          <small>By continuing, you agree to the Terms & Conditions and Privacy Policy.</small>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
/* Phone-frame aware layout: keeps content inside phone body and centered */
.phone-screen { width:100%; }
.auth-phone-body {
  /* allow the app layout's phone container to scroll while centering this card */
  display:flex;
  align-items:center;
  justify-content:center;
  min-height: calc(100vh - 0px); /* use available phone body height */
  padding: 22px 12px;
  box-sizing:border-box;
}

.bottom-nav-wrapper { display:none !important; }

/* Card */
.auth-wrap { width:100%; max-width:420px; }
.auth-card {
  background:#fff;
  border-radius:12px;
  padding:26px;
  box-shadow:0 8px 26px rgba(0,0,0,0.08);
  box-sizing:border-box;
}

/* Brand */
.brand { text-align:center; margin-bottom:12px; }
.brand h1 { margin:0; font-size:18px; font-weight:700; color:#111; }
.brand .muted { margin:8px 0 0; color:#6b7280; font-size:13px; }

/* Form */
label { display:block; font-size:13px; margin-top:8px; color:#6b7280; }
input[type="email"] {
  width:100%;
  padding:12px 14px;
  margin-top:6px;
  border-radius:8px;
  border:1px solid #e6e6e6;
  font-size:15px;
  background:#fafafa;
  box-sizing:border-box;
  outline:none;
}
input[type="email"]:focus { box-shadow:0 0 0 4px rgba(75,45,40,0.06); border-color:rgba(75,45,40,0.18); }

.btn-primary {
  display:block;
  width:100%;
  background:#034afe;
  color:#fff;
  border:none;
  padding:12px 14px;
  border-radius:8px;
  margin-top:14px;
  font-weight:700;
  cursor:pointer;
}

/* small helpers */
.meta { margin-top:12px; text-align:center; color:#6b7280; font-size:12px; }

/* alerts */
.alert { padding:10px 12px; border-radius:8px; margin-bottom:12px; font-size:14px; }
.alert.error { background:#ffe8e8; color:#9b1b1b; }
.alert.success { background:#e8fff0; color:#0a7a37; }

/* mobile fine-tune */
@media (max-width:420px) {
  .auth-card { padding:18px; }
}
</style>
@endpush
