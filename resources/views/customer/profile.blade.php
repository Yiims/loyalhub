{{-- resources/views/customer/profile.blade.php --}}
@extends('customer.layouts.app')

@section('title','Profile')

@section('content')
@php
  // expects:
  // - $customer : Customer model instance (id, name, email, phone, gender, birthdate)
  // - $customerPoints : integer (optional)
  // - $bannerUrl : optional custom banner image url
  // merchant context: prefer 'current_merchant_id' (selected merchant), fallback to session merchant_id
  $merchantId = session('current_merchant_id') ?? session('merchant_id') ?? null;

@endphp

<div class="container-fluid px-0">

  {{-- Banner (reuse component) --}}
  <div id="profileBanner" class="rewards-banner">
    @php $bg = $bannerUrl ?? asset('images/default_banner.jpg'); @endphp

    <x-banner :background="$bg">
      {{-- Banner content (name + email + small avatar placeholder) --}}
      <div class="d-flex flex-column align-items-center">
        <div class="avatar-placeholder" aria-hidden>
          {{-- optional: render avatar svg or initial --}}
          <div class="avatar-initial">{{ strtoupper(substr($customer->name ?? 'U',0,1)) }}</div>
        </div>

        <h2 class="banner-title" style="margin-top:10px;">{{ strtoupper($customer->name ?? 'User') }}</h2>
        <div class="banner-sub" style="opacity:0.9; font-size:20px;">{{ $customer->email ?? '-' }}</div>

       
      </div>

      @slot('actions')
        <form method="GET" action="{{ route('customer.logout') }}">
          @csrf
          <button class="btn btn-logout btn-sm" type="submit" aria-label="Logout"><i class="bi bi-box-arrow-right"></i></button>
        </form>
      @endslot
    </x-banner>
  </div>

   {{-- small card under the banner with 3 actions - kept inside banner slot so it visually overlaps --}}
  <div class="banner-action-card">
          <a href="{{ route('customer.referral.index') }}" class="ba-item">
            <i class="bi bi-people"></i>
            <div>Share to Earn!</div>
          </a>
          <a href="{{ route('customer.points', $merchantId) }}" class="ba-item">
            <i class="bi bi-coin"></i>
            <div>My Points</div>
          </a>
          <a href="{{ route('customer.myrewards') }}" class="ba-item">
            <i class="bi bi-gift"></i>
            <div>My Rewards</div>
          </a>
        </div>

  {{-- Profile form --}}
  <div class="profile-wrap  mt-3">
    @if ($errors->any())
      <div class="alert error mb-3">
        <ul class="mb-0">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
      </div>
    @endif
    @if (session('success'))
      <div class="alert success mb-3">{{ session('success') }}</div>
    @endif

    <div class="card profile-card p-3">
      <h5 class="mb-2">My Profile</h5>

      <form method="POST" action="{{ route('customer.updateProfile') }}">
        @csrf
        @method('PUT')

        <div class="mb-2">
          <label class="form-label">Name:</label>
          <input name="name" type="text" class="form-control" value="{{ old('name', $customer->name ?? '') }}" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Email:</label>
          <input name="email" type="email" class="form-control" value="{{ $customer->email ?? '' }}" readonly>
        </div>

        <div class="mb-2">
          <label class="form-label">Phone number</label>
          <input name="phone" type="tel" class="form-control" value="{{ old('phone', $customer->phone ?? '') }}">
        </div>

        <div class="mb-2">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-control">
            <option value="">-</option>
            <option value="male" {{ (old('gender', $customer->gender ?? '') === 'male') ? 'selected' : '' }}>Male</option>
            <option value="female" {{ (old('gender', $customer->gender ?? '') === 'female') ? 'selected' : '' }}>Female</option>
          </select>
        </div>

        <div class="mb-2">
          <label class="form-label">Date of Birth</label>
          {{-- if birthdate exists, show as readonly; else allow input --}}
          <input id="birthdate" name="birthdate" type="date" class="form-control"
                 value="{{ old('birthdate', optional($customer->birthdate)->format('Y-m-d') ?? $customer->birthdate ?? '') }}"
                 @if(!empty($customer->birthdate)) readonly @endif
                 >
          @if(!empty($customer->birthdate))
            <div class="form-text">Birthday cannot be changed after it has been entered.</div>
          @endif
        </div>

        <div class="d-flex justify-content-end">
          <button type="submit" class="btn btn-primary">Update</button>
        </div>
      </form>
    </div>
  </div>

</div>
@endsection

@push('styles')
<style>
/* Banner avatar placeholder inside banner (small round) */
.avatar-placeholder { width:64px; height:64px; border-radius:50%; background:rgba(255,255,255,0.15); display:flex; align-items:center; justify-content:center; }
.avatar-initial { color:#fff; font-weight:700; font-size:20px; }

/* small card overlapping the banner */
.banner-action-card {
  margin-top:-35px;
  margin-bottom:50px;
  margin-inline-start: 7px;
  display:flex;
  gap:18px;
  justify-content:center;
  align-items:center;
  background: rgba(255,255,255,0.9);
  color:#111;
  border-radius:12px;
  padding:10px 12px;
  transform: translateY(16px);
  box-shadow: 0 8px 18px rgba(0,0,0,0.06);
  max-width:390px;
  width:100%;
  border: solid 1px rgb(213, 213, 213);
}
.banner-action-card .ba-item { text-align:center; text-decoration:none; color:inherit; display:flex; flex-direction:column; gap:6px; align-items:center; width:115px; }
.banner-action-card .ba-item i { font-size:20px; }

/* profile card */
.profile-wrap { padding-bottom:120px; } /* bottom spacing for bottom nav */
.profile-card { border: none; box-shadow: 0 8px 26px rgba(0,0,0,0.06); background:#fff; }

/* buttons */
.btn-logout { background:#fff; color:#333; border-radius:8px; padding:6px 8px; border:none; }

/* ensure banner title style (if not already in component styles) */
.banner-title { color:#fff; }

/* small helpers */
.form-label { font-size:13px; color:#6b7280; }

/* mobile fine-tune */
@media (max-width:420px) {
  .banner-action-card .ba-item { width:95px; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  // if birthdate has a value and is readonly, disable pointer events to prevent editing on some mobile browsers
  const bd = document.getElementById('birthdate');
  if (bd && bd.readOnly) {
    bd.addEventListener('focus', function(){ this.blur(); });
    bd.style.cursor = 'not-allowed';
  }
});
</script>
@endpush
