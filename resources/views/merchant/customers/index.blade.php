{{-- resources/views/merchant/customers/index.blade.php --}}
@extends('merchant.layouts.app')

@section('title','Manage Customers')
@section('page-title','Manage Customers')

@section('content')
<div style="justify-content:flex-end; display:flex; margin-bottom:15px;">
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCustomerModal">
        Add Customers
    </button>
</div>
<div class="card p-4">

  <div class="d-flex align-items-center justify-content-between mb-3">
    <h5 class="mb-0">Customers</h5>

    <div class="d-flex align-items-center gap-2">
      {{-- search by phone --}}
      <div>
        <input id="customerSearch" type="search" class="form-control form-control-sm" placeholder="Search by phone No.">
      </div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th style="width:48px">No.</th>
          <th>Name</th>
          <th>Phone No.</th>
          <th>Email</th>
          <th style="width:160px">Action</th>
        </tr>
      </thead>
      <tbody id="customersTableBody">
        @forelse($customers as $c)
        <tr>
          {{-- robust index: if paginated use firstItem() + loop index, otherwise fallback --}}
          <td>
            @php
              $index = (method_exists($customers, 'firstItem') && $customers->firstItem() !== null)
                        ? $customers->firstItem() + $loop->index
                        : $loop->iteration;
            @endphp
            {{ $index }}
          </td>

          <td>{{ $c->name ?? '-' }}</td>
          <td class="phone-col">{{ $c->phone ?? '-' }}</td>
          <td>{{ $c->email ?? '-' }}</td>
          <td>
            {{-- VIEW button: embed data attributes for modal --}}
            <button class="btn btn-outline-secondary btn-sm view-customer-btn"
                    data-bs-toggle="modal" data-bs-target="#viewCustomerModal"
                    data-id="{{ $c->id }}"
                    data-name="{{ $c->name }}"
                    data-email="{{ $c->email }}"
                    data-phone="{{ $c->phone }}"
                    data-gender="{{ $c->gender }}"
                    data-birthdate="{{ optional($c->birthdate)->format('Y-m-d') ?? '' }}"
                    data-joined="{{ optional($c->created_at)->toDateTimeString() ?? '' }}">
              View
            </button>

            {{-- Delete form (merchant-scoped route) --}}
            <form method="POST"
                  action="{{ route('merchant.customers.destroy', ['merchant' => $merchant->id, 'customer' => $c->id]) }}"
                  class="d-inline-block ms-1 delete-customer-form">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-danger btn-sm">Delete</button>
            </form>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="5" class="text-center text-muted">No customers yet.</td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  {{-- pagination (if using length aware paginator) --}}
  @if(method_exists($customers,'links'))
    <div class="mt-3">
      {{ $customers->links() }}
    </div>
  @endif
</div>

{{-- =========================
     Add Customer Modal
   ========================= --}}
<div class="modal fade" id="addCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('merchant.customers.store', $merchant->id) }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Add Customer</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body">
        {{-- server-side errors can be displayed in the page; for simplicity we show inline list here --}}
        <div id="addCustomerErrors" class="alert alert-danger d-none"></div>

        <div class="mb-2">
          <label class="form-label">Full name</label>
          <input name="name" type="text" class="form-control" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Phone number</label>
          <input name="phone" type="tel" class="form-control" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Email</label>
          <input name="email" type="email" class="form-control" required>
        </div>

        <div class="mb-2">
          <label class="form-label">Gender</label>
          <select name="gender" class="form-control">
            <option value="">-</option>
            <option value="male">Male</option>
            <option value="female">Female</option>
            <option value="other">Other</option>
          </select>
        </div>

        <div class="mb-2">
          <label class="form-label">Birthday</label>
          <input name="birthdate" type="date" class="form-control">
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" class="btn btn-primary">Create Customer</button>
      </div>
    </form>
  </div>
</div>

{{-- =========================
     View Customer Modal
   ========================= --}}
<div class="modal fade" id="viewCustomerModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Customer Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <dl class="row mb-0">
          <dt class="col-4">Name</dt>
          <dd class="col-8" id="v_name">-</dd>

          <dt class="col-4">Phone</dt>
          <dd class="col-8" id="v_phone">-</dd>

          <dt class="col-4">Email</dt>
          <dd class="col-8" id="v_email">-</dd>

          <dt class="col-4">Gender</dt>
          <dd class="col-8" id="v_gender">-</dd>

          <dt class="col-4">Birthday</dt>
          <dd class="col-8" id="v_birthdate">-</dd>

          <dt class="col-4">Joined at</dt>
          <dd class="col-8" id="v_joined">-</dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
/* small customizations to match screenshot layout */
.table thead th { font-weight:700; }
.table tbody tr td { vertical-align: middle; }
.btn-sm { padding: .28rem .5rem; font-size:.84rem; }

/* search box width small on large screens */
#customerSearch { width:220px; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){

  // Search/filter by phone number (client-side)
  const searchInput = document.getElementById('customerSearch');
  const tableBody = document.getElementById('customersTableBody');

  function filterByPhone(q) {
    q = (q || '').trim().toLowerCase();
    const rows = Array.from(tableBody.querySelectorAll('tr'));
    rows.forEach(row => {
      const phoneCell = row.querySelector('.phone-col');
      if (!phoneCell) return;
      const phone = phoneCell.textContent.trim().toLowerCase();
      row.style.display = (q === '' || phone.includes(q)) ? '' : 'none';
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', function(){
      filterByPhone(this.value);
    });
  }

  // Populate view modal when clicking "View"
  const viewButtons = Array.from(document.querySelectorAll('.view-customer-btn'));
  viewButtons.forEach(btn => btn.addEventListener('click', function(){
    const name = this.dataset.name || '-';
    const phone = this.dataset.phone || '-';
    const email = this.dataset.email || '-';
    const gender = this.dataset.gender || '-';
    const birthdate = this.dataset.birthdate || '-';
    const joined = this.dataset.joined || '-';

    document.getElementById('v_name').textContent = name;
    document.getElementById('v_phone').textContent = phone;
    document.getElementById('v_email').textContent = email;
    document.getElementById('v_gender').textContent = gender || '-';
    document.getElementById('v_birthdate').textContent = birthdate || '-';
    document.getElementById('v_joined').textContent = joined || '-';
  }));

  // Delete confirmation for delete forms
  const deleteForms = Array.from(document.querySelectorAll('.delete-customer-form'));
  deleteForms.forEach(f => f.addEventListener('submit', function(e){
    const ok = confirm('Are you sure you want to delete this customer? This action cannot be undone.');
    if (!ok) e.preventDefault();
  }));

  // Optional: handle add customer form errors (server side will redirect back with errors).
  // If you want client-side validation or AJAX creation, replace the form submission logic.
});
</script>
@endpush
