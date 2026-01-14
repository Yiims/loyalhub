@extends('customer.layouts.app')

@section('title','Rewards')

@section('content')
<div class="container-fluid px-0"> 

  {{-- Banner (full width inside the phone-screen) --}}
  <div id="rewardsBanner" class="rewards-banner">
    @php $bg = !empty($bannerUrl) ? $bannerUrl : asset('images/default_banner.jpg'); @endphp

    <x-banner :background="$bg">
      {{-- slot content for this page only (so other pages can use different content) --}}
      <div>
        <h2 class="banner-title">Rewards Centre</h2>

        <div class="banner-points">
          <div class="pts-block">
            <div class="pts-number">{{ number_format($customerPoints ?? 0) }}</div>
            <div class="pts-label">pts.</div>
          </div>
        </div>

        <div class="banner-nav">
          <a href="{{ route('customer.rewards') }}" class="nav-link active">Rewards List</a>
          <a href="{{ route('customer.myrewards') }}" class="nav-link">My Rewards</a>
        </div>
      </div>

      {{-- optional actions (logout)
      @slot('actions')
        <form method="POST" action="{{ route('customer.logout') }}">
          @csrf
          <button class="btn btn-logout btn-sm" type="submit"><i class="bi bi-box-arrow-right"></i></button>
        </form>
      @endslot --}}
    </x-banner>
  </div>

  {{-- toolbar with dropdown (filter) --}}
  <div class="toolbar d-flex align-items-center justify-content-between px-3 mt-2">
    <div class="active-filters">
      Active Filters:
      <span id="activeFiltersBadge" class="badge bg-light text-dark ms-2">Points Ascending</span>
    </div>

    <div>
      <div class="dropdown">
        <button class="btn btn-outline-primary btn-sm" id="openFilterBtn" data-bs-toggle="dropdown" aria-expanded="false">
          <i class="bi bi-filter"></i>
        </button>

        <div class="dropdown-menu dropdown-menu-end p-3" style="min-width:320px;">
          {{-- Claimable toggle --}}
          <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="onlyClaimableDropdown">
            <label class="form-check-label" for="onlyClaimableDropdown">Show only claimable rewards</label>
          </div>

          <div class="mb-2"><strong>Sort By</strong></div>
          <div class="list-group mb-2" id="sortOptions">
            <button type="button" class="list-group-item list-group-item-action sort-option active" data-sort="points-asc">
              <i class="bi bi-arrow-up-short me-2"></i>Points: Low to High
            </button>
            <button type="button" class="list-group-item list-group-item-action sort-option" data-sort="points-desc">
              <i class="bi bi-arrow-down-short me-2"></i>Points: High to Low
            </button>
            <button type="button" class="list-group-item list-group-item-action sort-option" data-sort="name-asc">
              <i class="bi bi-sort-alpha-down me-2"></i>Name: A to Z
            </button>
            <button type="button" class="list-group-item list-group-item-action sort-option" data-sort="name-desc">
              <i class="bi bi-sort-alpha-down-alt me-2"></i>Name: Z to A
            </button>
          </div>

          <div class="d-flex justify-content-end">
            <button id="applyFilterBtn" class="btn btn-primary btn-sm">Apply</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- rewards grid --}}
  <div class="rewards-grid px-2 mt-0" id="rewardsGrid">
    @foreach($rewards as $r)
      @php
        $claimable = ($customerPoints ?? 0) >= ($r->cost_in_points ?? $r->points ?? 0);
        $imgDefault = (isset($r->type) && strtolower($r->type) === 'gift') ? asset('images/default_gift.png') : asset('images/default_voucher.png');
        if(!empty($r->image_url)) {
            if(filter_var($r->image_url, FILTER_VALIDATE_URL)) $imgSrc = $r->image_url;
            elseif(\Illuminate\Support\Str::startsWith($r->image_url,['storage/','uploads/','images/','/'])) $imgSrc = asset(ltrim($r->image_url,'/'));
            else $imgSrc = asset('storage/' . ltrim($r->image_url,'/'));
        } else $imgSrc = $imgDefault;
      @endphp

      <a href="{{ route('customer.rewards.show', $r->id) }}" class="reward-card-link text-decoration-none">
        <div class="reward-card" 
            data-points="{{ (int)($r->cost_in_points ?? $r->points ?? 0) }}" 
            data-name="{{ strtolower($r->title) }}" 
            data-claimable="{{ $claimable ? '1' : '0' }}">
          <div class="card-inner">
            <div class="card-image" style="background-image:url('{{ $imgSrc }}')" onerror="this.style.backgroundImage='url({{ json_encode($imgDefault) }})'"></div>

            <div class="card-body">
              <div class="card-title text-dark">{{ $r->title }}</div>
              <div class="card-desc">{{ \Illuminate\Support\Str::limit($r->description ?? '-', 80) }}</div>
            </div>

            <div class="card-footer d-flex align-items-center justify-content-between">
              <div class="points">
                <strong>{{ number_format($r->cost_in_points ?? $r->points ?? 0) }}</strong> pts
              </div>

              <div class="cta">
                <!-- arrow icon -> acts as affordance; not a button -->
                <i class="bi bi-chevron-right" style="font-size:20px;"></i>
              </div>
            </div>
          </div>
        </div>
      </a>
    @endforeach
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

