<div class="bottom-nav">
  <a href="{{ route('customer.home') }}" class="nav-link {{ customer_active('customer/home') }}">
    <i class="bi bi-house-door"></i>
    <div class="nav-label">Home</div>
  </a>

  <a href="{{ url('/customer/rewards') }}" class="nav-link {{ customer_active('customer/rewards*') }}">
    <i class="bi bi-gift"></i>
    <div class="nav-label">Rewards</div>
  </a>

  <a href="{{ url('/customer/feedback') }}" class="nav-link {{ customer_active('customer/feedback*') }}">
    <i class="bi bi-chat-left-text"></i>
    <div class="nav-label">Feedback</div>
  </a>

  <a href="{{ url('/customer/profile') }}" class="nav-link {{ customer_active('customer/profile*') }}">
    <i class="bi bi-person"></i>
    <div class="nav-label">Profile</div>
  </a>
</div>


<style>
/* extra small per-link styles (keeps layout consistent) */
.bottom-nav .nav-link { 
  display:flex; 
  flex-direction:column; 
  align-items:center; 
  justify-content:center; 
  gap:0px; 
  color:#333; 
  text-decoration:none;
  flex: 1 1 0;           /* equal width links; fills horizontal space */
  padding:8px 4px;
  transition: color 0.3s ease;
}
.bottom-nav .nav-link i { font-size:20px; }
.bottom-nav .nav-label { font-size:14px; }

.bottom-nav .nav-link.active {
  color: #003cff;
}

.bottom-nav .nav-link.active i {
  color: #003cff;
}
</style>

