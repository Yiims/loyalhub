{{-- resources/views/customer/rewards/show.blade.php --}}
@extends('customer.layouts.app')

@section('title','Reward Details')

@section('content')
@php
  // expected from controller:
  // $reward, $imgSrc, $imgDefault, $customerPoints, $claimable, $cost
  //
  // optional: controller may pass $hasRedeemed (bool) to avoid DB lookup in view
@endphp

{{-- hide the global bottom nav for this view (simple approach) --}}
<style>
  .bottom-nav-wrapper { display:none !important; }
  /* ensure phone-body has bottom padding so our sticky bottom bar does not overlap content */
  .phone-body { padding-bottom: 0px; }

  /* small modal adjustments (optional) */
  .confirm-modal .modal-content { border-radius:12px; overflow:hidden; }
</style>

<!-- Fixed top bar (inside phone-screen) -->
<div style="position:sticky; top:0; z-index:800; background:#fff; border-bottom:1px solid rgba(0,0,0,0.06);">
  <div class="d-flex align-items-center" style="height:56px; padding:8px 12px;">
    <a href="{{ url()->previous() ?: route('customer.rewards') }}" class="me-2 text-decoration-none" style="color:#333;">
      <i class="bi bi-arrow-left" style="font-size:20px;"></i>
    </a>
    <div style="flex:1; text-align:center; font-weight:600;">Reward Details</div>
    <div style="width:32px;"></div>
  </div>
</div>

<div class="container-fluid px-3 pt-2 pb-4">
  <!-- reward image -->
  <div class="mb-3">
    <div style="width:100%; border-radius:10px; overflow:hidden; background:#fff;">
      <img src="{{ $imgSrc }}" onerror="this.src='{{ $imgDefault }}'" alt="{{ $reward->title }}" style="width:100%; display:block; object-fit:cover; max-height:260px;">
    </div>
  </div>

  <!-- title + points -->
  <div class="mb-3">
    <h5 style="margin:0 0 6px 0;">{{ $reward->title }} @if($cost) <span style="font-weight:600; color:#666; font-size:14px;">({{ number_format($cost) }} POINTS)</span> @endif</h5>

    <div class="card p-2" style="background: linear-gradient(90deg,#eef7ff,#f2fff4); border-radius:10px;">
      <div class="d-flex align-items-center">
        <i class="bi bi-coin" style="font-size:18px; margin-right:10px; color:#1f6feb;"></i>
        <div>
          <div style="font-weight:600; color:#1f6feb;">{{ number_format($cost) }} Points</div>
          <div class="muted small">Available redemption option</div>
        </div>
      </div>
    </div>
  </div>

  <!-- description -->
  <div class="mb-3">
    <div style="display:flex; gap:10px; align-items:flex-start;">
      <i class="bi bi-info-circle" style="font-size:20px; margin-top:6px;"></i>
      <div>
        <div style="font-weight:600; margin-bottom:6px;">Description</div>
        <div class="text-muted" style="white-space:pre-line;">{{ $reward->description ?? '-' }}</div>
      </div>
    </div>
  </div>

  <!-- T&Cs expandable -->
  <div class="mb-5">
    <div class="card" style="border-radius:10px; overflow:hidden;">
      <div class="card-body p-2">
        <button id="toggleTnc" class="btn btn-sm btn-light w-100 text-start d-flex justify-content-between align-items-center" type="button">
          <span style="font-weight:600;">Terms & Conditions</span>
          <i class="bi bi-chevron-down" id="tncIcon"></i>
        </button>

        <div id="tncBody" style="display:none; margin-top:10px; max-height:300px; overflow:auto;" class="text-muted small">
          {!! nl2br(e($reward->terms ?? ($reward->terms_and_conditions ?? 'No terms provided'))) !!}
        </div>
      </div>
    </div>
  </div>

  <!-- spacer to leave place for bottom bar -->
  <div style="height:96px;"></div>
</div>

@php
  // Determine single-redemption and whether customer has redeemed it.
  $isSingle = (bool)($reward->single_redemption ?? $reward->singleRedeem ?? 0);

  // Use controller-passed flag if available
  $alreadyRedeemed = $hasRedeemed ?? null;

  // Fallback: do a lightweight DB check if no flag provided and customer is logged in
  if (is_null($alreadyRedeemed)) {
      $alreadyRedeemed = false;
      $custId = session('customer_id');
      if ($isSingle && $custId) {
          try {
              $alreadyRedeemed = \Illuminate\Support\Facades\DB::table('redemptions')
                  ->where('merchant_id', $reward->merchant_id)
                  ->where('customer_id', $custId)
                  ->where('reward_id', $reward->id)
                  ->exists();
          } catch (\Exception $e) {
              // in case table missing or DB error, default to false
              $alreadyRedeemed = false;
          }
      }
  }
