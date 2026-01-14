<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>@yield('title','Admin')</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body{ background:#f7f7f9; }
    .admin-header{ background:#fff; border-bottom:1px solid #eee; }
  </style>
</head>
<body>
  <header class="admin-header py-2 mb-3">
    <div class="container d-flex align-items-center justify-content-between">
      <h5 class="m-0">Admin</h5>
      <div>
        <a href="{{ route('admin.merchants.index') }}" class="btn btn-sm btn-outline-secondary">Merchants</a>
        <a href="{{ url('/merchant/logout') }}" class="btn btn-sm btn-outline-danger">Logout</a>
      </div>
    </div>
  </header>

  <main class="container mb-5">
    @yield('content')
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
