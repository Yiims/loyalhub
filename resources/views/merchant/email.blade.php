{{-- resources/views/merchant/email.blade.php --}}
@extends('merchant.layouts.app')

@section('title','Email')
@section('page-title','Email')

@section('content')
<div class="card p-4 m-3">
  <h5 class="mb-3">Promotional Campaigns</h5>

  <form method="POST" action="{{ route('merchant.email.campaigns.store', $merchant->id) }}" class="mb-4">
    @csrf
    <div class="row g-2">
      <div class="col-md-4">
        <label class="form-label">Subject</label>
        <input name="subject" class="form-control" value="{{ old('subject') }}" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Schedule (optional)</label>
        <input name="scheduled_at" type="datetime-local" class="form-control" value="{{ old('scheduled_at') }}">
      </div>
      <div class="col-12">
        <label class="form-label">Body</label>
        <textarea
          name="body"
          rows="4"
          class="form-control"
          placeholder="Hi &#123;&#123;name&#125;&#125;, ...">{{ old('body') }}</textarea>
      </div>
    </div>
    <div class="mt-2 text-end">
      <button class="btn btn-primary">Create Campaign</button>
    </div>
  </form>

  <div class="table-responsive">
    <table class="table table-striped align-middle">
      <thead>
        <tr>
          <th>No.</th>
          <th>Subject</th>
          <th>Scheduled</th>
          <th>Status</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($campaigns as $c)
          <tr>
            <td>{{ $loop->iteration }}</td>
            <td>{{ $c->subject }}</td>
            <td>{{ $c->scheduled_at ? \Illuminate\Support\Carbon::parse($c->scheduled_at)->format('Y-m-d H:i') : '—' }}</td>
            <td>{{ ucfirst($c->status) }}</td>
            <td>
              @if($c->status === 'scheduled' && !$c->scheduled_at)
                <form method="POST" action="{{ route('merchant.email.campaigns.sendnow', [$merchant->id, $c->id]) }}">
                  @csrf
                  <button class="btn btn-sm btn-outline-primary">Send Now</button>
                </form>
              @else
                —
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="5" class="text-muted text-center">No campaigns yet.</td></tr>
        @endforelse
      </tbody>
    </table>
</div>

</div>
{{-- <div class="card p-4 m-3">
  @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif

  <h5 class="mb-3">Automations</h5>
  <form method="POST" action="{{ route('merchant.email.update', $merchant->id) }}">
    @csrf

    <div class="row">
      <div class="col-md-6">
        <h6>Expiring Reward Reminder</h6>

        <div class="form-check form-switch mb-2">
          <input
            class="form-check-input"
            type="checkbox"
            name="enable_expiring_reminder"
            id="enable_exp"
            value="1"
            {{ old('enable_expiring_reminder', optional($settings)->enable_expiring_reminder) ? 'checked' : '' }}>
          <label class="form-check-label" for="enable_exp">Enable</label>
        </div>

        <div class="mb-2">
          <label class="form-label">Remind days before</label>
          <input
            type="number"
            name="remind_days_before"
            class="form-control"
            min="1"
            max="60"
            value="{{ old('remind_days_before', optional($settings)->remind_days_before ?? 3) }}">
        </div>

        <div class="mb-3">
          <label class="form-label">Email Template</label>
          <textarea name="expiring_template" rows="4" class="form-control">{{ old('expiring_template', optional($settings)->expiring_template) }}</textarea>
          <small class="text-muted">
            Placeholders:
            <code>&#123;&#123;name&#125;&#125;</code>,
            <code>&#123;&#123;reward_title&#125;&#125;</code>,
            <code>&#123;&#123;expiry_date&#125;&#125;</code>
          </small>
        </div>
      </div>

      <div class="col-md-6">
        <h6>Birthday Email</h6>

        <div class="form-check form-switch mb-2">
          <input
            class="form-check-input"
            type="checkbox"
            name="enable_birthday"
            id="enable_bd"
            value="1"
            {{ old('enable_birthday', optional($settings)->enable_birthday) ? 'checked' : '' }}>
          <label class="form-check-label" for="enable_bd">Enable</label>
        </div>

        <div class="mb-3">
          <label class="form-label">Email Template</label>
          <textarea name="birthday_template" rows="6" class="form-control">{{ old('birthday_template', optional($settings)->birthday_template) }}</textarea>
          <small class="text-muted">
            Placeholders: <code>&#123;&#123;name&#125;&#125;</code>
          </small>
        </div>
      </div>
    </div>

    <div class="text-end">
      <button class="btn btn-primary">Save Settings</button>
    </div>
  </form>
</div> --}}


@endsection
