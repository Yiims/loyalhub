<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', 'Merchant Portal') - LoyalHub</title>

  <!-- Bootstrap 5 (CDN) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Optional icons (Bootstrap icons) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">

  <!-- Custom CSS for merchant portal -->
  <link href="{{ asset('css/merchant.css') }}" rel="stylesheet">
</head>
<body>

  <div class="merchant-wrap d-flex">
    <!-- Sidebar -->
    @include('merchant.partials.sidebar')

    <!-- Main content area -->
    <div class="merchant-main flex-grow-1">
      @include('merchant.partials.topbar')

      <main class="merchant-content p-4">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if (session('error'))
            <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <!-- Delete confirmation modal (Bootstrap 5) -->
    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
        <form id="deleteForm" method="POST" action="">
            @csrf
            @method('DELETE')

            <div class="modal-header">
            <h5 class="modal-title" id="confirmDeleteModalLabel">Confirm delete</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
            <p>Are you sure you want to delete this reward?</p>
            <p><strong id="modalRewardTitle"></strong></p>
            <div class="text-muted small">This action cannot be undone.</div>
            </div>

            <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger">Yes, delete</button>
            </div>
        </form>
        </div>
    </div>
    </div>
    
        @yield('content')
      </main>
    </div>
  </div>

  


  <!-- Bootstrap bundle (popper included) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
