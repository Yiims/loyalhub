@extends('customer.layouts.app')

@section('title','Claimed Reward')

@section('content')
@php
  // $redemption, $reward, $imgSrc, $imgDefault, $status passed by controller
@endphp

{{-- <style>
  /* hide global bottom nav to avoid double bottom bars */
  .bottom-nav-wrapper { display:none !important; }

  /* reserve space for sticky bottom bar so content won't be hidden */
  .phone-body { padding-bottom: 140px; }

  /* top bar sticky and above everything important */
  .redeem-topbar {
    position: sticky;
    top: 0;
    z-index: 1200; /* important: higher than bottom bar/modal backdrop */
    background: #fff;
    border-bottom:1px solid rgba(0,0,0,0.06);
  }
  .redeem-topbar .inner { height:56px; display:flex; align-items:center; padding:8px 12px; }

  .redeem-image { width:100%; border-radius:10px; overflow:hidden; }
  .redeem-image img { display:block; width:100%; object-fit:cover; max-height:420px; }

  /* fixed bottom action bar anchored to viewport */
  .redeem-bottombar {
    position: fixed; /* make it stick to the viewport bottom */
    left: 0;
    right: 0;
    bottom: env(safe-area-inset-bottom, 0); /* respect iOS safe area */
    z-index: 1100; /* below topbar (1200) but above normal content */
    pointer-events: none; /* allow clicks to pass through except inner */
    padding: 12px;
    background: transparent;
  }
  /* center and limit width so it matches the phone frame */
  .redeem-bottombar .inner {
    pointer-events: auto; /* enable clicks on the controls inside */
    max-width: 420px;     /* match phone frame width you use */
    margin: 0 auto;
    padding: 8px;
  }

  .btn-use { min-width: 160px; padding: 12px 18px; border-radius:10px; font-weight:600; }

  /* modal style small */
  .redeem-modal .modal-content { border-radius:12px; overflow:hidden; }

  /* ensure Bootstrap modal backdrop stacks above bottom bar */
  .modal-backdrop { z-index: 1300 !important; } /* higher than topbar and bottom bar */
  .modal { z-index: 1350 !important; }
</style> --}}
<style>
  /* hide global bottom nav to avoid double bottom bars */
  .bottom-nav-wrapper { display:none !important; }
  .phone-body { padding-bottom: 0px; } /* reserve space for sticky bottom bar */

  /* top bar sticky */
  .redeem-topbar { position: sticky; top:0; z-index:900; background:#fff; border-bottom:1px solid rgba(0,0,0,0.06); }
  .redeem-topbar .inner { height:56px; display:flex; align-items:center; padding:8px 12px; }

  .redeem-image { width:100%; border-radius:10px; overflow:hidden; }
  .redeem-image img { display:block; width:100%; object-fit:cover; max-height:420px; }

  /* bottom action bar */
  .redeem-bottombar {
    position: sticky;
    left:0; right:0; bottom:0;
    z-index:950;
    padding:12px;
    pointer-events:none;
  }
  .redeem-bottombar .inner { pointer-events:auto; max-width:100%; margin:0 auto; padding:8px; }

  .btn-use { min-width: 160px; padding: 12px 18px; border-radius:10px; font-weight:600; }

  /* modal style small */
  .redeem-modal .modal-content { border-radius:12px; overflow:hidden; }
</style>

<!-- top bar -->
<div class="redeem-topbar">
  <div class="inner">
    <a href="{{ url('/customer/my-rewards') }}" class="me-2 text-decoration-none" style="color:#333;">
      <i class="bi bi-arrow-left" style="font-size:20px;"></i>
    </a>
    <div style="flex:1; text-align:center; font-weight:600;">Claimed Reward</div>
    <div style="width:32px;"></div>
  </div>
</div>

<div class="container-fluid px-3 pt-2 pb-4">
  <!-- image -->
  <div class="mb-3 redeem-image">
    <img src="{{ $imgSrc }}" onerror="this.src='{{ $imgDefault }}'" alt="{{ $reward->title ?? 'Reward' }}">
  </div>

  <!-- title + expiry -->
  <div class="mb-3">
    <h5 style="margin:0 0 6px 0;">{{ $reward->title ?? 'Reward' }}</h5>

    <div class="card p-2 mb-3" style="border-radius:10px;">
      @if(!empty($redemption->expiry_date))
        <div><strong>Expires on</strong></div>
        <div class="muted small">{{ \Carbon\Carbon::parse($redemption->expiry_date)->format('d M, Y h:i A') }}</div>
      @else
        <div class="muted small">No expiry</div>
      @endif
    </div>

    <div style="font-weight:600; margin-bottom:6px;">Description</div>
    <div class="text-muted" style="white-space:pre-line;">{{ $reward->description ?? '-' }}</div>
  </div>

  <!-- T&Cs -->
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

  <!-- spacer -->
  <div style="height:110px;"></div>
</div>

<!-- bottom bar -->
<div class="redeem-bottombar">
  <div class="inner">
    <div style="display:flex; gap:10px; align-items:center;">
      <div style="flex:1;">
        <div style="font-size:13px; color:#666;">Status:
          @if($status === 'pending')
            <strong style="color:#1f6feb;">Pending</strong>
          @elseif($status === 'used')
            <strong style="color:#0f8a3b;">Used</strong>
          @elseif($status === 'expired')
            <strong style="color:#c0392b;">Expired</strong>
          @else
            <strong>{{ ucfirst($status) }}</strong>
          @endif
        </div>
      </div>

      <div>
        @php
          $disabled = ($status === 'used' || $status === 'expired');
        @endphp

        @if(!$disabled)
          <form method="POST" action="{{ route('customer.redeem.use', $redemption->id) }}">
            @csrf
            <button class="btn btn-success btn-use" type="submit">Use Now</button>
          </form>
        @else
          <button class="btn btn-light btn-use" disabled>
            @if($status === 'used') Already used @elseif($status === 'expired') Expired @else {{ ucfirst($status) }} @endif
          </button>
        @endif
      </div>
    </div>
  </div>
</div>

<!-- Redeem Code Modal (Bootstrap) -->
<div class="modal fade redeem-modal" id="redeemCodeModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <div style="text-align:center;">
        <div style="width:72px;height:72px;border-radius:50%;background:#e6fff0;margin:0 auto 12px;display:flex; align-items:center;justify-content:center;">
          <i class="bi bi-qr-code" style="font-size:26px;color:#0f8a3b;"></i>
        </div>

        <h5>Redeem Voucher</h5>
        <p class="muted small">This is the code for your voucher.</p>
        <div class="card p-3 mt-2" style="border-radius:10px;">
          <div class="text-center"
              style="font-weight:700;font-size:18px;"
              id="modalRedeemCode">
            {{ session('redeem_code') ?? '' }}
          </div>

          <!-- BARCODE -->
          <div class="text-center">
            <svg id="redeemBarcode"></svg>
          </div>

          <div class="d-flex gap-2 mt-3">
            <div style="flex:0 0 80px;">
              <img src="{{ $imgSrc }}" style="width:100%;border-radius:6px;"/>
            </div>
            <div style="flex:1;">
              <div style="font-weight:700;">{{ $reward->title ?? '' }}</div>
              <div class="text-muted small">{{ \Illuminate\Support\Str::limit($reward->description ?? '', 80) }}</div>
              <div class="text-muted small mt-2">Status: <span style="color:#1f6feb;">Pending</span></div>
            </div>
          </div>

        </div>
        <div class="mt-3">
          <button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
  // T&C toggle
  const tgl = document.getElementById('toggleTnc');
  const tncBody = document.getElementById('tncBody');
  const tncIcon = document.getElementById('tncIcon');

  tgl?.addEventListener('click', function(){
    if (tncBody.style.display === 'none' || tncBody.style.display === '') {
      tncBody.style.display = 'block';
      tncIcon.classList.remove('bi-chevron-down'); tncIcon.classList.add('bi-chevron-up');
    } else {
      tncBody.style.display = 'none';
      tncIcon.classList.remove('bi-chevron-up'); tncIcon.classList.add('bi-chevron-down');
    }
  });

  // If server flashed a redeem_code present in session, show the modal
  @if(session('redeem_code'))
    var modal = new bootstrap.Modal(document.getElementById('redeemCodeModal'));
    modal.show();
  @endif
});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const redeemCode = @json(session('redeem_code'));
    let barcodeGenerated = false;

    const redeemModal = document.getElementById('redeemCodeModal');

    redeemModal.addEventListener('shown.bs.modal', function () {
        if (!barcodeGenerated && redeemCode) {
            JsBarcode("#redeemBarcode", redeemCode, {
                format: "CODE128",
                lineColor: "#000",
                width: 2,
                height: 80,
                displayValue: false
            });
            barcodeGenerated = true;
        }
    });
});
</script>
@endpush
@endsection
