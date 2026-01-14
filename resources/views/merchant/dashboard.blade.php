@extends('merchant.layouts.app')

@section('title','Dashboard')
@section('page-title','Dashboard')

@section('content')
<div class="container-fluid">
  <div class="row">
    <div class="col-12">
      <div class="card p-4">
        <h4>Welcome, {{ $merchant->name }}</h4>
        <p class="text-muted">Manage your loyalty program from here.</p>
      </div>
    </div>
  </div>
</div>
@endsection

