{{-- resources/views/customer/verify.blade.php --}}
@extends('customer.layouts.app')

@section('title', 'LoyalHub - Verify')

@section('content')
<div class="phone-screen">
  <div class="phone-body auth-phone-body">
    <div class="auth-wrap">
      <div class="card auth-card">
        <div class="brand">
          <h1>LoyalHub — Customer Portal</h1>
          <p class="muted">Enter Verification Code</p>
        </div>

        @if ($errors->any())
          <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
        @endif

        <p style="text-align:center;color:#6b7280;margin:6px 0 12px;">
          Your verification code has been sent to <strong>{{ session('email') ?? old('email') ?? '' }}</strong>
        </p>

        <form id="verifyForm" method="post" action="{{ route('customer.verify') }}">
          @csrf
          <input type="hidden" name="email" value="{{ session('email') ?? old('email') ?? '' }}">

          <label for="otp">Verification Code:</label>
          <div class="otp-row" aria-label="Verification code">
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="0" />
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="1" />
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="2" />
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="3" />
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="4" />
            <input inputmode="numeric" pattern="[0-9]*" maxlength="1" class="otp-box" data-index="5" />
          </div>

          <input type="hidden" name="code" id="codeField" value="{{ old('code') ?? '' }}">

          <button type="submit" class="btn-primary">Verify</button>
        </form>

        <div class="resend" style="text-align:center;margin-top:10px;">
          <form id="resendForm" method="post" action="{{ route('customer.sendOtp') }}">
            @csrf
            <input type="hidden" name="email" value="{{ session('email') ?? old('email') ?? '' }}">
            <button type="button" id="resendBtn" class="link-btn">Didn't receive code? Resend</button>
          </form>
        </div>

        <div style="text-align:center;margin-top:10px;">
          <a href="{{ route('customer.login') }}" class="back-email">Change email / go back</a>
        </div>

      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
/* Use the phone-frame friendly container from send_otp */
.auth-phone-body {
  display:flex;
  align-items:center;
  justify-content:center;
  min-height: calc(100vh - 0px);
  padding: 18px 12px;
  box-sizing:border-box;
}
.bottom-nav-wrapper { display:none !important; }
.auth-wrap { width:100%; max-width:480px; }
.auth-card {
  background:#fff;
  border-radius:12px;
  padding:22px;
  box-shadow:0 8px 20px rgba(0,0,0,0.08);
  box-sizing:border-box;
}

.brand { text-align:center; margin-bottom:8px; }
.brand h1 { margin:0; font-size:18px; font-weight:700; }
.brand .muted { color:#6b7280; margin-top:6px; }

/* OTP */
.otp-row { display:flex; gap:8px; justify-content:center; margin:12px 0; }
.otp-box {
  width:44px; height:44px; border-radius:8px;
  border:1px solid #e6e6e6; background:#fafafa;
  text-align:center; font-weight:700; font-size:20px; line-height:44px;
  outline:none;
}
.otp-box:focus { border-color:#0b5ed7; box-shadow:0 0 0 4px rgba(11,94,215,0.08); }

/* buttons */
.btn-primary { display:block; width:100%; background:#034afe; color:#fff; border:none; padding:12px; border-radius:8px; margin-top:8px; font-weight:700; cursor:pointer; }
.link-btn { background:none; border:none; color:#0b5ed7; font-weight:600; cursor:pointer; padding:6px; }

.back-email { color:#6b7280; font-size:13px; text-decoration:none; }

/* alerts */
.alert { padding:10px 12px; border-radius:8px; margin-bottom:12px; font-size:14px; text-align:center; }
.alert.error { background:#ffe8e8; color:#9b1b1b; }

/* responsive */
@media (max-width:420px) {
  .auth-card { padding:16px; }
  .otp-box { width:40px; height:40px; line-height:40px; font-size:18px; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const boxes = Array.from(document.querySelectorAll('.otp-box'));
  const codeField = document.getElementById('codeField');
  const form = document.getElementById('verifyForm');

  boxes.forEach((b, i) => {
    b.addEventListener('input', (e) => {
      const v = e.target.value.replace(/\D/g,'').slice(0,1);
      e.target.value = v;
      if (v && i < boxes.length - 1) boxes[i+1].focus();
      collectCode();
    });
    b.addEventListener('keydown', (e) => {
      if (e.key === 'Backspace' && !e.target.value && i > 0) {
        boxes[i-1].focus();
      } else if (e.key === 'ArrowLeft' && i>0) {
        boxes[i-1].focus();
      } else if (e.key === 'ArrowRight' && i<boxes.length-1) {
        boxes[i+1].focus();
      }
    });
    b.addEventListener('paste', (e) => {
      e.preventDefault();
      const text = (e.clipboardData || window.clipboardData).getData('text').replace(/\D/g,'').slice(0,6);
      for (let j=0; j<boxes.length; j++) boxes[j].value = text[j] || '';
      collectCode();
    });
  });

  function collectCode(){
    codeField.value = boxes.map(b => b.value || '').join('');
  }

  form.addEventListener('submit', function(e){
    collectCode();
    if (!codeField.value || codeField.value.length < 6) {
      e.preventDefault();
      alert('Please enter the 6-digit verification code.');
    }
  });

  document.getElementById('resendBtn')?.addEventListener('click', function(){
    document.getElementById('resendForm').submit();
  });

  // autofocus first empty box
  (function focusFirst(){
    for (let b of boxes) {
      if (!b.value) { b.focus(); return; }
    }
    boxes[boxes.length-1].focus();
  })();
});
</script>
@endpush
