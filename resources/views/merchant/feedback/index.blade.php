@extends('merchant.layouts.app')

@section('title','Feedback')
@section('page-title','Feedback')

@section('content')
<div class="card p-3">

  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Feedback Responses</h5>

    <div class="d-flex gap-2 align-items-center">
      <form method="get" action="{{ route('merchant.feedback.index', $merchantId) }}" class="d-flex">
        <input name="q" value="{{ $q ?? '' }}" class="form-control form-control-sm me-2" placeholder="Search by phone">
        <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
      </form>

      <button class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#settingsModal">
        Feedback Setting
      </button>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table table-hover align-middle">
      <thead>
        <tr>
          <th style="width:60px">No.</th>
          <th>Phone No.</th>
          <th style="width:120px">Rating</th>
          <th>Response</th>
          <th style="width:200px">Time</th>
          <th style="width:160px">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($responses as $i => $r)
          <tr>
            <td>{{ $loop->iteration + ( ($responses->currentPage()-1) * $responses->perPage() ) }}</td>
            <td>{{ $r->customer_phone ?? '-' }}</td>
            <td>
              @if($r->rating)
                @for($s=1;$s<=5;$s++)
                  <i class="bi {{ $s <= $r->rating ? 'bi-star-fill' : 'bi-star' }}"></i>
                @endfor
              @else
                -
              @endif
            </td>
            <td style="max-width:320px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">
              {{ \Illuminate\Support\Str::limit($r->answers, 80) }}
            </td>
            <td>{{ \Carbon\Carbon::parse($r->created_at)->format('d M Y, H:i') }}</td>
            <td>
              <button class="btn btn-outline-secondary btn-sm view-feedback-btn"
                      data-id="{{ $r->id }}" data-bs-toggle="modal" data-bs-target="#viewModal">
                View
              </button>

              <form method="POST" action="{{ route('merchant.feedback.destroy', [$merchantId, $r->id]) }}"
                    class="d-inline-block ms-1 delete-feedback-form">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </td>
          </tr>
        @empty
          <tr><td colspan="6" class="text-center text-muted">No feedback yet.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-3">
    {{ $responses->links() }}
  </div>
</div>

{{-- View modal --}}
<div class="modal fade" id="viewModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Feedback Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <dl class="row">
          <dt class="col-3">Name</dt><dd class="col-9" id="v_name">-</dd>
          <dt class="col-3">Email</dt><dd class="col-9" id="v_email">-</dd>
          <dt class="col-3">Phone</dt><dd class="col-9" id="v_phone">-</dd>
          <dt class="col-3">Rating</dt><dd class="col-9" id="v_rating">-</dd>
          <dt class="col-3">Submitted</dt><dd class="col-9" id="v_time">-</dd>
          <dt class="col-3">Response</dt><dd class="col-9" id="v_answers"></dd>
        </dl>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Close</button>
      </div>
    </div>
  </div>
</div>

{{-- Settings modal --}}
<div class="modal fade" id="settingsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="post" action="{{ route('merchant.feedback.settings.update', $merchantId) }}" class="modal-content">
      @csrf

      <div class="modal-header">
        <h5 class="modal-title">Feedback Setting</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <div class="mb-2">
          <label class="form-label">Feedback question</label>
          <textarea name="title" rows="3" class="form-control">{{ old('title', $form->title ?? '') }}</textarea>
        </div>

        <div class="mb-2">
          <label class="form-label">Reward points for first review</label>
          <input name="reward_point" type="number" min="0" step="1" class="form-control"
                 value="{{ old('reward_point', $form->reward_point ?? 0) }}">
          <div class="form-text">Customers will receive this many points on their first submission (if you implement awarding logic).</div>
        </div>
      </div>

      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" type="submit">Save</button>
      </div>
    </form>
  </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  // View feedback: fetch JSON and populate modal
  document.querySelectorAll('.view-feedback-btn').forEach(btn => btn.addEventListener('click', function() {
    const id = this.dataset.id;
    // build URL safely: /merchant/{merchantId}/feedback/{id}
    const url = "{{ url('/merchant/'.$merchantId.'/feedback') }}/" + id;

    fetch(url, {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(res => {
        if (!res.ok) throw new Error('Failed to fetch');
        return res.json();
      })
      .then(json => {
        const r = json.response;
        const c = json.customer || {};
        const createdIso = r.created_at_iso || r.created_at;
        document.getElementById('v_name').textContent = (c.name || '-');
        document.getElementById('v_email').textContent = (c.email || '-');
        document.getElementById('v_phone').textContent = (c.phone || '-');
        document.getElementById('v_rating').innerHTML = (r.rating ? Array.from({length:5}).map((_,i)=> i<r.rating ? '<i class=\"bi bi-star-fill\"></i>':'<i class=\"bi bi-star\"></i>').join('') : '-');
        document.getElementById('v_time').textContent = (createdIso ? (new Date(createdIso)).toLocaleString() : '-');        
        document.getElementById('v_answers').textContent = r.answers || '-';}).catch(err => {console.error(err);
        alert('Failed to load feedback details.');
      });
  }));

  // Delete confirmation
  document.querySelectorAll('.delete-feedback-form').forEach(f => f.addEventListener('submit', function(e){
    if(!confirm('Delete this feedback? This action cannot be undone.')) e.preventDefault();
  }));
});
</script>
@endpush