@endphp

<!-- fixed bottom action bar (inside phone-screen) -->
<div style="position:sticky; bottom:0; z-index:800; background:#fff; border-top:1px solid rgba(0,0,0,0.06);">
  <div style="max-width:100%; margin:0 auto; padding:10px; background:transparent; pointer-events: auto;">
    <div style="display:flex; gap:10px; align-items:center;">
      <div style="flex:1;">
        @if($claimable)
          <div style="font-size:13px; color:#333;">You have <strong>{{ number_format($customerPoints) }} pts</strong></div>
        @else
          <div style="font-size:13px; color:#666;">You have <strong>{{ number_format($customerPoints) }} pts</strong></div>
        @endif
      </div>

      <div>
        @if($isSingle && $alreadyRedeemed)
          {{-- Single redemption: already redeemed --}}
          <div style="min-width:220px;">
            <button class="btn btn-light w-100" style="min-width:160px; color:#666; background:#f5f5f5;" disabled>
              You can only redeem this reward once
            </button>
          </div>
        @else
          @if($claimable)
            {{-- The actual form that will be submitted. Keep it but do not submit directly; JS will submit it on confirm --}}
            <form id="redeemForm" method="POST" action="{{ route('customer.redeem') }}">
              @csrf
              <input type="hidden" name="reward_id" value="{{ $reward->id }}">
              <button id="redeemConfirmBtn" class="btn btn-primary" type="button" style="min-width:160px;">
                Redeem
              </button>
            </form>
          @else
            <button class="btn btn-light" style="min-width:160px; color:#666; background:#eee;" disabled>Insufficient Points</button>
          @endif
        @endif
      </div>
    </div>
  </div>
</div>

{{-- Confirmation modal --}}
<div class="modal fade confirm-modal" id="confirmRedeemModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <div style="text-align:center;">
        <h5>Confirm Redemption</h5>
        <p class="muted small">You're about to redeem the following reward.</p>

        <div class="card p-3 mt-2" style="border-radius:10px;">
          <div class="text-start">
            <div style="font-weight:700;">{{ $reward->title ?? '' }}</div>
            <div class="text-muted small">{{ \Illuminate\Support\Str::limit($reward->description ?? '', 120) }}</div>
            <div class="mt-2" style="font-weight:600;">Cost: {{ number_format($cost ?? 0) }} pts</div>
          </div>
        </div>

        <div class="d-flex gap-2 mt-3 justify-content-center">
          <button id="confirmRedeemBtn" class="btn btn-primary">Confirm</button>
          <button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  // T&C toggle
  const tgl = document.getElementById('toggleTnc');
  const tncBody = document.getElementById('tncBody');
  const tncIcon = document.getElementById('tncIcon');

  tgl?.addEventListener('click', function(){
    if (tncBody.style.display === 'none' || tncBody.style.display === '') {
      tncBody.style.display = 'block';
      tncIcon.classList.remove('bi-chevron-down');
      tncIcon.classList.add('bi-chevron-up');
    } else {
      tncBody.style.display = 'none';
      tncIcon.classList.remove('bi-chevron-up');
      tncIcon.classList.add('bi-chevron-down');
    }
  });

  // Redeem confirmation flow
  const confirmModalEl = document.getElementById('confirmRedeemModal');
  const confirmModal = confirmModalEl ? new bootstrap.Modal(confirmModalEl, { keyboard:true }) : null;
  const confirmActionBtn = document.getElementById('confirmRedeemBtn');
  const redeemForm = document.getElementById('redeemForm');

  // Show confirmation modal when user clicks Redeem
  document.getElementById('redeemConfirmBtn')?.addEventListener('click', function(e){
    if (confirmModal) confirmModal.show();
  });

  // When user confirms, submit the form
  confirmActionBtn?.addEventListener('click', function(){
    // optional: disable confirm button to prevent double-click
    confirmActionBtn.disabled = true;
    confirmActionBtn.innerText = 'Processing...';
    if (redeemForm) redeemForm.submit();
  });

  // If session has a success/error flash from previous submission we may want to show a toast (optional)
  @if(session('success'))
    // simple alert - replace with nicer toast if you have one
    setTimeout(function(){ alert("{{ addslashes(session('success')) }}"); }, 250);
  @endif

});
</script>
@endpush

@endsection
