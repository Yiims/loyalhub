{{-- resources/views/customer/select_merchant.blade.php --}}
@extends('customer.layouts.app')

@section('title','Select Merchant')

@section('content')
@php
@endphp

<div class="phone-screen">
  <div class="phone-body auth-phone-body">
    <div class="auth-wrap">
      <div class="card auth-card" role="main" aria-labelledby="select-title">
        <h2 id="select-title" class="mb-1">Select Merchant</h2>
        <p class="muted">Choose which merchant you want to access</p>

        {{-- show validation / flash --}}
        @if ($errors->any())
          <div class="alert error">{{ implode(' ', $errors->all()) }}</div>
        @endif
        @if (session('success'))
          <div class="alert success">{{ session('success') }}</div>
        @endif

        <div class="mt-3">
          {{-- Optional Referrer Phone --}}
        <div class="mt-3 mb-2">
          @php
          $hasReferral = session()->has('referral.referrer_phone') || request()->has('ref');
        @endphp

        <input id="refPhone" type="tel" class="form-control"
              name="referrer_phone"
              form="merchantForm"
              value="{{ old('referrer_phone')
                        ?? session('referral.referrer_phone')
                        ?? request('ref') }}"
              {{ $hasReferral ? 'readonly' : '' }}>

        <small class="text-muted">
          {{ $hasReferral
              ? 'You were referred by this number.'
              : 'Optional: enter your friend’s phone number.' }}
        </small>


        </div>
          <label for="merchantSearch" class="form-label">Search merchants</label>
          <input id="merchantSearch" type="search" class="form-control" placeholder="Search by merchant name or industry">
          
          @if(session()->has('referral.merchant_id'))
            <div class="alert success">
              Merchant was selected via referral link.
            </div>
          @endif

          <div class="dropdown-list mt-2" id="merchantList" role="listbox" tabindex="0" aria-label="Merchant list">
            @foreach($merchants as $m)
              @php
                $logo = $m->logo_url ?? null;
              @endphp
              <button type="button" class="merchant-item" data-id="{{ $m->id }}" data-name="{{ e($m->name) }}" data-industry="{{ e($m->industry ?? '') }}">
                <div class="mi-left">
                  @if($logo)
                    <img src="{{ $logo }}" alt="{{ $m->name }}" onerror="this.style.display='none'">
                  @else
                    <div class="mi-placeholder">{{ strtoupper(substr($m->name,0,1)) }}</div>
                  @endif
                </div>
                <div class="mi-body">
                  <div class="mi-title">{{ $m->name }}</div>
                  <div class="mi-sub">{{ $m->industry ?? '' }}</div>
                </div>
              </button>
            @endforeach
          </div>

          <form id="merchantForm" method="post" action="{{ route('customer.selectMerchant') }}" class="mt-3">
            @csrf
            <input type="hidden" name="merchant_id" id="merchant_id" value="{{ old('merchant_id') ?? '' }}">
            <div class="selected-summary mb-2" id="selectedSummary" style="display: none;">
              <strong>Selected:</strong> <span id="selectedText"></span>
            </div>

            <button id="enterMerchantBtn" type="submit" class="btn-primary w-100" disabled>Enter Merchant Portal</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
{{-- New-customer modal: shown when $isNewCustomer === true. --}}
@if(!isset($isNewCustomer)) @php $isNewCustomer = false; @endphp @endif

<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-hidden="true" @if($isNewCustomer) data-show="1" @endif>
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content p-3">
      <div class="modal-header pb-0">
        <h5 class="modal-title">Tell us about yourself</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <form id="newCustomerForm" method="post" action="{{ route('customer.registerAndSelectMerchant') }}">
        @csrf
        <input type="hidden" name="email" value="{{ session('email') ?? old('email') ?? '' }}">

        <div class="modal-body">
          <div class="mb-2">
            <label class="form-label">Full name</label>
            <input name="name" type="text" class="form-control" required value="{{ old('name') ?? '' }}">
          </div>

          <div class="mb-2">
            <label class="form-label">Phone number</label>
            <input name="phone" type="tel" class="form-control" required value="{{ old('phone') ?? '' }}">
          </div>

          <div class="mb-2">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-control" required>
              <option value="">Select gender</option>
              <option value="">-</option>
            <option value="male" {{ (old('gender', $customer->gender ?? '') === 'male') ? 'selected' : '' }}>Male</option>
            <option value="female" {{ (old('gender', $customer->gender ?? '') === 'female') ? 'selected' : '' }}>Female</option>
            </select>
          </div>

          <div class="mb-2">
            <label class="form-label">Birthday</label>
            <input name="birthdate" type="date" class="form-control" value="{{ old('birthdate') ?? '' }}">
          </div>
        </div>

        <div class="modal-footer">
          <input type="hidden" id="modal_selected_merchant_id" name="merchant_id" value="">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn-primary">Continue</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endsection



@push('styles')
<style>
/* Mirror send_otp page styles so this view fits in the phone frame */
.phone-screen { width:100%; }
.auth-phone-body {
  display:flex;
  align-items:center;
  justify-content:center;
  min-height: calc(100vh - 0px);
  padding: 22px 12px;
  box-sizing:border-box;
}

/* hide bottom nav on this screen (like login) */
.bottom-nav-wrapper { display:none !important; }

