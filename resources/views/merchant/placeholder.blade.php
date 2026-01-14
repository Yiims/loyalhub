@extends('merchant.layouts.app')

@section('title', $title ?? 'Page')
@section('page-title', $title ?? 'Page')

@section('content')
<div class="card p-4">
  <h5>{{ $title ?? 'Page' }}</h5>
  <p class="text-muted">This page is a placeholder. Implement the feature here later.</p>
</div>
@endsection
