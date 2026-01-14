@extends('customer.layouts.app')
@section('title','Referral')

@section('content')
@php $bg = $bannerUrl ? asset($bannerUrl) : asset('images/default_banner.jpg'); @endphp
<div class="rewards-banner mb-3" style="height:200px;">
  <x-banner :background="$bg">
    <div>
      <h2 class="banner-title">Invite & Earn</h2>
    </div>
  </x-banner>
</div>

<div class="p-3">
  <label class="form-label">Your referral link</label>
  <div class="input-group mb-2">
    <input type="text" class="form-control" id="refLink" value="{{ $refLink }}" readonly>
    <button class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('refLink').value)">Copy</button>
  </div>
  <small class="text-muted">This link includes your phone: <strong>{{ $refPhone ?: '-' }}</strong></small>
  <hr>
    <p class="mt-2">
    Earn <strong>{{ $referrerEarnText }}</strong> when your friend {{ $conditionText }}.
    </p>
    <p class="mt-1">
    Your friend also gets <strong>{{ $refereeEarnText }}</strong>.
    </p>

  <h6>Your successful referrals:</h6>
  <div class="list-group">
    @forelse($success as $r)
      <div class="list-group-item d-flex justify-content-between">
        <div>
          <div>{{ $r->referee_name ?? '-' }} <small class="text-muted">({{ $r->referee_phone ?? '-' }})</small></div>
          <small class="text-muted">Completed: {{ \Carbon\Carbon::parse($r->completed_at)->format('Y-m-d H:i') }}</small>
        </div>
        <span class="badge bg-success align-self-center">Rewarded</span>
      </div>
    @empty
      <div class="text-muted">No referrals yet.</div>
    @endforelse
  </div>
</div>
@endsection
