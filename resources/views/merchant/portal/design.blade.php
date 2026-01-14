@extends('merchant.layouts.app')

@section('title','Portal Design')
@section('page-title','Portal Design')

@section('content')
<div class="card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0">Customer Portal Design</h5>
  </div>

  {{-- @if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
  @endif --}}
  @if($errors->any())
    <div class="alert alert-danger">
      <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
  @endif

  <form method="POST" action="{{ route('merchant.portal.design.update', $merchant->id) }}" enctype="multipart/form-data">
    @csrf

    <div class="row g-4">
      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h6 class="fw-bold">Home Page Cover Image</h6>
          <p class="text-muted mb-2">Shown at the top of the customer Home page.</p>

          <div class="mb-3">
            <label class="form-label">Upload new cover</label>
            <input type="file" name="home_cover" class="form-control" accept="image/*">
          </div>

          <div>
            <div class="text-muted mb-2">Current:</div>
            @if(!empty($settings->home_cover_image_url))
              <img src="{{ asset($settings->home_cover_image_url) }}" alt="Home Cover" class="img-fluid rounded border"style="max-height: 300px">
            @else
              <div class="border rounded p-3 text-muted">No cover set</div>
            @endif
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="border rounded p-3 h-100">
          <h6 class="fw-bold">Banner Image</h6>
          <p class="text-muted mb-2">Banner Image shown on other pages.</p>

          <div class="mb-3">
            <label class="form-label">Upload new banner</label>
            <input type="file" name="banner" class="form-control" accept="image/*">
          </div>

          <div>
            <div class="text-muted mb-2">Current:</div>
            @if(!empty($settings->banner_image_url))
              <img src="{{ asset($settings->banner_image_url) }}" alt="Banner" class="img-fluid rounded border"style="max-height: 300px" >
            @else
              <div class="border rounded p-3 text-muted">No banner set</div>
            @endif
          </div>
        </div>
      </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
      <button type="submit" class="btn btn-primary">Save Changes</button>
    </div>
  </form>
</div>
@endsection
