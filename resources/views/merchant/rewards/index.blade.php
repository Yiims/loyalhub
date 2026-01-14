@extends('merchant.layouts.app')
@section('title','Reward Management')
@section('page-title', 'Reward Management')
@section('content')
<div class="container p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5>Rewards</h5>
    <a href="{{ url('/merchant/rewards/create') }}" class="btn btn-primary btn-sm">Create Reward</a>
  </div>

  <table class="table">
    <thead>
      <tr>
        <th style="width:60px">No.</th>
        <th style="width:120px">Image</th>
        <th>Reward Name</th>
        <th style="width:250px">Description</th>
        <th style="width:110px">Type</th>
        <th style="width:100px">Points</th>
        <th style="width:180px">Expiry / Single</th>
        <th style="width:160px"></th>
      </tr>
    </thead>

    <tbody>
      @forelse($rewards as $index => $r)
        <tr>
          <!-- No. (1-based) -->
          <td class="align-middle text-center">{{ $index + 1 }}</td>
          @php
            // choose default based on type
            $defaultVoucher = asset('images/default_voucher.png');
            $defaultGift    = asset('images/default_gift.png');

            $defaultByType = (isset($r->type) && strtolower($r->type) === 'gift') ? $defaultGift : $defaultVoucher;

            // determine image src: handle common saved-path formats
            if (!empty($r->image_url)) {
                // if the stored string already begins with "http" or "/" use it directly
                if (filter_var($r->image_url, FILTER_VALIDATE_URL)) {
                    $imgSrc = $r->image_url;
                } elseif (Str::startsWith($r->image_url, ['storage/', 'uploads/', 'images/', '/'])) {
                    $imgSrc = asset(ltrim($r->image_url, '/'));
                } else {
                    // assume it's a storage path like 'rewards/abc.jpg'
                    $imgSrc = asset('storage/' . ltrim($r->image_url, '/'));
                }
            } else {
                $imgSrc = $defaultByType;
            }
          @endphp

          <td class="align-middle">
            <img src="{{ $imgSrc }}"
                alt="{{ $r->title ?? 'Reward' }}"
                style="width:120px;height:72px;object-fit:cover;border-radius:6px;"
                onerror="this.onerror=null;this.src='{{ $defaultByType }}'">
          </td>

          <!-- name -->
          <td class="align-middle" style="max-width: 180px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
              {{ \Illuminate\Support\Str::limit($r->title, 40, '...') }}
          </td>

          <!-- description -->
          <td class="align-middle text-muted small"
              style="max-width: 250px; overflow: hidden; white-space: nowrap; text-overflow: ellipsis;">
              {{ \Illuminate\Support\Str::limit($r->description ?? '-', 80, '...') }}
          </td>

          <!-- type -->
          <td class="align-middle text-center">
            {{ isset($r->reward_type) ? ucfirst($r->reward_type) : (isset($r->type) ? ucfirst($r->type) : '-') }}
          </td>

          <!-- points -->
          <td class="align-middle text-center">
            <div style="font-weight:400;">{{ number_format($r->cost_in_points ?? $r->points ?? 0) }}</div>
            <div class="muted small">pts</div>
          </td>

          <!-- expiry / single -->
          <td class="align-middle">
            <div class="small">
              @if(!empty($r->valid_to))
                <div>Expires: {{ \Carbon\Carbon::parse($r->valid_to)->format('d/m/Y') }}</div>
              @else
                <div>No expiry</div>
              @endif
              <div>Single: {{ (isset($r->single_redemption) && $r->single_redemption) ? 'Yes' : 'No' }}</div>
            </div>
          </td>

          <!-- actions — right aligned -->
          <td class="text-end align-middle">
            <div class="d-flex justify-content-end gap-2">
              <a href="{{ route('merchant.rewards.edit', $r->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>

              <form action="{{ route('merchant.rewards.destroy', $r->id) }}" method="POST" onsubmit="return confirm('Delete this reward?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-sm btn-danger">Delete</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr>
          <td colspan="8" class="text-center text-muted p-4">No rewards found.</td>
        </tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
