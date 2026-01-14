@extends('merchant.layouts.app')

@section('title','Add Points')
@section('page-title','Add Points')

@section('content')
<h5 class="ms-5 mt-5">Add Points</h5>
<div class="card p-4 ms-5 me-5">
    
    {{-- @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif --}}

    @if ($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form id="addPointsForm" method="post" action="{{ route('merchant.addpoints.submit') }}">
        @csrf
        <!-- hidden field to pass customer id if found -->
        <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id') }}">

        <div class="row">
            <div class="col-md-6">
                <div class="mb-2">
                <button type="button" id="btnScan" class="btn btn-outline-dark btn-sm">
                    📷 Scan Customer Barcode
                </button>
                </div>
                
                <label>Enter customer phone number:</label>
                <div class="input-group mb-2">
                <input type="text" name="phone" id="phone" class="form-control" placeholder="012-xxxxxxx" value="{{ old('phone') }}">
                <button type="button" id="btnSearch" class="btn btn-outline-secondary">Search</button>
                </div>

                

                <div id="scannerWrapper" class="border rounded p-2 mt-2" style="display:none; max-width:320px;">
                <div id="reader" style="width:100%;"></div>
                <button type="button" id="btnStopScan" class="btn btn-sm btn-secondary mt-2 w-100">
                    Stop Scan
                </button>
                </div>
                <div id="phoneHelp" class="form-text text-muted mb-2">Search to fetch customer details (customer must have joined this merchant).</div>

                <label class="mt-3">Spending (RM):</label>
                <input type="number" step="0.01" name="spending_amount" id="spending_amount" class="form-control" placeholder="e.g. 20.00" value="{{ old('spending_amount') }}">

                <div class="mt-3">
                   <button type="submit" class="btn btn-primary">Add</button>
                   <a href="{{ url('/merchant/dashboard') }}" class="btn btn-outline-secondary">Cancel</a>
                </div>
            </div>

            <div class="col-md-6">
                <div class="border rounded p-3 bg-white">
                    <h6>Customer Info</h6>
                    <p><strong>Customer Name:</strong> <span id="custName"></span></p>
                    <p><strong>Phone Number:</strong> <span id="custPhone"></span></p>
                    <p><strong>Email:</strong> <span id="custEmail"></span></p>
                    <p><strong>Current Points:</strong> <span id="custBalance"></span></p>

                    <div id="searchMessage" class="mt-2 text-muted small"></div>

                    <div class="mt-3">
                        <small class="text-muted">Point rule:
                        @if(!empty($pointRule))
                            Spend RM {{ $pointRule->spending_min }} = {{ $pointRule->points_per_unit }} pt(s)
                        @else
                            Default: Spend RM 1 = 1 pt
                        @endif
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script src="https://unpkg.com/html5-qrcode"></script>
<script>
document.addEventListener('DOMContentLoaded', function(){
    const phoneEl = document.getElementById('phone');
    const btnSearch = document.getElementById('btnSearch');
    const custName = document.getElementById('custName');
    const custPhone = document.getElementById('custPhone');
    const custEmail = document.getElementById('custEmail');
    const custBalance = document.getElementById('custBalance');
    const searchMessage = document.getElementById('searchMessage');
    const addPointsForm = document.getElementById('addPointsForm');
    const spendingEl = document.getElementById('spending_amount');
    const customerIdEl = document.getElementById('customer_id');

    // Scanner elements
    const btnScan = document.getElementById('btnScan');
    const btnStopScan = document.getElementById('btnStopScan');
    const scannerWrapper = document.getElementById('scannerWrapper');
    let html5QrCode = null;

    // track whether the last search found a joined customer
    let customerJoined = false;

    // ===================== FETCH CUSTOMER =====================
    function fetchCustomerInfo(showMessage=true){
        const phone = phoneEl.value.trim();
        customerJoined = false;
        customerIdEl.value = '';

        if(!phone) {
            searchMessage.textContent = 'Please enter a phone number.';
            custName.textContent = '';
            custPhone.textContent = '';
            custEmail.textContent = '';
            custBalance.textContent = '';
            return;
        }

        searchMessage.textContent = 'Searching...';

        const url = "{{ route('merchant.fetchCustomer') }}?phone=" + encodeURIComponent(phone);

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin'
        })
        .then(async res => {
            const data = await res.json().catch(()=>null);

            if(res.status === 200 && data?.found === true){
                customerJoined = true;
                customerIdEl.value = data.customer.id ?? '';
                custName.textContent = data.customer.name ?? '—';
                custPhone.textContent = data.customer.phone ?? phone;
                custEmail.textContent = data.customer.email ?? '—';
                custBalance.textContent = data.balance ?? 0;
                if(showMessage) searchMessage.textContent = 'Customer found and joined this merchant.';
            } else {
                customerJoined = false;
                customerIdEl.value = '';
                custName.textContent = 'Not found / not joined';
                custPhone.textContent = phone;
                custEmail.textContent = '-';
                custBalance.textContent = '-';

                if(data?.message){
                    searchMessage.textContent = data.message;
                } else if (res.status === 404) {
                    searchMessage.textContent = 'Customer not found. Ask them to register.';
                } else if (res.status === 403) {
                    searchMessage.textContent = 'Customer exists but has not joined your program.';
                } else {
                    searchMessage.textContent = 'Customer not found or an error occurred.';
                }
            }
        })
        .catch(() => {
            customerJoined = false;
            customerIdEl.value = '';
            searchMessage.textContent = 'Network error while searching.';
        });
    }

    btnSearch.addEventListener('click', e => {
        e.preventDefault();
        fetchCustomerInfo();
    });

    phoneEl.addEventListener('keydown', e => {
        if(e.key === 'Enter'){
            e.preventDefault();
            fetchCustomerInfo();
        }
    });

    // ===================== BARCODE / QR SCANNER =====================
    btnScan.addEventListener('click', function(){
        scannerWrapper.style.display = 'block';
        searchMessage.textContent = 'Scanning barcode...';

        html5QrCode = new Html5Qrcode("reader");

        html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: 250 },
            (decodedText) => {
                // SUCCESS
                phoneEl.value = decodedText.trim();
                searchMessage.textContent = 'Barcode scanned. Fetching customer...';

                html5QrCode.stop();
                scannerWrapper.style.display = 'none';

                fetchCustomerInfo();
            },
            () => {}
        );
    });

    btnStopScan.addEventListener('click', function(){
        if(html5QrCode){
            html5QrCode.stop();
        }
        scannerWrapper.style.display = 'none';
        searchMessage.textContent = 'Scan stopped.';
    });

    // ===================== FORM SUBMIT CONFIRM =====================
    addPointsForm.addEventListener('submit', function(e){
        e.preventDefault();

        const spendingVal = parseFloat(spendingEl.value);

        if(isNaN(spendingVal) || spendingVal <= 0){
            searchMessage.textContent = 'Please enter a valid spending amount.';
            spendingEl.focus();
            return;
        }

        if(customerJoined){
            const confirmMsg =
                `Customer "${custName.textContent || custPhone.textContent}" is joined.\n\n` +
                `Confirm adding points for RM ${spendingVal.toFixed(2)}?`;

            if(confirm(confirmMsg)){
                addPointsForm.submit();
            }
        } else {
            searchMessage.textContent = 'Cannot add points. Customer not joined or not found.';
            phoneEl.focus();
        }
    });
});
</script>
@endpush

@endsection
