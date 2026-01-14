@extends('admin.layouts.app')

@section('title','Merchant Details')

@section('content')
<div class="card p-4">
  <div class="d-flex align-items-center justify-content-between mb-2">
    <h5 class="mb-0">Merchant #{{ $merchant->id }}</h5>
    <a href="{{ route('admin.merchants.index') }}" class="btn btn-sm btn-outline-secondary">Back</a>
  </div>

  <dl class="row">
    <dt class="col-sm-3">Name</dt>
    <dd class="col-sm-9">{{ $merchant->name }}</dd>

    <dt class="col-sm-3">Email</dt>
    <dd class="col-sm-9">{{ $merchant->email }}</dd>

    <dt class="col-sm-3">Phone</dt>
    <dd class="col-sm-9">{{ $merchant->phone ?? '—' }}</dd>

    <dt class="col-sm-3">Industry</dt>
    <dd class="col-sm-9">{{ $merchant->industry ?? '—' }}</dd>

    <dt class="col-sm-3">Role</dt>
    <dd class="col-sm-9"><span class="badge bg-secondary text-uppercase">{{ $merchant->user_role }}</span></dd>

    <dt class="col-sm-3">Created</dt>
    <dd class="col-sm-9">{{ $merchant->created_at }}</dd>

    <dt class="col-sm-3">Updated</dt>
    <dd class="col-sm-9">{{ $merchant->updated_at }}</dd>
  </dl>
</div>

<div class="card p-4 mt-3">
  <h6 class="mb-3">Quick Stats</h6>
  <div class="row g-3">
    <div class="col-md-4">
      <div class="p-3 border rounded bg-white">
        <div class="text-muted">Customers</div>
        <div class="fs-4 fw-bold">{{ $customersCount }}</div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="p-3 border rounded bg-white">
        <div class="text-muted">Rewards</div>
        <div class="fs-4 fw-bold">{{ $rewardsCount }}</div>
      </div>
    </div>
  </div>
</div>
@endsection
