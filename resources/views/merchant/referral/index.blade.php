@extends('merchant.layouts.app')
@section('title','Referral')
@section('page-title','Referral')

@section('content')
<div class="card p-4 m-5">
  <h5 class="mb-3">Referral Settings</h5>
  {{-- @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif --}}

  <form method="post" action="{{ route('merchant.referral.settings.save', $merchant->id) }}" class="mb-4">
    @csrf
    <div class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Referrer Reward Type (Inviter)</label>
        <select class="form-select" name="referrer_reward_type">
          <option value="points" {{ $settings->referrer_reward_type==='points'?'selected':'' }}>Points</option>
          <option value="reward" {{ $settings->referrer_reward_type==='reward'?'selected':'' }}>Voucher/Gift (Reward)</option>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label">Points</label>
        <input type="number" name="referrer_points" class="form-control" value="{{ $settings->referrer_points }}">
      </div>
      <div class="col-md-4">
        <label class="form-label">Referrer Reward</label>
        <select class="form-select" name="referrer_reward_id">
          <option value="">-- Select Reward --</option>
          @foreach($rewards as $r)
            <option value="{{ $r->id }}" {{ (int)$settings->referrer_reward_id===(int)$r->id?'selected':'' }}>{{ $r->title }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label">Referee Reward Type (New Customer)</label>
        <select class="form-select" name="referee_reward_type">
          {{-- <option value="points" {{ $settings->referee_reward_type==='points'?'selected':'' }}>Points</option> --}}
          <option value="reward" {{ $settings->referee_reward_type==='reward'?'selected':'' }}>Voucher/Gift (Reward)</option>
        </select>
      </div>
      {{-- <div class="col-md-4">
        <label class="form-label">Referee Points</label>
        <input type="number" name="referee_points" class="form-control" value="{{ $settings->referee_points }}">
      </div> --}}
      <div class="col-md-4">
        <label class="form-label">Referee Reward (Upon Join)</label>
        <select class="form-select" name="referee_reward_id">
          <option value="">-- Select Reward --</option>
          @foreach($rewards as $r)
            <option value="{{ $r->id }}" {{ (int)$settings->referee_reward_id===(int)$r->id?'selected':'' }}>{{ $r->title }}</option>
          @endforeach
        </select>
      </div>

      <div class="col-md-4">
        <label class="form-label">Reward Condition For Referrer</label>
        <select class="form-select" name="trigger">
          <option value="on_join" {{ $settings->trigger==='on_join'?'selected':'' }}>Reward upon join</option>
          <option value="on_first_purchase" {{ $settings->trigger==='on_first_purchase'?'selected':'' }}>When new customer makes first purchase</option>
        </select>
      </div>
    </div>

    <div class="mt-3 text-end">
      <button class="btn btn-primary">Save</button>
    </div>
  </form>

  <h5 class="mb-2">Referral Tracking</h5>
  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead><tr>
        <th>No.</th><th>Referrer</th><th>Referee</th><th>Status</th><th>Trigger</th><th>Created</th><th>Completed</th>
      </tr></thead>
      <tbody>
        @foreach($referrals as $i => $row)
        <tr>
          <td>{{ $referrals->firstItem() + $i }}</td>
          <td>{{ $row->referrer_name ?? '-' }}<br><small class="text-muted">{{ $row->referrer_phone }}</small></td>
          <td>{{ $row->referee_name ?? '-' }}<br><small class="text-muted">{{ $row->referee_phone }}</small></td>
          <td>{{ ucfirst($row->status) }}</td>
          <td>{{ str_replace('_',' ', $row->trigger) }}</td>
          <td>{{ \Carbon\Carbon::parse($row->created_at)->format('Y-m-d H:i') }}</td>
          <td>{{ $row->completed_at ? \Carbon\Carbon::parse($row->completed_at)->format('Y-m-d H:i') : '-' }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>

  <div class="mt-2">{{ $referrals->links() }}</div>
</div>
@endsection