/* grid layout: 2 columns */
.rewards-grid {
  display:grid;
  grid-template-columns: repeat(2, 1fr);
  gap:8px;
  padding: 0px 12px 120px 12px; /* keep space for bottom nav */
  align-items: stretch;
  box-sizing: border-box;
}

/* make anchor wrappers behave as grid items */
/* ensure anchor wrappers behave as full-height grid items */
.rewards-grid > .reward-card-link {
  display:block;
  width:100%;
  box-sizing:border-box;
  min-width:0; /* important for grid shrink */
  height:100%;             /* << ensure wrapper fills grid cell */
}

/* --- Rewards Card --- */
.reward-card {
  background: #fff;
  border-radius: 12px;
  border: 1px solid #d3d3d3;
  overflow: hidden;
  box-shadow: 0 4px 10px rgba(0,0,0,0.05);
  display:flex;
  flex-direction:column;
  height:100%;
  min-height:0;
}

/* Card inner layout: vertical stack */
.reward-card .card-inner {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 0;
}

/* Image fixed height */
.reward-card .card-image {
  flex: 0 0 170px;
  background-size: cover;
  background-position: center;
  width: 100%;
  border-bottom: 1px solid rgba(0,0,0,0.04);
}

/* Body grows & truncates text properly */
.reward-card .card-body {
  flex:1 1 auto;          /* allow body to grow to fill the space */
  display:flex;
  flex-direction:column;
  justify-content:flex-start; /* you can use space-between if you want footer pinned lower */
  min-height:0;
  overflow:hidden;
  padding:10px;
}

/* Title: one line, ellipsis */
.reward-card .card-title {
  font-weight: 600;
  font-size: 14px;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 6px;
}

/* Description: clamp to 2 lines */
.reward-card .card-desc {
  display: -webkit-box;
  -webkit-line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  line-height: 1.25em;
  max-height: calc(1.25em * 2);
  font-size: 12px;
  color: #6b7280;
}

/* Footer (points + affordance) */
.reward-card .card-footer {
  flex: 0 0 auto;
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 10px;
  border-top: 1px solid rgba(0,0,0,0.04);
}

/* layout helpers */
.reward-card .card-body,
.reward-card .card-inner,
.reward-card .card-footer {
  min-width: 0;
}

/* wrapper hover */
.reward-card-link { display:block; color:inherit; position:relative; z-index:1; }
/* .reward-card-link .reward-card { transition: transform .12s ease; }
.reward-card-link:hover .reward-card { transform: translateY(-4px); box-shadow: 0 10px 26px rgba(0,0,0,0.08); } */

