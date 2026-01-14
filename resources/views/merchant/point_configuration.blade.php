@extends('merchant.layouts.app')

@section('title','Point Configuration')
@section('page-title','Point Configuration')

@section('content')
<div class="card p-4 m-5">
  {{-- @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif --}}

  <form method="POST" action="{{ route('merchant.pointConfig.update', $merchant->id) }}">
    @csrf
    @method('PUT')

    <div class="mb-3">
      <label class="form-label">Points per RM (unit)</label>
      <div class="input-group">
        <input name="points_per_unit" type="number" min="0" step="1"
               class="form-control @error('points_per_unit') is-invalid @enderror"
               value="{{ old('points_per_unit', $rule->points_per_unit ?? 1) }}" required>
      </div>
      @error('points_per_unit') <div class="invalid-feedback">{{ $message }}</div> @enderror
      <small class="form-text text-muted">How many points the customer gets per RM spent.</small>
    </div>

    <div class="mb-3">
      <label class="form-label">Minimum spending to earn points (RM)</label>
      <div class="input-group">
        <span class="input-group-text">RM</span>
        <input name="spending_min" type="number" min="0.01" step="0.01"
               class="form-control @error('spending_min') is-invalid @enderror"
               value="{{ old('spending_min', number_format($rule->spending_min ?? 1.00, 2, '.', '')) }}" required>
      </div>
      @error('spending_min') <div class="invalid-feedback">{{ $message }}</div> @enderror
      <small class="form-text text-muted">Minimum purchase required for points to apply.</small>
    </div>

    <div class="d-flex justify-content-end">
      <a href="{{ route('merchant.pointConfig.edit', $merchant->id) }}" class="btn btn-light me-2">Cancel</a>
      <button class="btn btn-primary" type="submit">Save</button>
    </div>
  </form>
</div>
@endsection
