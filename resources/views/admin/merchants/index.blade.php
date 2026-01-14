@extends('admin.layouts.app')

@section('title','Merchants')

@section('content')
@if(session('success'))
  <div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="card p-3">
  <div class="d-flex align-items-center justify-content-between">
    <h5 class="mb-0">Merchants</h5>

    <div class="d-flex align-items-center gap-2">
      <form method="get" class="d-flex">
        <input type="search" class="form-control form-control-sm me-2" name="q" value="{{ $q }}" placeholder="Search name/email/phone">
        <button class="btn btn-sm btn-outline-primary">Search</button>
      </form>

      {{-- <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addMerchantModal">
        Add Merchant
      </button> --}}
    </div>
  </div>

  <div class="table-responsive mt-3">
    <table class="table table-hover align-middle">
      <thead class="table-light">
        <tr>
          <th style="width:64px;">ID</th>
          <th>Name</th>
          <th>Email</th>
          {{-- <th>Phone</th> --}}
          <th>Industry</th>
          <th>Role</th>
          <th style="width:160px;">Action</th>
        </tr>
      </thead>
      <tbody>
        @forelse($merchants as $m)
        <tr>
          <td>{{ $m->id }}</td>
          <td>{{ $m->name }}</td>
          <td>{{ $m->email }}</td>
          {{-- <td>{{ $m->phone ?? '—' }}</td> --}}
          <td>{{ $m->industry ?? '—' }}</td>
          <td><span class="badge bg-secondary text-uppercase">{{ $m->user_role }}</span></td>
          <td>
            <a href="{{ route('admin.merchants.show', $m->id) }}" class="btn btn-sm btn-outline-secondary">View</a>
            <form method="POST" action="{{ route('admin.merchants.destroy', $m->id) }}" class="d-inline-block ms-1"
                  onsubmit="return confirm('Delete this merchant? This action cannot be undone.');">
              @csrf
              @method('DELETE')
              <button class="btn btn-sm btn-danger">Delete</button>
            </form>
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="text-center text-muted">No merchants found.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="mt-2">
    {{ $merchants->links() }}
  </div>
</div>

{{-- Add Merchant Modal --}}
<div class="modal fade" id="addMerchantModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="{{ route('admin.merchants.store') }}" class="modal-content">
      @csrf
      <div class="modal-header">
        <h5 class="modal-title">Add Merchant</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <div class="mb-2">
          <label class="form-label">Name</label>
          <input name="name" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Email</label>
          <input name="email" type="email" class="form-control" required>
        </div>
        <div class="mb-2">
          <label class="form-label">Phone</label>
          <input name="phone" class="form-control">
        </div>
        <div class="mb-2">
          <label class="form-label">Industry</label>
          <input name="industry" class="form-control">
        </div>
        <div class="mb-2">
          <label class="form-label">Role</label>
          <select name="user_role" class="form-select" required>
            <option value="merchant" selected>Merchant</option>
            <option value="admin">Admin</option>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button class="btn btn-light" data-bs-dismiss="modal" type="button">Cancel</button>
        <button class="btn btn-primary">Create</button>
      </div>
    </form>
  </div>
</div>
@endsection
