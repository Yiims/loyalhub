@extends('merchant.layouts.app')
@section('title','News Feed')
@section('page-title','News Feed')
@section('content')
<div class="container p-3">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5>News Feed</h5>
    <a href="{{ route('merchant.announcements.create') }}" class="btn btn-primary btn-sm">Create</a>
  </div>

  <table class="table">
  <thead>
    <tr>
      <th></th>
      <th>Image</th>
      <th>Title</th>
      <th>Action</th>
      <th>Active</th>
      <th></th>
    </tr>
  </thead>

  <tbody id="announcements-list">
    @foreach($announcements as $a)
      <tr data-id="{{ $a->id }}">
        <td style="width:40px; cursor:grab;" class="align-middle">
          <i class="bi bi-grip-vertical"></i>
        </td>
        <td style="width:120px;"><img src="{{ $a->image_url?asset($a->image_url):'https://via.placeholder.com/120x60' }}" style="width:120px;height:60px;object-fit:cover;border-radius:6px;"></td>
        <td class="align-middle">{{ $a->title }}</td>
        <td class="align-middle">{{ $a->action_type }} {{ $a->action_value ? ' - '.$a->action_value : '' }}</td>
        <td class="align-middle">{{ $a->is_active ? 'Yes' : 'No' }}</td>
        <td class="text-end align-middle">
          <div class="d-flex justify-content-end gap-2">
            <a href="{{ route('merchant.announcements.edit',$a->id) }}" class="btn btn-sm btn-outline-primary">Edit</a>
            <form action="{{ route('merchant.announcements.destroy',$a->id) }}" method="POST" onsubmit="return confirm('Delete?')">
              @csrf @method('DELETE')
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </div>
        </td>
      </tr>
    @endforeach
  </tbody>
</table>

</div>
@endsection

@push('scripts')
<!-- include SortableJS from CDN -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const el = document.getElementById('announcements-list');
  if (!el) return;

  let sortable = Sortable.create(el, {
    handle: '.bi-grip-vertical', // drag handle
    animation: 150,
    onEnd: function (evt) {
      // collect ids in order
      const ids = Array.from(el.querySelectorAll('tr[data-id]')).map(r => r.getAttribute('data-id'));

      // send AJAX
      fetch("{{ route('merchant.announcements.reorder') }}", {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': '{{ csrf_token() }}',
          'Accept': 'application/json'
        },
        body: JSON.stringify({ order: ids })
      })
      .then(r => r.json())
      .then(data => {
        if (data.status !== 'ok') {
          console.error('Reorder error',data);
          alert('Unable to save new order.');
        }
      })
      .catch(err => {
        console.error(err);
        alert('Unable to save new order (network).');
      });
    }
  });
});
</script>
@endpush

