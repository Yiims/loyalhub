@php
  $merchant = null;
  if(session('merchant_id')){
      $merchant = \App\Models\Merchant::find(session('merchant_id'));
  }
@endphp

<header class="merchant-topbar d-flex align-items-center justify-content-between px-4">
  <div class="topbar-left">
    <!-- optionally put breadcrumb or small page title -->
    <h6 class="m-0">@yield('page-title', 'Dashboard')</h6>
  </div>

  <div class="topbar-right d-flex align-items-center">
    @if($merchant)
      <div class="me-3 text-end">
        <div class="small text-muted">Signed in as</div>
        <div class="fw-bold">{{ Str::limit($merchant->name, 20) }}</div>
      </div>
    @endif

    <div>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('merchant.logout') }}">
        <i class="bi bi-box-arrow-right"></i> Logout
      </a>
    </div>
  </div>
</header>

