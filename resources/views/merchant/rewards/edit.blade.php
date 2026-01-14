@extends('merchant.layouts.app')

@section('title','Edit Reward')
@section('page-title')
  <nav aria-label="breadcrumb">
    <ol class="breadcrumb mb-0">
      <li class="breadcrumb-item"><a href="{{ url('/merchant/rewards') }}">Rewards</a></li>
      <li class="breadcrumb-item active" aria-current="page">Edit</li>
    </ol>
  </nav>
@endsection

@section('content')
<div class="card p-4">
    @if(session('success'))
      <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
      <div class="alert alert-danger">
        <ul class="mb-0">
          @foreach ($errors->all() as $err)
            <li>{{ $err }}</li>
          @endforeach
        </ul>
      </div>
    @endif

    <form method="POST" action="{{ route('merchant.rewards.update', ['id' => $reward->id]) }}" enctype="multipart/form-data" id="editRewardForm">
        @csrf
        <div class="row g-3">
            <!-- left: reward details -->
            <div class="col-md-7">
                <div class="card p-3 mb-3">
                    <h6 class="mb-3">Reward Details</h6>

                    <label class="form-label">Reward Name *</label>
                    <input type="text" name="title" class="form-control" value="{{ old('title', $reward->title) }}" required>

                    <label class="form-label mt-3">Description</label>
                    <textarea name="description" class="form-control" rows="3">{{ old('description', $reward->description) }}</textarea>

                    <div class="d-flex align-items-start mt-3">
                        <div style="flex:1; padding-right:8px;">
                            <label class="form-label">Reward Type</label>
                            <select name="type" id="rewardType" class="form-select">
                                <option value="voucher" {{ old('type', $reward->type)=='voucher' ? 'selected':'' }}>Voucher</option>
                                <option value="gift" {{ old('type', $reward->type)=='gift' ? 'selected':'' }}>Gift</option>
                            </select>
                        </div>
                        <div style="flex:1; padding-left:8px;">
                            <label class="form-label">Terms &amp; Conditions</label>
                            <textarea name="terms" id="terms" class="form-control" rows="5">{{ old('terms', $reward->terms) }}</textarea>
                        </div>
                    </div>

                    <label class="form-label mt-3">Reward Image</label>
                    <input type="file" name="image" id="imageInput" accept="image/*" class="form-control">
                    <div id="imagePreview" class="mt-2">
                    <!-- preview inserted by JS -->
                    </div>
                </div>
            </div>

            <!-- right: setting -->
            <div class="col-md-5">
                <div class="card p-3 mb-3">
                    <h6 class="mb-3">Setting</h6>

                    <label class="form-label">Expiration Date</label>
                    <input type="date" name="expiration_date" id="expiration_date" class="form-control" value="{{ old('expiration_date', $valid_to) }}">

                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" id="single_redemption" name="single_redemption" {{ old('single_redemption', $reward->single_redemption) ? 'checked' : '' }}>
                        <label class="form-check-label" for="single_redemption">Single Redemption (one-time use)</label>
                    </div>

                    <label class="form-label mt-3">Points to Redeem *</label>
                    <input type="number" min="0" name="cost_in_points" id="cost_in_points" class="form-control" value="{{ old('cost_in_points', $reward->cost_in_points) }}" required>

                    <div class="mt-4 d-flex justify-content-between">
                        <a href="{{ url('/merchant/rewards') }}" class="btn btn-outline-secondary">Cancel</a>
                        <button class="btn btn-primary" type="submit">Update Reward</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const input = document.getElementById('imageInput');
    const preview = document.getElementById('imagePreview');
    const rewardType = document.getElementById('rewardType');
    const termsEl = document.getElementById('terms');
    const costEl = document.getElementById('cost_in_points');

    // Default images (use your real public paths or change them)
    const DEFAULTS = {
      voucher: '{{ asset("images/default_voucher.png") }}',
      gift: '{{ asset("images/default_gift.png") }}'
    };

    // helper to set preview element (image or message)
    function setPreviewImage(src, alt = '') {
      preview.innerHTML = '';
      const img = document.createElement('img');
      img.className = 'preview-img rounded';
      img.src = src;
      img.alt = alt;
      preview.appendChild(img);
    }

    // If merchant uploads file, show it — otherwise show default based on type
    input?.addEventListener('change', function(event) {
        const file = this.files && this.files[0];
        if (!file) {
            // no file selected -> show default for current type
            setPreviewImage(DEFAULTS[ rewardType.value || 'voucher' ], 'Default');
            return;
        }
        if (!file.type.startsWith('image/')) {
            preview.innerHTML = '<div class="text-danger">Invalid file type</div>';
            return;
        }
        const url = URL.createObjectURL(file);
        setPreviewImage(url, file.name);
    });

    // When reward type changes and no file chosen, update preview to default
    rewardType?.addEventListener('change', function(){
        // if there's a selected file, don't override
        if (input && input.files && input.files.length > 0) return;
        const type = rewardType.value || 'voucher';
        setPreviewImage(DEFAULTS[type], type + ' default');
    });

    // populate terms template only when not manually edited
    let termsDirty = false;
    termsEl?.addEventListener('input', function(){ termsDirty = true; });

    function voucherTemplate(points) {
        return `• Redeem with ${points} points.\n• One-time use only.\n• Min. purchase of RMX.XX required.\n• Not valid with other promotions.\n• Vouchers cannot be exchanged for cash.\n• Shop owner reserves the right to amend T&Cs.`;
    }

    function giftTemplate(points) {
        return `• Redeem with ${points} points.\n• Gift can be redeemed once per customer.\n• Min. purchase of RMX.XX recommended.\n• Not valid with other promotions.\n• Gifts cannot be exchanged for cash.\n• Shop owner reserves the right to amend T&Cs.`;
    }

    function applyTemplateIfNotDirty() {
        if (termsDirty) return;
        const points = costEl ? (costEl.value || '0') : '0';
        if (rewardType && rewardType.value === 'voucher') {
            termsEl.value = voucherTemplate(points);
        } else {
            termsEl.value = giftTemplate(points);
        }
    }

    rewardType?.addEventListener('change', applyTemplateIfNotDirty);
    costEl?.addEventListener('input', applyTemplateIfNotDirty);

    (function init() {
        // show server image if exists (edit page)
        @if(!empty($reward->image_url))
            setPreviewImage('{{ asset($reward->image_url) }}', 'current');
        @else
            if (!input || !input.files || input.files.length === 0) {
            const initialType = rewardType ? rewardType.value : 'voucher';
            setPreviewImage(DEFAULTS[initialType], initialType);
            }
        @endif

        if (!termsEl.value.trim()) applyTemplateIfNotDirty();
    })();


});
</script>
@endpush

@endsection
