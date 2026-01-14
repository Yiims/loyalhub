@extends('customer.layouts.app')

@section('title','My Rewards')

@section('content')
<div class="container-fluid px-0">

  {{-- Reusable banner: uses same layout/content as Rewards index --}}
  @php $bg = $bannerUrl ?? asset('images/default_banner.jpg'); @endphp
  <x-banner :background="$bg">
    <div>
      <h2 class="banner-title">Rewards Centre</h2>

      <div class="banner-points">
        <div class="pts-block">
          <div class="pts-number">{{ number_format($customerPoints ?? 0) }}</div>
          <div class="pts-label">pts.</div>
        </div>
      </div>

      <div class="banner-nav">
        <a href="{{ route('customer.rewards') }}" class="nav-link">Rewards List</a>
        <a href="{{ route('customer.myrewards') }}" class="nav-link active">My Rewards</a>
      </div>
    </div>
  </x-banner>

  {{-- Status filter toolbar --}}
  <div class="toolbar d-flex align-items-center justify-content-between px-3 mt-2">
    <div class="d-flex align-items-center gap-2">
      <div class="muted">Status Filter:</div>
      <div id="statusBadge" class="badge status-badge status-active">Active</div>
    </div>

    <div>
      <div class="dropdown">
        <button class="btn btn-outline-primary btn-sm " type="button" id="statusToggle" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi bi-filter"></i>
        </button>
        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="statusToggle">
          <li><a class="dropdown-item status-option active" href="#" data-status="active"><i class="bi bi-record-circle-fill text-success me-2"></i>Active Rewards</a></li>
          <li><a class="dropdown-item status-option" href="#" data-status="used"><i class="bi bi-check-circle-fill text-secondary me-2"></i>Used Rewards</a></li>
          <li><a class="dropdown-item status-option" href="#" data-status="expired"><i class="bi bi-x-circle-fill text-danger me-2"></i>Expired Rewards</a></li>
          <li><a class="dropdown-item status-option" href="#" data-status="all"><i class="bi bi-layout-text-window me-2"></i>All Rewards</a></li>
        </ul>
      </div>
    </div>
  </div>

  {{-- List container --}}
  <div class="myrewards-list px-3 mt-3" id="myRewardsList">
    @php
      // $redemptions is expected to be a collection of redemption records with related reward fields
      // For safety, handle typical attribute names; try to access reward details if present
    @endphp

    @forelse($redemptions as $r)
      @php
        // compute status for each redemption:
        $status = 'active';
        if(isset($r->status)) {
            $status = strtolower($r->status);
        } else {
            if(!empty($r->used_at)) {
                $status = 'used';
            } elseif(!empty($r->valid_to) && \Carbon\Carbon::parse($r->valid_to)->lt(\Carbon\Carbon::now())) {
                $status = 'expired';
            } else {
                $status = 'active';
            }
        }

        // reward detail extraction (some DBs store reward fields on redemption, others via relation)
        $rewardTitle = $r->reward_title ?? ($r->title ?? ($r->reward->title ?? 'Reward'));
        $rewardDesc  = $r->reward_description ?? ($r->description ?? ($r->reward->description ?? ''));
        $rewardImg   = $r->reward_image_url ?? ($r->image_url ?? ($r->reward->image_url ?? null));
        $expiry      = $r->valid_to ?? ($r->reward_valid_to ?? ($r->reward->valid_to ?? null));

        // choose default image depending on reward type (prefer explicit type on redemption, then related reward)
        $defaultGift = asset('images/default_gift.png');
        $defaultVoucher = asset('images/default_voucher.png');

        $rewardType = null;
        // prefer explicit type on the redemption row if present
        if (!empty($r->type)) {
            $rewardType = strtolower($r->type);
        } elseif (!empty($r->reward) && !empty($r->reward->type)) {
            // or fall back to the related reward's type
            $rewardType = strtolower($r->reward->type);
        } elseif (!empty($r->reward_type)) {
            // other possible column name on redemption
            $rewardType = strtolower($r->reward_type);
        }

        // select default based on discovered type
        $imgDefault = ($rewardType === 'gift') ? $defaultGift : $defaultVoucher;

        // make image URL fallback (existing logic)
        if (!empty($rewardImg)) {
            if (filter_var($rewardImg, FILTER_VALIDATE_URL)) {
                $imgSrc = $rewardImg;
            } elseif (\Illuminate\Support\Str::startsWith($rewardImg, ['storage/','uploads/','images/','/'])) {
                $imgSrc = asset(ltrim($rewardImg,'/'));
            } else {
                $imgSrc = asset('storage/' . ltrim($rewardImg,'/'));
            }
        } else {
            $imgSrc = $imgDefault;
        }


        // target for clicking: prefer reward id if available, fallback to reward relation or redemption id
        $targetRewardId = $r->reward_id ?? ($r->reward->id ?? null);
        // If no reward id available, fall back to redemption id to a specific route you may implement later:
        $targetParam = $targetRewardId ?? $r->id;
      @endphp

      {{-- clickable wrapper: link to reward details (uses reward id where possible) --}}
      <a href="{{ route('customer.redeem.show', $r->id) }}"
         class="myreward-card-link text-decoration-none"
         role="button"
         tabindex="0"
         data-status="{{ $status }}">
        <div class="myreward-card">
          <div class="card-inner d-flex gap-3 p-3 align-items-start">
            <div class="thumb" style="background-image:url('{{ $imgSrc }}')"></div>

            <div class="content flex-grow-1">
              <div class="d-flex justify-content-between align-items-start">
                <div class="title-wrap">
                  <div class="reward-title">{{ $rewardTitle }}</div>
                  <div class="reward-desc text-muted small">{{ \Illuminate\Support\Str::limit($rewardDesc, 140) }}</div>
                </div>

                <div class="text-end">
                  @if($status === 'active')
                    <span class="badge status-badge status-active">Active</span>
                  @elseif($status === 'used')
                    <span class="badge status-badge status-used">Used</span>
                  @elseif($status === 'expired')
                    <span class="badge status-badge status-expired">Expired</span>
                  @else
                    <span class="badge status-badge status-muted">{{ ucfirst($status) }}</span>
                  @endif
                </div>
              </div>

              <div class="mt-2 small muted">
                @if($expiry)
                  Expires on {{ \Carbon\Carbon::parse($expiry)->format('d M, Y h:i A') }}
                @else
                  No expiry
                @endif
              </div>

            </div>
          </div>
        </div>
      </a>
    @empty
      {{-- If there are zero redemptions at all --}}
      <div class="no-rewards p-4 text-center">
        <h5>No rewards yet</h5>
        <p class="text-muted">You haven't claimed any rewards yet. Browse the marketplace to find something you like!</p>
        <a href="{{ route('customer.rewards') }}" class="btn btn-primary">Browse Rewards</a>
      </div>
    @endforelse
  </div>

