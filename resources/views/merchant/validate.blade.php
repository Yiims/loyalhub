@extends('merchant.layouts.app')

@section('title','Validate Reward')
@section('page-title','Validate Reward')
@section('content')
<div class="container p-4">
  <h4>Validate Reward</h4>

  <div class="card p-3 mb-3">
    <div class="mt-2 mb-2">
      <button type="button" id="btnScanCode" class="btn btn-outline-dark btn-sm">
        📷 Scan Validation Barcode
      </button>
    </div>

    <label class="form-label">Validation Code:</label>
    <div class="d-flex gap-2">
  <input id="validationCode" class="form-control" placeholder="Enter validation code (6 digits)">
  <button id="searchBtn" class="btn btn-primary">Search</button>
</div>


<div id="scannerWrapper" class="border rounded p-2 mt-2"
     style="display:none; max-width:320px;">
  <div id="reader" style="width:100%;"></div>
  <button type="button" id="btnStopScan"
          class="btn btn-sm btn-secondary mt-2 w-100">
    Stop Scan
  </button>
</div>

    <div id="searchMsg" class="mt-2"></div>

    <hr>

    <!-- result panel -->
    <div id="resultPanel" style="display:none;">
      <div class="card p-3" id="resultCard">
        <div class="row">
          <div class="col-md-8">
            <div class="mb-2">
              <label class="form-label">Customer Name:</label>
              <input id="resCustomerName" class="form-control" readonly>
            </div>
            <div class="mb-2">
              <label class="form-label">Phone Number:</label>
              <input id="resCustomerPhone" class="form-control" readonly>
            </div>
            <div class="mb-2">
              <label class="form-label">Reward:</label>
              <input id="resRewardTitle" class="form-control" readonly>
            </div>
            <div class="mb-2">
              <label class="form-label">Reward Status:</label>
              <div id="resStatusLabel"><span class="badge bg-info">Pending</span></div>
            </div>
          </div>

          <div class="col-md-4 d-flex align-items-center justify-content-center">
            <div id="rewardImage" style="width:160px;height:120px;background:#f5f5f5;background-size:cover;background-position:center;border-radius:8px;"></div>
          </div>
        </div>

        <div class="mt-3 d-flex justify-content-end gap-2">
          <button id="approveBtn" class="btn btn-success">Approve</button>
          <button id="cancelBtn" class="btn btn-outline-secondary">Cancel</button>
        </div>
      </div>
    </div>

  </div>

