@php
  $merchantId = session('merchant_id');
  // helper to mark active nav item
  function merchant_active($pattern){
      return request()->is($pattern) ? 'active' : '';
  }
@endphp

<aside class="merchant-sidebar bg-light">
  <div class="sidebar-brand p-3">
    <h5 class="m-0">Loyalty Program</h5>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section px-2 py-2 text-muted small">General</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/add-points*') }}" href="{{ url('/merchant/add-points') }}">
          <i class="bi bi-plus-square me-2"></i> Add Points
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/validate-reward*') }}" href="{{ url('/merchant/validate-reward') }}">
          <i class="bi bi-check2-square me-2"></i> Validate Reward
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/'.$merchantId.'/points-history*') }}"
           href="{{ route('merchant.points.history', $merchantId) }}">
          <i class="bi bi-clock-history me-2"></i> Points History
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/'.$merchantId.'/feedback*') }}" 
          href="{{ route('merchant.feedback.index', $merchantId) }}">
          <i class="bi bi-chat-left-text me-2"></i> View Feedback
        </a>
      </li>
    </ul>

    <div class="nav-section px-2 py-2 text-muted small">Settings</div>
    <ul class="nav flex-column">
      <li class="nav-item">
        <a class="nav-link {{ merchant_active("merchant/$merchantId/point-configuration*") }}"
          href="{{ route('merchant.pointConfig.edit', $merchantId) }}">
          <i class="bi bi-gear me-2"></i> Point Configuration
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/rewards*') }}" href="{{ url('/merchant/rewards') }}">
          <i class="bi bi-gift me-2"></i> Rewards
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active("merchant/$merchantId/referral*") }}"
          href="{{ $merchantId ? route('merchant.referral.index', $merchantId) : url('/merchant/login') }}">
          <i class="bi bi-link-45deg me-2"></i> Referral
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ request()->routeIs('merchant.email.*') ? 'active' : '' }}"
          href="{{ route('merchant.email.edit', $merchantId) }}">
          <i class="bi bi-envelope me-2"></i> Email
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/announcements*') }}" href="{{ url('/merchant/announcements') }}">
          <i class="bi bi-newspaper me-2"></i> News Feed
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active("merchant/$merchantId/portal/design*") }}"
          href="{{ route('merchant.portal.design.edit', $merchantId) }}">
          <i class="bi bi-brush me-2"></i> Customer Portal
        </a>
      </li>

      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/*/customers*') }}"
           href="{{ route('merchant.customers.index', $merchantId) }}">
          <i class="bi bi-people me-2"></i> Manage Customers
        </a>
      </li>
      <li class="nav-item">
        <a class="nav-link {{ merchant_active('merchant/*/report*') }}" href="{{ route('merchant.reports.index', $merchantId) }}">
          <i class="bi bi-bar-chart me-2"></i> View Report
        </a>
      </li>
    </ul>
  </nav>
  <div class="nav-section px-2 py-2 text-muted small">Customer Portal</div>

<ul class="nav flex-column mb-3">
  <li class="nav-item">
    <a href="javascript:void(0)"
       class="nav-link"
       id="shareCustomerPortalBtn">
      <i class="bi bi-share me-2"></i> Share Customer Portal
    </a>
  </li>
</ul>

</aside>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btn = document.getElementById('shareCustomerPortalBtn');
    if (!btn) return;

    const merchantId = @json($merchantId);

    // Customer portal link with merchant auto-selected
    const portalLink = `${window.location.origin}/customer/select-merchant?m=${merchantId}`;

    btn.addEventListener('click', async () => {
        // Use native share on mobile if available
        if (navigator.share) {
            try {
                await navigator.share({
                    title: 'Join our Loyalty Program',
                    text: 'Join our customer portal and start earning rewards!',
                    url: portalLink
                });
            } catch (e) {
                // user cancelled — ignore
            }
        } else {
            // Fallback: copy to clipboard
            await navigator.clipboard.writeText(portalLink);
            alert('Customer portal link copied!');
        }
    });
});
</script>
@endpush
