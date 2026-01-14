<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title','Customer Portal')</title>

  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  
  <link rel="stylesheet" href="{{ asset('css/banner.css') }}">

  <style>
    /* Phone-frame / black outside */
    body { margin:0; background:#000; font-family: Inter, Arial, sans-serif; -webkit-font-smoothing:antialiased; }
    .phone-frame-wrapper {  display:flex; align-items:center; justify-content:center; padding:0px 0; }
    .phone-frame {
      width: 420px;
      height: 740px;
      background: #111;
      padding: 0px;
      box-shadow: 0 10px 40px rgba(0,0,0,0.8);
      display: flex;
      align-items: center;
      justify-content: center;
    }

    /* phone-screen is the scrollable inner area */
    .phone-screen {
      width: 100%;
      height: 100%;
      background: #ffffff; /* top cover background will be overwritten by .cover */
      border-radius: 0px;
      overflow: hidden;
      display:flex;
      flex-direction: column;
      position: relative;
    }

    /* COVER */
    .cover {
      background: linear-gradient(180deg,#f6cabe,#efbdb0);
      height: 400px;
      display:flex;
      align-items:center;
      justify-content:center;
      position:relative;
      text-align:center;
    }
    .cover .logo { margin-top:8px; color:#111; }
    .cover .logo svg { width:86px; height:86px; }
    .cover .brand { font-weight:700; margin-top:6px; font-size:18px; }

    /* SCROLLABLE CONTENT */
    .phone-body {
      flex: 1 1 auto;
      overflow-y: auto;
      padding: 0; /* remove top padding so cover touches frame */
      padding-bottom: 110px; /* keep space for bottom nav */
      background: transparent;
      position: relative;
      height: 100%;
    }

    .phone-body .card { border-radius:12px; box-shadow: 0 6px 18px rgba(0,0,0,0.06); }

    /* profile card */
    /* PROFILE CARD fine-tuning */
    .profile-card { padding:12px; margin:10px; margin-top:-20px;margin-bottom:12px; border-radius:12px; }
    .profile-card .avatar { box-shadow: 0 6px 12px rgba(0,0,0,0.04); }
    .profile-card .profile-info { padding-left:4px; }
    .profile-card .profile-name { font-size:15px; letter-spacing:0.4px; }
    .badge-member { background:#1752c6; color:#fff; padding:6px 10px; border-radius:20px; font-size:12px; display:inline-block; margin-top:4px; }
    .profile-card a { color:inherit; }


    .stat { text-align:center; min-width:70px; }

    /* announcement */
    .announcement {margin:10px; padding:0px; overflow:hidden; box-shadow: 0 6px 18px rgba(0,0,0,0.06);}
    .announcement img { width:100%; border-radius:8px; height:200px; object-fit:cover; display:block; }

    /* bottom nav container inside phone (absolute) */
    /* bottom nav container: absolute inside phone-screen */
    .bottom-nav-wrapper {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;                 /* space from frame edge; adjust if needed */
    display: flex;
    justify-content: center;
    pointer-events: none;         /* allow inner nav to be clickable */
    padding: 0;
    box-sizing: border-box;
    z-index: 999;          /* ensure it sits above content */
    pointer-events: auto;  /* allow clicks to go through */
    }

    /* nav bar itself */
    .bottom-nav {
    pointer-events: auto;
    width: 100%; 
    height: 76px;
    background: #fff;
    border-radius: 0px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    box-shadow: 0 -6px 18px rgba(0,0,0,0.15);
    padding: 0;                   /* links control spacing */
    overflow: hidden;
    }

    .bottom-nav a { text-decoration:none; color:#333; font-size:12px; display:flex; flex-direction:column; align-items:center; gap:4px; }
    .bottom-nav svg { width:22px; height:22px; fill:currentColor; }

    /* small helper */
    .muted { color:#6b7280; font-size:13px; }

    /* hide default scrollbars on Webkit for a clean mockup */
    .phone-body::-webkit-scrollbar { width:0; background: transparent; }
  </style>

  @stack('styles')
</head>
<body>

  <div class="phone-frame-wrapper">
    <div class="phone-frame">
      {{-- <div class="notch"></div> --}}
      <div class="phone-screen">
        <!-- Scrollable area (now contains the cover so it scrolls away) -->
    <div class="phone-body" id="phoneBody">
      <main class="container-fluid px-0">

        <!-- COVER moved inside the scroll area so it scrolls up with content -->
        {{-- <div class="cover" id="pageCover">
          <div class="logo">
            <!-- simple SVG logo -->
            <svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden>
              <g fill="#111">
                <circle cx="20" cy="16" r="6"></circle>
                <circle cx="44" cy="16" r="6"></circle>
                <circle cx="32" cy="10" r="6"></circle>
                <path d="M12 44c0-6 10-10 20-10s20 4 20 10v6H12v-6z"></path>
              </g>
            </svg>
            <div class="brand">ABC Membership</div>
          </div>
        </div> --}}

        <!-- page content (yield) -->
        @yield('content')

      </main>
    </div>
    @yield('page-bottom-bar')
        <div class="bottom-nav-wrapper">
          @include('customer.partials.bottom_nav')
        </div>
      </div>
    </div>
  </div>

  <!-- Bootstrap JS and Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  @stack('scripts')
</body>
</html>
