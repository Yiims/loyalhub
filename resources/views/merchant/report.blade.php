@extends('merchant.layouts.app')

@section('title','Merchant Report')
@section('page-title','Merchant Report')

@section('content')
<div class="container-fluid px-0">

  {{-- HEADER --}}
  <div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center">
      <div>
        <h5 class="mb-0">Report</h5>
        <small class="text-muted">Summary for selected date range</small>
      </div>

      <div class="d-flex align-items-center gap-2">
        <form method="get" action="{{ route('merchant.reports.index', $merchant->id) }}" class="d-flex gap-2 align-items-center">
          <input type="date" name="start" value="{{ optional($startDate)->toDateString() ?? '' }}" class="form-control form-control-sm">
          <input type="date" name="end" value="{{ optional($endDate)->toDateString() ?? '' }}" class="form-control form-control-sm">
          <button class="btn btn-sm btn-outline-primary">Apply</button>
        </form>

        <form method="get" action="{{ route('merchant.reports.export', $merchant->id) }}">
          <input type="hidden" name="start" value="{{ optional($startDate)->toDateString() ?? '' }}">
          <input type="hidden" name="end" value="{{ optional($endDate)->toDateString() ?? '' }}">
        </form>
      </div>
    </div>
  </div>

  {{-- KPI ROW --}}
  <div class="row g-2 mb-3">
    @php
      $kpis = [
        'Total Customers' => $totalCustomers ?? 0,
        'New Customers' => $newCustomers ?? 0,
        'Active Customers' => $activeCustomers ?? 0,
        'Feedbacks' => $feedbackCount ?? 0,
      ];
    @endphp
    @foreach($kpis as $label => $val)
      <div class="col-6 col-md-3">
        <div class="card p-2 text-center">
          <div class="small text-muted">{{ $label }}</div>
          <div class="h5 m-0">{{ number_format($val) }}</div>
        </div>
      </div>
    @endforeach
  </div>

  {{-- MAIN SELECTABLE CHART --}}
  <div class="card p-3 mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
      <h6 class="mb-0" id="mainChartTitle">Points: Earned vs Redeemed</h6>
      <select id="chartTypeSelect" class="form-select form-select-sm" style="width:260px;">
        <option value="points">Points: Earned vs Redeemed</option>
        <option value="customers">Customer Growth</option>
        <option value="rewards">Top Redeemed Rewards</option>
        <option value="newReturning">New vs Returning Customers</option>
        <option value="topSpenders">Top Customers by Spending</option>
      </select>
    </div>

    <div class="chart-wrapper">
      <canvas id="mainChart"></canvas>
    </div>
  </div>

  {{-- SECOND ROW --}}
  <div class="row g-3 mb-3">

    {{-- DONUT --}}
    <div class="col-12 col-md-4">
      <div class="card p-3 h-100">
        <h6 class="mb-2">Points Utilization</h6>
        <div class="chart-wrapper" style="height:220px;">
          <canvas id="pointsRatioChart"></canvas>
        </div>
        <small class="text-muted">Earned vs Redeemed</small>
      </div>
    </div>

    {{-- CUSTOMER GROWTH --}}
    <div class="col-12 col-md-8">
      <div class="card p-3 h-100">
        <h6 class="mb-2">Customer Growth Trend</h6>
        <div class="chart-wrapper">
          <canvas id="customerGrowthChart"></canvas>
        </div>
      </div>
    </div>
  </div>

  {{-- REFERRAL FUNNEL --}}
  <div class="card p-3 mb-3">
    <h6 class="mb-2">Referral Funnel</h6>
    <div class="chart-wrapper">
      <canvas id="referralFunnelChart"></canvas>
    </div>
  </div>

  {{-- FOOTER KPIs --}}
  <div class="row g-2">
    <div class="col-6 col-md-3">
      <div class="card p-2 text-center">
        <div class="small text-muted">Referrals Completed</div>
        <div class="h5 m-0">{{ $referralCompleted ?? 0 }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-2 text-center">
        <div class="small text-muted">Referrals Pending</div>
        <div class="h5 m-0">{{ $referralPending ?? 0 }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-2 text-center">
        <div class="small text-muted">Points Earned</div>
        <div class="h5 m-0">{{ $pointsEarned ?? 0 }}</div>
      </div>
    </div>
    <div class="col-6 col-md-3">
      <div class="card p-2 text-center">
        <div class="small text-muted">Points Redeemed</div>
        <div class="h5 m-0">{{ $pointsRedeemed ?? 0 }}</div>
      </div>
    </div>
  </div>

  <div style="height:80px;"></div>
</div>
@endsection

@push('styles')
<style>
.chart-wrapper {
  width: 100%;
  height: 260px;
  position: relative;
}
.chart-wrapper canvas {
  width:100% !important;
  height:100% !important;
}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

  const chartData = {
  points: {
    title: 'Points: Earned vs Redeemed',
    type: 'line',
    labels: {!! json_encode($labels ?? []) !!},
    datasets: [
      { label:'Earned', data:{!! json_encode($earnSeries ?? []) !!}, borderColor:'#1f6feb', tension:0.2 },
      { label:'Redeemed', data:{!! json_encode($redeemSeries ?? []) !!}, borderColor:'#c51c14', tension:0.2 }
    ]
  },

  customers: {
    title: 'Customer Growth',
    type: 'line',
    labels: {!! json_encode($customerGrowthLabels ?? []) !!},
    datasets: [
      { label:'Customers', data:{!! json_encode($customerGrowthSeries ?? []) !!}, borderColor:'#198754', tension:0.2 }
    ]
  },

  rewards: {
    title: 'Top Redeemed Rewards',
    type: 'bar',
    labels: {!! json_encode($rewardLabels ?? []) !!},
    datasets: [
      { label:'Redemptions', data:{!! json_encode($rewardRedemptionSeries ?? []) !!}, backgroundColor:'#6f42c1' }
    ]
  },

  // NEW vs RETURNING (BAR CHART)
  newReturning: {
    title: 'New vs Returning Customers',
    type: 'bar',
    labels: {!! json_encode(array_keys($newVsReturning ?? [])) !!},
    datasets: [{
      label: 'Customers',
      data: {!! json_encode(array_values($newVsReturning ?? [])) !!},
      backgroundColor: ['#0d6efd', '#198754']
    }]
  },

  // ✅ TOP CUSTOMERS BY SPENDING
  topSpenders: {
    title: 'Top Customers by Spending (RM)',
    type: 'bar',
    labels: {!! json_encode($topSpenderLabels ?? []) !!},
    datasets: [{
      label: 'Total Spending (RM)',
      data: {!! json_encode($topSpenderSeries ?? []) !!},
      backgroundColor: '#fd7e14'
    }]
  }
};

  let mainChart;
  const ctx = document.getElementById('mainChart');

  function renderMainChart(key) {
  if (mainChart) mainChart.destroy();

  document.getElementById('mainChartTitle').textContent = chartData[key].title;

  mainChart = new Chart(ctx, {
    type: chartData[key].type,
    data: chartData[key],
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' }
      },
      scales: chartData[key].type === 'doughnut'
        ? {}
        : { y: { beginAtZero: true } }
    }
  });
}

  renderMainChart('points');

  document.getElementById('chartTypeSelect').addEventListener('change', e => {
    renderMainChart(e.target.value);
  });

  new Chart(document.getElementById('pointsRatioChart'), {
    type:'doughnut',
    data:{
      labels:['Earned','Redeemed'],
      datasets:[{
        data:[{{ $pointsEarned ?? 0 }}, {{ $pointsRedeemed ?? 0 }}],
        backgroundColor:['#1f6feb','#c51c14']
      }]
    }
  });

  new Chart(document.getElementById('customerGrowthChart'), {
    type:'line',
    data:{
      labels:{!! json_encode($customerGrowthLabels ?? []) !!},
      datasets:[{
        label:'Customers',
        data:{!! json_encode($customerGrowthSeries ?? []) !!},
        borderColor:'#198754',
        tension:0.2
      }]
    },
    options:{ responsive:true, maintainAspectRatio:false }
  });

  new Chart(document.getElementById('referralFunnelChart'), {
    type:'bar',
    data:{
      labels:{!! json_encode(array_keys($referralFunnel ?? [])) !!},
      datasets:[{
        label:'Count',
        data:{!! json_encode(array_values($referralFunnel ?? [])) !!},
        backgroundColor:'#fd7e14'
      }]
    },
    options:{ responsive:true, maintainAspectRatio:false }
  });

});
</script>
@endpush
