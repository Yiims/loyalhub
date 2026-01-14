@extends('customer.layouts.app')

@section('title','Feedback')

@section('content')
@php
  $merchantId = $merchantId ?? (session('current_merchant_id') ?? session('merchant_id'));
  $bg = $bannerUrl ?? asset('images/default_banner.jpg');
  $question = $form->title ?? 'Thank you for visiting us! What can we do to improve?';
  $reward = (int)($form->reward_point ?? 0);
@endphp

<div class="phone-screen">
    <div id="rewardsBanner" class="rewards-banner">
    @php $bg = !empty($bannerUrl) ? $bannerUrl : asset('images/default_banner.jpg'); @endphp

    <x-banner :background="$bg">
      {{-- slot content for this page only (so other pages can use different content) --}}
      <div>
        <h2 id="feedback-title" style="color:#fff; margin:8px 0;">Feedback</h2>
    </x-banner>
  </div>
  <div class="phone-body auth-phone-body">
    <div class="auth-wrap" style="max-width:540px;">
      {{-- banner --}}
      {{-- <div class="card auth-card mb-3 p-0" role="main" aria-labelledby="feedback-title">
        <x-banner :background="$bg">
          <div class="text-center">
            <h2 id="feedback-title" style="color:#fff; margin:8px 0;">Feedback</h2>
            <div class="muted" style="color:rgba(255,255,255,0.9); margin-top:6px;">
              Earn <strong>{{ $reward }}</strong> Points when you submit feedback for the first time!
            </div>
          </div> --}}
          
        {{-- </x-banner>
      </div> --}}
        {{-- <div class="muted" style="color:rgba(0, 0, 0, 0.9); margin-top:6px;">
            <p style="font-weight:600; font-size:20px; margin:0 12px 8px;">  Earn <strong>{{ $reward }}</strong> Points when you submit feedback for the first time!</p>
            
        </div> --}}
      {{-- feedback card --}}
      <div class="card auth-card p-3 mt-3" style="margin-inline-start: 8px; margin-inline-end: 8px;" role="main" aria-labelledby="feedback-title">
        @if(session('success'))
          <div class="alert success">{{ session('success') }}</div>
        @endif
        @if($errors->any())
          <div class="alert error">
            <ul class="mb-0">
              @foreach($errors->all() as $err) <li>{{ $err }}</li> @endforeach
            </ul>
          </div>
        @endif

        <form method="POST" action="{{ route('customer.feedback.submit') }}">
          @csrf

          <div class="mb-3">
            <p style="font-weight:600; margin:0 0 8px;">{{ $question }}</p>
            <p> <small>(You will receive <strong>{{ $reward }}</strong> Points if you rate us for the first time!) </small></p>
          </div>

          {{-- Rating stars --}}
          <div class="mb-3">
            <label class="form-label">Rate us:</label>
            <div id="starRating" class="star-rating" style="font-size:22px;">
              @for ($i=1; $i<=5; $i++)
                <span class="star" data-value="{{ $i }}" style="cursor:pointer; margin-right:6px;">&#9734;</span>
              @endfor
            </div>
            <input type="hidden" name="rating" id="ratingInput" value="{{ old('rating') ?? '' }}">
          </div>

          <div class="mb-3">
            <label class="form-label">Your feedback</label>
            <textarea name="answers" rows="5" class="form-control" placeholder="Enter your feedback here..." required>{{ old('answers') }}</textarea>
          </div>

          <div class="d-flex justify-content-end">
            <button type="submit" class="btn btn-primary">Submit</button>
          </div>
        </form>
      </div>

      <div style="height:84px;"></div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<style>
/* small styling to match customer look */
.auth-card { background:#fff; border-radius:12px; padding:18px; box-shadow:0 8px 26px rgba(0,0,0,0.06); }
.alert.success { background:#e8fff0; color:#0a7a37; padding:10px 12px; border-radius:8px; margin-bottom:12px;}
.alert.error { background:#ffe8e8; color:#9b1b1b; padding:10px 12px; border-radius:8px; margin-bottom:12px;}
.star.filled { color:#ffb400; }
.form-control { padding:10px; border-radius:8px; border:1px solid #e6e6e6; background:#fafafa;}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){
  const starEls = document.querySelectorAll('#starRating .star');
  const ratingInput = document.getElementById('ratingInput');
  function setStars(n) {
    starEls.forEach((s, idx) => {
      if (idx < n) s.classList.add('filled'); else s.classList.remove('filled');
      s.innerHTML = idx < n ? '&#9733;' : '&#9734;'; // filled vs outline
    });
    ratingInput.value = n || '';
  }
  starEls.forEach(s => {
    s.addEventListener('click', function(){ setStars(parseInt(this.dataset.value)); });
    s.addEventListener('mouseover', function(){ setStars(parseInt(this.dataset.value)); });
  });
  // mouseout to restore current selection
  document.getElementById('starRating').addEventListener('mouseout', function(){
    const v = parseInt(ratingInput.value) || 0; setStars(v);
  });

  // initialize from old value (server-side) if any
  @if(old('rating'))
    setStars({{ (int)old('rating') }});
  @endif
});
</script>
@endpush