/* Card sizing like auth page */
.auth-wrap { width:100%; max-width:420px; }
.auth-card {
  background:#fff;
  border-radius:12px;
  padding:26px;
  box-shadow:0 8px 26px rgba(0,0,0,0.08);
  box-sizing:border-box;
}

/* headings / muted text */
#select-title { margin:0; font-size:18px; font-weight:700; color:#111; }
.muted { color:#6b7280; font-size:13px; margin-bottom:8px; }

/* form label / inputs */
.form-label { font-size:13px; color:#6b7280; margin-bottom:6px; display:block; }

/* search input */
.form-control { width:100%; padding:10px 12px; border-radius:8px; border:1px solid #e6e6e6; background:#fafafa; box-sizing:border-box; }
.form-control:focus { outline:none; box-shadow:0 0 0 4px rgba(75,45,40,0.06); border-color:rgba(75,45,40,0.18); }

/* dropdown list of merchants */
.dropdown-list { margin-top:6px; border-radius:10px; overflow:hidden; max-height:220px; overflow:auto; border:1px solid #f0f0f0; background:#fff; }
.merchant-item {
  display:flex; gap:12px; align-items:center; width:100%; padding:10px; border:0; background:transparent; text-align:left; cursor:pointer;
  border-bottom:1px solid rgba(0,0,0,0.03);
}
.merchant-item:last-child { border-bottom:0; }
.merchant-item:hover { background:#faf8ff; }

.mi-left img { width:44px; height:44px; border-radius:8px; object-fit:cover; }
.mi-placeholder { width:44px; height:44px; border-radius:8px; background:#f1f5f9; display:flex; align-items:center; justify-content:center; font-weight:700; color:#333; }

.mi-body .mi-title { font-weight:700; font-size:14px; color:#111; }
.mi-body .mi-sub { font-size:12px; color:#6b7280; margin-top:2px; }

/* selected summary */
.selected-summary { padding:10px; background:#f8fbff; border-radius:8px; border:1px solid rgba(0,0,0,0.03); }

/* buttons */
.btn-primary { display:block; width:100%; background:#034afe; color:#fff; border:none; padding:12px 14px; border-radius:8px; margin-top:14px; font-weight:700; cursor:pointer; }
.btn-light { background:#f1f1f1; color:#333; border:none; padding:8px 12px; border-radius:8px; cursor:pointer; }

/* alerts */
.alert { padding:10px 12px; border-radius:8px; margin-bottom:12px; font-size:14px; }
.alert.error { background:#ffe8e8; color:#9b1b1b; }
.alert.success { background:#e8fff0; color:#0a7a37; }

/* modal adjustments */
.modal-content { border-radius:12px; }
.modal .form-control { margin-top:6px; }

/* small devices */
@media (max-width:420px) {
  .auth-card { padding:18px; }
  .mi-left img, .mi-placeholder { width:48px; height:48px; }
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){

  // Elements
  const search = document.getElementById('merchantSearch');
  const items = Array.from(document.querySelectorAll('.merchant-item'));
  const merchantIdInput = document.getElementById('merchant_id');
  const selectedSummary = document.getElementById('selectedSummary');
  const selectedText = document.getElementById('selectedText');
  const enterBtn = document.getElementById('enterMerchantBtn');

  // helper: filter items by query
  function filterMerchants(q) {
    q = (q || '').trim().toLowerCase();
    items.forEach(it => {
      const name = (it.dataset.name || '').toLowerCase();
      const industry = (it.dataset.industry || '').toLowerCase();
      const matched = q === '' || name.includes(q) || industry.includes(q);
      it.style.display = matched ? '' : 'none';
    });
  }

  // attach click
  items.forEach(it => {
    it.addEventListener('click', function(){
      const id = this.dataset.id;
      const name = this.dataset.name;
      const industry = this.dataset.industry || '';
      if (merchantIdInput) merchantIdInput.value = id;
      if (selectedText) selectedText.textContent = name + (industry ? ' — ' + industry : '');
      if (selectedSummary) selectedSummary.style.display = '';
      if (enterBtn) enterBtn.disabled = false;

      // set modal hidden field if modal might be used
      const modalField = document.getElementById('modal_selected_merchant_id');
      if (modalField) modalField.value = id;

      // highlight selected visually
      items.forEach(x => x.classList.remove('selected'));
      this.classList.add('selected');
      // scroll selection into view (optional)
      this.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });

    // accessibility
    it.tabIndex = 0;
  });

  if (search) search.addEventListener('input', function(){ filterMerchants(this.value); });

  if (search) {
    search.addEventListener('keydown', function(e){
      if (e.key === 'ArrowDown') {
        const v = items.find(i => i.style.display !== 'none');
        if (v) v.focus();
      }
    });
  }

  // If server instructed to show new-customer modal, trigger it
  @if($isNewCustomer)
    var modalEl = document.getElementById('newCustomerModal');
    if (modalEl) {
      var myModal = new bootstrap.Modal(modalEl);
      myModal.show();
    }
  @endif
    // Auto-select merchant from referral
    const referralMerchantId = "{{ session('referral.merchant_id') ?? '' }}";

    if (referralMerchantId) {
      const match = items.find(i => i.dataset.id === referralMerchantId);
      if (match) {
        match.click();

        // lock selection
        items.forEach(i => {
          if (i.dataset.id !== referralMerchantId) {
            i.style.display = 'none';
          }
        });

        if (search) {
          search.value = match.dataset.name;
          search.disabled = true;
        }
      }
    }

});
</script>
@endpush
