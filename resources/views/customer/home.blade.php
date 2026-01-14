@extends('customer.layouts.app')

@section('title','Home')

@section('content')

@php
  // merchant context: prefer 'current_merchant_id' (selected merchant), fallback to session merchant_id
  $merchantId = session('current_merchant_id') ?? session('merchant_id') ?? null;
  $portal = \Illuminate\Support\Facades\DB::table('portal_settings')
            ->where('merchant_id', $merchantId)->first();

  $coverUrl = $portal->home_cover_image_url ?? asset('images/default_banner.jpg');
@endphp

<div class="cover" id="pageCover" @if($coverUrl) style="background: url('{{ asset($coverUrl) }}') center/cover no-repeat;" @endif>   

  </div>

  <!-- PROFILE CARD  -->
  <div class="card profile-card d-flex align-items-center">
    <!-- AVATAR -->
    <div id="avatarClickable" style="display:flex; align-items:center; gap:12px; width:100%;">
      <div style="display:flex; align-items:center; width:100%;">
        <div class="avatar me-2" style="flex:0 0 auto; cursor:pointer;">
          @php
            // choose avatar based on available data
            $avatarPath = null;
            if(!empty($customer->avatar)) {
                $avatarPath = $customer->avatar;
            } else {
                if(isset($customer->gender) && $customer->gender === 'female') {
                    $avatarPath = '/images/avatar-female.png';
                } elseif(isset($customer->gender) && $customer->gender === 'male') {
                    $avatarPath = '/images/avatar-male.png';
                } else {
                    $avatarPath = null;
                }
            }
          @endphp

          @if($avatarPath)
            <img src="{{ asset($avatarPath) }}" alt="avatar" style="width:56px;height:56px;border-radius:50%;object-fit:cover;">
          @else
            <div style="width:56px;height:56px;border-radius:50%;background:#f3f4f6;display:flex;align-items:center;justify-content:center;font-weight:700;">
              {{ strtoupper(substr($customer->name,0,1)) }}
            </div>
          @endif
        </div>

        <!-- NAME + badge -->
        <div class="profile-info" style="flex:1; cursor:pointer;">
          <div class="profile-name text-uppercase" id="nameClickable">{{ $customer->name ?? '-' }}</div>
          <div style="margin-top:6px;">
            <span class="badge-member">{{ $customer->member_label }}</span>
          </div>
        </div>

        <!-- REWARDS & POINTS on right -->
        <div style="display:flex; gap:12px; align-items:center; margin-left:12px;">
          <a href="{{ url('/customer/rewards') }}" class="text-center text-decoration-none" style="color:inherit;">
            <div style="font-weight:700;">{{ $customer->rewards_count ?? 0 }}</div>
            <div class="muted" style="font-size:12px;">Rewards</div>
          </a>

          @if($merchantId)
            <a href="{{ route('customer.points', $merchantId) }}" class="text-center text-decoration-none" style="color:inherit;">
              <div style="font-weight:700;">{{ $customer->points ?? 0 }}</div>
              <div class="muted" style="font-size:12px;">Points</div>
            </a>
          @else
            <a href="{{ route('customer.selectMerchant.form') }}" class="text-center text-decoration-none" style="color:inherit;" title="Select a merchant to view points">
              <div style="font-weight:700;">{{ $customer->points ?? 0 }}</div>
              <div class="muted" style="font-size:12px;">Points</div>
            </a>
          @endif
        </div>

      </div>
    </div>
  </div>

  <!-- ANNOUNCEMENTS -->
  @forelse($announcements as $post)
  <div class="card announcement mb-2 announcement-item"
       data-action-type="{{ e($post->action_type) }}"
       data-action-value="{{ e($post->action_value) }}"
       data-title="{{ e($post->title) }}"
       data-body="{{ e($post->body) }}">
    <img src="{{ $post->image_url ? asset($post->image_url) : asset('images/announcement.jpg') }}"
         alt="{{ e($post->title) }}">
  </div>
  @empty
  <div class="card announcement p-3 text-muted">No announcements at this time.</div>
  @endforelse

  <!-- spacer so content not hidden by bottom nav -->
  <div style="height:84px;"></div>

  <!-- PHONE MODAL (Bootstrap) -->
<div class="modal fade" id="phoneModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Customer Contact</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body text-center">
        <p class="mb-2">Phone number:</p>

        <div id="phoneText" class="mb-2" style="font-size:18px; font-weight:600;">
          {{ $customer->phone }}
        </div>

        <!-- BARCODE -->
        <svg id="phoneBarcode"></svg>

        <div class="mt-3">
          <button id="copyPhoneBtn" class="btn btn-outline-secondary btn-sm">
            Copy Phone Number
          </button>
        </div>
      </div>
    </div>
  </div>
</div>

  <!-- announcement modal -->
  <div class="modal fade" id="announcementModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header"><h5 id="announcementModalTitle" class="modal-title"></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body" id="announcementModalBody"></div>
      </div>
    </div>
  </div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.6/dist/JsBarcode.all.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {

  // Show phone modal when avatar or name is clicked
  const avatarClickable = document.getElementById('avatarClickable');
  const nameClickable = document.getElementById('nameClickable');
  const phoneModalEl = document.getElementById('phoneModal');
  const phoneText = document.getElementById('phoneText');
  const copyBtn = document.getElementById('copyPhoneBtn');

  function showPhoneModal() {
    const modal = new bootstrap.Modal(phoneModalEl);
    modal.show();
  }

  avatarClickable?.addEventListener('click', showPhoneModal);
  nameClickable?.addEventListener('click', showPhoneModal);

  copyBtn?.addEventListener('click', function() {
    const txt = phoneText.textContent.trim();
    if (!navigator.clipboard) {
      const input = document.createElement('input');
      input.value = txt;
      document.body.appendChild(input);
      input.select();
      document.execCommand('copy');
      input.remove();
      alert('Phone copied to clipboard');
      return;
    }
    navigator.clipboard.writeText(txt).then(function() {
      copyBtn.textContent = 'Copied';
      setTimeout(()=>copyBtn.textContent='Copy',1200);
    });
  });

  // announcement click handlers
  document.querySelectorAll('.announcement-item').forEach(function(el){
    el.addEventListener('click', function(){
      const type = el.dataset.actionType;
      const val = el.dataset.actionValue;
      const title = el.dataset.title;
      const body = el.dataset.body;

      if (type === 'popup') {
        document.getElementById('announcementModalTitle').textContent = title || '';
        document.getElementById('announcementModalBody').textContent = body || '';
        new bootstrap.Modal(document.getElementById('announcementModal')).show();
      } else if (type === 'internal') {
        if (val && val.startsWith('/')) {
            window.location.href = val;
        } else if (val) {
            window.location.href = val;
        }
      } else if (type === 'external') {
        if (val) window.open(val, '_blank', 'noopener');
      }
    });
  });

});
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const phone = @json($customer->phone);
    let barcodeGenerated = false;

    const phoneModal = document.getElementById('phoneModal');

    phoneModal.addEventListener('shown.bs.modal', function () {
        if (!barcodeGenerated) {
            JsBarcode("#phoneBarcode", phone, {
                format: "CODE128",
                lineColor: "#000",
                width: 2,
                height: 80,
                displayValue: false
            });
            barcodeGenerated = true;
        }
    });

    document.getElementById('copyPhoneBtn').addEventListener('click', function () {
        navigator.clipboard.writeText(phone);
        this.textContent = 'Copied!';
        setTimeout(() => this.textContent = 'Copy Phone Number', 1500);
    });
});
</script>
@endpush
