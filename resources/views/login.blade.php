<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Sign in · Bio-Display</title>
  <!-- Bootstrap 5 + Icons (lightweight) -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
  <div class="container-fluid p-0">
    <div class="row g-0 vh-100">
      <!-- LEFT: Login form (always visible) -->
      <div class="col-lg-6 d-flex align-items-center justify-content-center bg-white p-4">
        <div class="login-card">
          <!-- Bio-Rad Display logo -->
          <div class="d-flex align-items-center gap-2 mb-4">
            <span class="br-pill">Bio-Rad</span>
            <span class="fw-bold fs-5" style="color: var(--br-dark);">Display</span>
          </div>

          <div class="text-uppercase fw-bold mb-1" style="color: var(--br-green); font-size: .7rem; letter-spacing: .06em;">
            Cloud display management
          </div>
          <h1 class="fw-bold mb-2" style="font-size: 1.7rem; color: var(--br-dark);">Sign in to your workspace</h1>
          <p class="text-secondary mb-4" style="font-size: 0.95rem;">Manage content, displays and access across every site.</p>

          <!-- alert placeholder -->
          @if ($errors->any())
            <div id="alert" class="alert alert-danger" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @else
            <div id="alert" class="alert alert-danger d-none" role="alert"></div>
        @endif

          <!-- login form -->
          <form method="POST" action="{{ route('post_login') }}">
            @csrf
            <div class="mb-3">
              <label for="email" class="form-label fw-bold small text-dark">Work email</label>
              <input type="email" class="form-control form-control-lg" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="mb-4">
              <label for="password" class="form-label fw-bold small text-dark">Password</label>
              <input type="password" class="form-control form-control-lg" name="password" value="" required>
            </div>
            <button type="submit" class="btn btn-primary btn-lg w-100 mb-3" id="submitBtn">
              <i class="bi bi-shield-lock me-1"></i> Login
            </button>
          </form>

          <!-- SAML & API details -->
          <div class="d-flex align-items-center gap-3 my-3 text-secondary small">
            {{-- <span class="flex-grow-1 border-top"></span> secured by SAML 2.0 <span class="flex-grow-1 border-top"></span> --}}
          </div>

          
        </div>
      </div>

      <!-- RIGHT: Brand panel (hidden on small) -->
      @php
          if (!file_exists(public_path('assets/photos/hero-lab.jpeg')) && file_exists(public_path('images/hero-lab.jpeg'))) {
              @mkdir(public_path('assets/photos'), 0755, true);
              @copy(public_path('images/hero-lab.jpeg'), public_path('assets/photos/hero-lab.jpeg'));
          }
          if (!file_exists(public_path('assets/hero-lab.jpeg')) && file_exists(public_path('images/hero-lab.jpeg'))) {
              @copy(public_path('images/hero-lab.jpeg'), public_path('assets/hero-lab.jpeg'));
          }
          $heroLabUrl = file_exists(public_path('assets/photos/hero-lab.jpeg')) ? asset('assets/photos/hero-lab.jpeg') : (file_exists(public_path('assets/hero-lab.jpeg')) ? asset('assets/hero-lab.jpeg') : asset('images/hero-lab.jpeg'));
      @endphp
      <div class="col-lg-6 d-none d-lg-flex align-items-end text-white brand-panel p-0">
          <img src="{{ $heroLabUrl }}" onerror="this.src='{{ asset('images/hero-lab.jpeg') }}'" alt="Bio-Rad Lab" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;opacity:0.32;">
        <div class="big-number">61</div>
        <div class="position-relative p-5" style="z-index: 2;">
          <div class="fw-bold" style="font-size: 1.6rem; line-height: 1.3; max-width: 440px;">
            Manage content, displays and access — all from one dashboard.
          </div>
          {{-- <div class="d-flex gap-5 mt-4">
            <div><div class="fw-bold fs-2">2,480</div><div class="small opacity-75">Displays</div></div>
            <div><div class="fw-bold fs-2">61</div><div class="small opacity-75">Sites</div></div>
            <div><div class="fw-bold fs-2">26</div><div class="small opacity-75">Countries</div></div>
          </div> --}}
        </div>
      </div>
    </div>
  </div>

  <!-- minimal api stub – just enough to make the login screen work standalone -->
  
</body>
</html>