</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const searchBtn = document.getElementById('searchBtn');
  const codeInput = document.getElementById('validationCode');
  const searchMsg = document.getElementById('searchMsg');
  const resultPanel = document.getElementById('resultPanel');
  const resCustomerName = document.getElementById('resCustomerName');
  const resCustomerPhone = document.getElementById('resCustomerPhone');
  const resRewardTitle = document.getElementById('resRewardTitle');
  const resStatusLabel = document.getElementById('resStatusLabel');
  const rewardImage = document.getElementById('rewardImage');
  const approveBtn = document.getElementById('approveBtn');
  const cancelBtn = document.getElementById('cancelBtn');

  // scanner elements
  const btnScanCode = document.getElementById('btnScanCode');
  const btnStopScan = document.getElementById('btnStopScan');
  const scannerWrapper = document.getElementById('scannerWrapper');
  let html5QrCode = null;

  let currentRedemptionId = null;
  let currentIsUsed = false;

  function showMsg(text, type='info') {
    searchMsg.innerHTML =
      '<div class="alert alert-' +
      (type==='error' ? 'danger' : (type==='success' ? 'success' : 'info')) +
      ' p-2 mb-0">' + text + '</div>';
  }

  function clearResult() {
    resultPanel.style.display = 'none';
    resCustomerName.value = '';
    resCustomerPhone.value = '';
    resRewardTitle.value = '';
    rewardImage.style.backgroundImage = '';
    resStatusLabel.innerHTML = '';
    currentRedemptionId = null;
    currentIsUsed = false;
    approveBtn.disabled = false;
    approveBtn.textContent = 'Approve';
  }

  function prepareForNewSearch() {
    searchMsg.innerHTML = '';
    approveBtn.disabled = false;
    approveBtn.textContent = 'Approve';
    currentRedemptionId = null;
    currentIsUsed = false;
    resultPanel.style.display = 'none';
    resStatusLabel.innerHTML = '';
    resCustomerName.value = '';
    resCustomerPhone.value = '';
    resRewardTitle.value = '';
    rewardImage.style.backgroundImage = '';
  }

  // ===================== SEARCH =====================
  searchBtn.addEventListener('click', function(){
    const code = codeInput.value.trim();
    if (!code) {
      showMsg('Please enter a validation code', 'error');
      return;
    }

    prepareForNewSearch();
    showMsg('Searching...', 'info');

    fetch('{{ route('merchant.validate.find') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify({ validation_code: code })
    })
    .then(response => response.text().then(text => {
      let json;
      try { json = text ? JSON.parse(text) : null; } catch(e) { json = null; }
      return { ok: response.ok, status: response.status, json };
    }))
    .then(payload => {
      if (!payload.ok || !payload.json) {
        showMsg(payload.json?.message || 'Server error', 'error');
        return;
      }

      if (!payload.json.success) {
        showMsg(payload.json.message || 'Code not found', 'error');
        return;
      }

      const d = payload.json.data;
      currentRedemptionId = d.redemption_id;
      currentIsUsed = !!d.is_used;

      resCustomerName.value = d.customer_name || '';
      resCustomerPhone.value = d.customer_phone || '';
      resRewardTitle.value = d.reward_title || '';

      if (d.reward_image_url) {
        rewardImage.style.backgroundImage = 'url("' + d.reward_image_url + '")';
      }

      if (d.is_used) {
        resStatusLabel.innerHTML =
          '<span class="badge bg-secondary">Used</span>';
        approveBtn.disabled = true;
        approveBtn.textContent = 'Done';
        currentIsUsed = true;
      } else {
        resStatusLabel.innerHTML =
          '<span class="badge bg-info">Pending</span>';
        approveBtn.disabled = false;
        approveBtn.textContent = 'Approve';
        currentIsUsed = false;
      }

      resultPanel.style.display = '';
      showMsg('Redemption found. Review and approve.', 'success');
    })
    .catch(() => {
      clearResult();
      showMsg('Server error while searching code', 'error');
    });
  });

  // ===================== BARCODE SCANNER =====================
  btnScanCode.addEventListener('click', function(){
    scannerWrapper.style.display = 'block';
    showMsg('Scanning validation code...', 'info');

    html5QrCode = new Html5Qrcode("reader");

    html5QrCode.start(
      { facingMode: "environment" },
      { fps: 10, qrbox: 250 },
      (decodedText) => {
        codeInput.value = decodedText.trim();

        html5QrCode.stop().then(() => {
          scannerWrapper.style.display = 'none';

          // AUTO SEARCH after scan
          setTimeout(() => {
            searchBtn.click();
          }, 100);
        });
      },
      () => {}
    );
  });

  btnStopScan.addEventListener('click', function(){
    if (html5QrCode) html5QrCode.stop();
    scannerWrapper.style.display = 'none';
    showMsg('Scan stopped.', 'info');
  });

  cancelBtn.addEventListener('click', function(){
    clearResult();
    searchMsg.innerHTML = '';
  });

  approveBtn.addEventListener('click', function(){
    if (!currentRedemptionId || currentIsUsed) return;

    approveBtn.disabled = true;
    approveBtn.textContent = 'Approving...';

    fetch('{{ route('merchant.validate.approve') }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}'
      },
      body: JSON.stringify({ redemption_id: currentRedemptionId })
    })
    .then(res => res.json().catch(()=>({ success:false })))
    .then(json => {
      if (!json.success) {
        showMsg(json.message || 'Unable to approve', 'error');
        approveBtn.disabled = false;
        approveBtn.textContent = 'Approve';
        return;
      }

      resStatusLabel.innerHTML =
        '<span class="badge bg-success">Validated</span>';
      showMsg('Reward validated successfully', 'success');
      approveBtn.disabled = true;
      approveBtn.textContent = 'Done';
      currentIsUsed = true;
    })
    .catch(() => {
      showMsg('Server error while approving', 'error');
      approveBtn.disabled = false;
      approveBtn.textContent = 'Approve';
    });
  });

  codeInput.addEventListener('keypress', function(e){
    if (e.key === 'Enter') {
      e.preventDefault();
      searchBtn.click();
    }
  });
});
</script>
@endpush


@endsection