/* responsive */
@media (max-width:420px) {
  .rewards-grid { grid-template-columns: repeat(2, 1fr); gap:8px; }
  .reward-card .card-image { height: 140px; }
  .reward-card .card-title { font-size: 13px; }
}

/* logout button */
.btn-logout { background:#fff; color:#333; border-radius:6px; padding:6px 8px; border:none; }
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
  // elements (dropdown filter uses onlyClaimableDropdown)
  const applyBtn = document.getElementById('applyFilterBtn');
  const onlyClaimableEl = document.getElementById('onlyClaimableDropdown');
  const sortButtons = Array.from(document.querySelectorAll('.sort-option'));
  const activeBadge = document.getElementById('activeFiltersBadge');
  const grid = document.getElementById('rewardsGrid');

  // default state
  let filterState = {
    onlyClaimable: false,
    sortKey: 'points-asc'
  };

  // --- HELPERS ---
  // return anchors (.reward-card-link wrappers) so we keep the link when reattaching
  function getCardWrappers() {
    return Array.from(grid.querySelectorAll('.reward-card-link'));
  }

  // read data stored on inner .reward-card
  function readCardData(wrapper) {
    const inner = wrapper.querySelector('.reward-card');
    return {
      wrapper,
      inner,
      points: parseInt(inner.dataset.points || '0', 10),
      name: (inner.dataset.name || '').toLowerCase(),
      claimable: (inner.dataset.claimable === '1')
    };
  }

  function setActiveSortButton(key) {
    sortButtons.forEach(b => b.classList.toggle('active', b.dataset.sort === key));
  }

  // attach click to sort option buttons (visual)
  sortButtons.forEach(btn => btn.addEventListener('click', function(){
    sortButtons.forEach(b => b.classList.remove('active'));
    this.classList.add('active');
    filterState.sortKey = this.dataset.sort;
  }));

  // apply button
  applyBtn.addEventListener('click', function(){
    filterState.onlyClaimable = onlyClaimableEl.checked;
    applyFiltersAndSort();

    // update badge text
    let badgeText = '';
    switch(filterState.sortKey) {
      case 'points-asc': badgeText = 'Points Ascending'; break;
      case 'points-desc': badgeText = 'Points Descending'; break;
      case 'name-asc': badgeText = 'Name A to Z'; break;
      case 'name-desc': badgeText = 'Name Z to A'; break;
      default: badgeText = 'Filtered'; break;
    }
    if (filterState.onlyClaimable) badgeText = 'Claimable · ' + badgeText;
    activeBadge.textContent = badgeText;
  });

  // core function: filter & sort then re-attach wrappers (keeps <a>)
  function applyFiltersAndSort() {
    // read wrappers and their data
    const items = getCardWrappers().map(readCardData);

    // filter
    let filtered = items;
    if (filterState.onlyClaimable) {
      filtered = filtered.filter(c => c.claimable);
    }

    // sort
    if (filterState.sortKey === 'points-asc') {
      filtered.sort((a,b) => a.points - b.points);
    } else if (filterState.sortKey === 'points-desc') {
      filtered.sort((a,b) => b.points - a.points);
    } else if (filterState.sortKey === 'name-asc') {
      filtered.sort((a,b) => a.name.localeCompare(b.name));
    } else if (filterState.sortKey === 'name-desc') {
      filtered.sort((a,b) => b.name.localeCompare(a.name));
    }

    // reattach wrapper elements using a DocumentFragment (safer & faster)
    const frag = document.createDocumentFragment();
    filtered.forEach(c => frag.appendChild(c.wrapper));
    grid.innerHTML = '';
    grid.appendChild(frag);
  }

  // initial setup
  setActiveSortButton(filterState.sortKey);
  applyFiltersAndSort();
});
</script>
@endpush