</div>
@endsection

@push('styles')
<style>
  /* Banner */
.rewards-banner { width:100%; height:230px; overflow:hidden;  }
.banner-cover { width:100%; height:100%; background-size:cover; background-position:center; position:relative; }
.banner-overlay {
  width:100%; height:100%;
  background: linear-gradient(to bottom, rgba(0,0,0,0.28), rgba(0,0,0,0.28));
  color:#fff; display:flex; flex-direction:column; justify-content:center; align-items:center; padding:18px;
}
/* center block */
.banner-center { text-align:center; max-width:420px; width:100%; }

/* Title centered like screenshot */
.banner-title { font-size:22px; font-weight:700; margin:40px 0 20px; }

/* Points block: coin icon + number centered */
.banner-points{ display:flex; align-items:center; justify-content:center; gap:10px; margin-top:30px; margin-bottom:50px; }
.pts-block { display:flex; flex-direction:column; align-items:center; line-height:1; }
.pts-number { font-size:26px; font-weight:600; }
.pts-label { font-size:14px; opacity:0.95; }

/* banner nav (two links with underline) */
.banner-nav { margin-top:12px; display:flex; gap:80px; justify-content:center; align-items:center; }
.banner-nav .nav-link { color:#fff; text-decoration:none; font-weight:500; padding-bottom:0px; border-bottom:2px solid transparent; opacity:0.95; }
.banner-nav .nav-link.active { border-bottom-color:#fff; }
/* toolbar */
.toolbar { padding: 8px 12px; }

/* status badge used next to "Status Filter:" */
.status-badge { padding:6px 10px; border-radius:20px; font-weight:600; }
.status-active { background: #e6fbef; color:#0f8a3b; }   /* green-ish */
.status-used   { background: #f0f0f0; color:#6b6b6b; }   /* grey */
.status-expired{ background: #ffecec; color:#c0392b; }   /* red */

/* Clickable wrapper */
.myreward-card-link { display:block; color:inherit; text-decoration:none; margin-bottom:8px; }

/* My rewards card */
.myreward-card .card-inner { background:#fff; border-radius:12px; box-shadow: 0 6px 18px rgba(0,0,0,0.06); transition: all .12s ease; }
.thumb { width:120px; height:84px; border-radius:8px; background-size:cover; background-position:center; flex:0 0 120px; }

/* content */
.reward-title { font-weight:700; font-size:15px; }
.reward-desc { margin-top:6px; color:#6b7280; }
.muted { color:#6b7280; }

/* no-rewards block */
.no-rewards { background: #fff; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.04); }

/* Ensure title-wrap can shrink and doesn't push status down */
.myreward-card .title-wrap {
  flex: 1 1 auto;    /* allow growth and shrink */
  min-width: 0;      /* critical: allows truncation inside flex */
  overflow: hidden;  /* don't let content escape */
}

/* Make the right-side status container fixed size and never grow */
.myreward-card .text-end {
  flex: 0 0 auto;    /* keep it as an intrinsic width element */
  margin-left: 8px;
  display: flex;
  align-items: flex-start;
  justify-content: flex-end;
}

/* Make sure the inner row keeps items on one line */
.myreward-card .d-flex.justify-content-between {
  gap: 8px;               /* small horizontal gap */
  align-items: flex-start;/* align to top so status sits at same row */
}

/* Slightly reduce title font if it helps layout on small screens */
.myreward-card .reward-title {
  font-size: 14px;        /* keep single line ellipsis as before */
  line-height: 1.15;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

/* Keep description clamped — unchanged from previous solution */
.myreward-card .reward-desc {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  line-height: 1.25em;
  max-height: calc(1.25em * 2);
}

/* Ensure the overall content area can shrink properly */
.myreward-card .content {
  min-width: 0;    /* critical in flex layouts */
}

/* If your thumb is large on small screens, reduce its width so status has room */
@media (max-width:420px) {
  .myreward-card .thumb { flex: 0 0 72px; width:72px; height:72px; }
  .myreward-card .reward-title { font-size:13px; }
}

</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function(){

  // cache nodes
  const listContainer = document.getElementById('myRewardsList');
  if (!listContainer) return;

  const statusBadge = document.getElementById('statusBadge');

  // get all card anchor nodes (live NodeList)
  function getCards() {
    return Array.from(document.querySelectorAll('#myRewardsList .myreward-card-link'));
  }

  // normalise status string
  function norm(s) {
    return String(s || '').trim().toLowerCase();
  }

  // update the badge UI
  function updateStatusBadgeLabel(status) {
    status = norm(status);
    statusBadge.className = 'badge status-badge';
    if (status === 'active') {
      statusBadge.classList.add('status-active');
      statusBadge.textContent = 'Active';
    } else if (status === 'used') {
      statusBadge.classList.add('status-used');
      statusBadge.textContent = 'Used';
    } else if (status === 'expired') {
      statusBadge.classList.add('status-expired');
      statusBadge.textContent = 'Expired';
    } else {
      statusBadge.classList.add('status-muted');
      statusBadge.textContent = 'All';
    }
  }

  // apply filter to DOM anchors
  function applyFilter(status) {
    status = norm(status);
    const cards = getCards();
    let visible = 0;

    cards.forEach(card => {
      const s = norm(card.dataset.status || '');
      let show = (status === 'all') ? true : (s === status);
      if (!card.dataset.status && status !== 'all') show = false;

      card.style.display = show ? '' : 'none';
      if (show) visible++;
    });

    // handle "no results for this status"
    let noBlock = listContainer.querySelector('.no-rewards');
    if (visible === 0) {
      if (!noBlock) {
        noBlock = document.createElement('div');
        noBlock.className = 'no-rewards p-4 text-center';
        noBlock.innerHTML = '<h5>No rewards yet</h5><p class="text-muted">You haven\'t claimed any rewards for this status.</p><a href="{{ route('customer.rewards') }}" class="btn btn-primary">Browse Rewards</a>';
        listContainer.appendChild(noBlock);
      } else {
        noBlock.style.display = '';
      }
    } else if (noBlock) {
      noBlock.style.display = 'none';
    }
  }

  // when a dropdown item is clicked (delegation)
  document.body.addEventListener('click', function(e){
    const el = e.target.closest('.status-option');
    if (!el) return; // not a status option

    e.preventDefault();

    const selected = el.dataset.status ? norm(el.dataset.status) : 'all';

    // mark active item visually (remove active from siblings)
    document.querySelectorAll('.status-option').forEach(i => i.classList.remove('active'));
    el.classList.add('active');

    // update badge label and apply filter
    updateStatusBadgeLabel(selected);
    applyFilter(selected);
  });

  // initial filter (default to 'active')
  updateStatusBadgeLabel('active');
  applyFilter('active');

});
</script>
@endpush
