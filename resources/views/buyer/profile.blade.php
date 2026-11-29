<!DOCTYPE html>
<html lang="id">
  <head>
    <script>document.documentElement.classList.add('js')</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil &amp; Riwayat Appointment &mdash; Amanails Nail Bar</title>
    <meta name="description" content="Kelola profil Anda dan lihat riwayat appointment serta fitur rebooking di Amanails Nail Bar.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400;1,9..144,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <style>
      .lq-history-card {
        background: #fff;
        border: 1px solid var(--lq-line-soft);
        border-radius: var(--lq-radius-lg);
        padding: 1.4rem 1.6rem;
        margin-bottom: 1.15rem;
        transition: box-shadow 0.25s var(--lq-ease), border-color 0.25s var(--lq-ease);
      }
      .lq-history-card:hover {
        border-color: var(--lq-rose);
        box-shadow: var(--lq-shadow-soft);
      }
      .lq-status-pill {
        display: inline-block;
        padding: 0.26rem 0.75rem;
        border-radius: 30px;
        font-size: 0.68rem;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
      }
      .lq-status-pill.is-done { background: #eef6ee; color: #27ae60; border: 1px solid rgba(39,174,96,0.25); }
      .lq-status-pill.is-pending { background: #fdf6e7; color: #b07c10; border: 1px solid rgba(176,124,16,0.25); }
      .lq-status-pill.is-cancel { background: #fdf0f0; color: #c62828; border: 1px solid rgba(198,40,40,0.25); }
      .lq-status-pill.is-active { background: var(--lq-blush); color: var(--lq-rose-deep); border: 1px solid rgba(162,93,107,0.25); }
    </style>
  </head>
  <body style="background: var(--lq-cream); min-height: 100vh;">
    <a class="lq-skip" href="#main">Lewati ke konten utama</a>

    <!-- ===================== NAVBAR ===================== -->
    <header class="lq-nav is-scrolled" data-nav>
      <div class="container">
        <a class="lq-brand" href="{{ url('/') }}" aria-label="Amanails Nail Bar — Beranda">
          Amanails<span class="lq-dot">.</span>
          <small>Nail Bar</small>
        </a>

        <nav class="lq-nav-desktop" aria-label="Navigasi Utama">
          <ul class="lq-nav-links">
            <li><a href="{{ url('/katalog') }}">Katalog</a></li>
            <li><a href="{{ url('/jadwal') }}">Booking</a></li>
            <li><a href="{{ url('/services') }}">Menu Lengkap</a></li>
            <li><a href="{{ url('/bantuan') }}">Bantuan</a></li>
            <li><a href="{{ route('buyer.profile') }}" class="is-active">Profil</a></li>
          </ul>
        </nav>

        <div class="lq-nav-cta d-flex align-items-center gap-2">
          <a href="{{ route('buyer.profile') }}" class="lq-nav-desktop me-2 text-decoration-none" style="font-size: 0.82rem; color: var(--lq-mauve);">Halo, <strong style="color: var(--lq-rose-deep); text-decoration: underline;">{{ $user->name }}</strong></a>
          <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="lq-btn lq-btn-outline lq-btn-sm lq-nav-desktop">Keluar</button>
          </form>
          <a class="lq-btn lq-btn-primary lq-btn-sm lq-nav-desktop" href="{{ url('/jadwal') }}">Booking Baru</a>
          <button class="lq-nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="mobile-nav" aria-label="Buka menu navigasi">
            <span></span><span></span><span></span>
          </button>
        </div>
      </div>
    </header>

    <!-- Drawer Menu Mobile -->
    <div class="lq-nav-mobile" id="mobile-nav" data-nav-mobile>
      <ul>
        <li><a href="{{ url('/katalog') }}">Katalog Layanan</a></li>
        <li><a href="{{ url('/jadwal') }}">Booking &amp; Jadwal</a></li>
        <li><a href="{{ url('/services') }}">Menu Lengkap</a></li>
        <li><a href="{{ url('/bantuan') }}">Bantuan</a></li>
        <li><a href="{{ route('buyer.profile') }}" class="is-active">Profil &amp; Riwayat</a></li>
      </ul>
      <form action="{{ route('logout') }}" method="POST" class="mt-3">
        @csrf
        <button type="submit" class="lq-btn lq-btn-outline lq-btn-block">Keluar</button>
      </form>
    </div>

    <main id="main" style="padding-top: 105px; padding-bottom: 5rem;">
      <div class="container">

        @if(session('success'))
          <div class="alert alert-success mb-4" style="border-radius: var(--lq-radius); border: 1px solid #d4ebd4; background: #eef6ee; color: #2e6930;">
            ✓ {{ session('success') }}
          </div>
        @endif

        <div class="mb-4">
          <span class="lq-eyebrow" style="font-size: 0.72rem; margin-bottom: 0.3rem; display: block;">Akun Pelanggan</span>
          <h1 style="font-family: var(--lq-serif); font-size: 2.2rem; color: var(--lq-ink); margin-bottom: 0.25rem;">Profil &amp; Riwayat Appointment</h1>
          <p style="color: var(--lq-mauve); font-size: 0.92rem; margin: 0;">Data profil Anda akan ditarik otomatis saat melakukan reservasi baru, dan Anda dapat mengulang (rebooking) perawatan favorit kapan saja.</p>
        </div>

        <div class="row g-4">
          <!-- KIRI: DATA PROFIL -->
          <div class="col-lg-4">
            <div style="background: #fff; border: 1px solid var(--lq-line-soft); border-radius: var(--lq-radius-lg); padding: 1.75rem;">
              <div class="d-flex align-items-center gap-3 mb-4 pb-3" style="border-bottom: 1px solid var(--lq-line-soft);">
                <div style="width: 56px; height: 56px; border-radius: 50%; background: var(--lq-blush); color: var(--lq-rose-deep); display: flex; align-items: center; justify-content: center; font-family: var(--lq-serif); font-size: 1.4rem; font-weight: 600;">
                  {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div>
                  <h4 style="font-family: var(--lq-serif); margin: 0; font-size: 1.25rem; color: var(--lq-ink);">{{ $user->name }}</h4>
                  <small style="color: var(--lq-mauve); font-size: 0.82rem;">{{ $user->email }}</small>
                </div>
              </div>

              <form action="{{ route('buyer.profile.update') }}" method="POST">
                @csrf
                @method('PATCH')

                <div class="lq-field mb-3">
                  <label for="prof-name">Nama Lengkap <span class="req">*</span></label>
                  <input type="text" id="prof-name" name="name" class="lq-input" value="{{ old('name', $user->name) }}" required>
                  @error('name')
                    <span class="lq-field-error" style="display:block;">{{ $message }}</span>
                  @enderror
                </div>

                <div class="lq-field mb-3">
                  <label for="prof-phone">Nomor HP / WhatsApp <span class="req">*</span></label>
                  <input type="tel" id="prof-phone" name="phone" class="lq-input" value="{{ old('phone', $user->phone) }}" placeholder="08xxxxxxxxxx" required>
                  @error('phone')
                    <span class="lq-field-error" style="display:block;">{{ $message }}</span>
                  @enderror
                </div>

                <button type="submit" class="lq-btn lq-btn-primary lq-btn-block">Simpan Perubahan Profil</button>
              </form>

              <div class="mt-4 pt-3 d-flex justify-content-between align-items-center" style="border-top: 1px dashed var(--lq-line-soft); font-size: 0.85rem;">
                <span style="color: var(--lq-mauve);">Total Kunjungan Tercatat</span>
                <strong style="color: var(--lq-plum); font-size: 1rem;">{{ $appointments->count() }}x Reservasi</strong>
              </div>
            </div>
          </div>

          <!-- KANAN: RIWAYAT APPOINTMENT & REBOOKING -->
          <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-3">
              <h3 style="font-family: var(--lq-serif); font-size: 1.45rem; color: var(--lq-ink); margin: 0;">Riwayat Appointment Saya</h3>
              <a href="{{ url('/katalog') }}" class="lq-btn lq-btn-outline lq-btn-sm">+ Buat Booking Baru</a>
            </div>

            @forelse($appointments as $appt)
              @php
                $statusLower = strtolower($appt->status);
                $statusClass = 'is-pending';
                if (in_array($statusLower, ['selesai', 'terkonfirmasi', 'disetujui'], true)) {
                    $statusClass = 'is-done';
                } elseif (in_array($statusLower, ['sedang berlangsung'], true)) {
                    $statusClass = 'is-active';
                } elseif (in_array($statusLower, ['dibatalkan', 'ditolak'], true)) {
                    $statusClass = 'is-cancel';
                }
              @endphp

              <div class="lq-history-card">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3 pb-2" style="border-bottom: 1px solid var(--lq-line-soft);">
                  <div>
                    <span style="font-size: 0.72rem; letter-spacing: 0.1em; text-transform: uppercase; color: var(--lq-mauve); font-weight: 600;">
                      Kode Booking: {{ $appt->booking_code }}
                    </span>
                    <div style="font-family: var(--lq-serif); font-size: 1.15rem; color: var(--lq-ink); font-weight: 600;">
                      {{ $appt->appointment_date->translatedFormat('d F Y') }} &bull; {{ $appt->time_slot }}
                    </div>
                  </div>
                  <div class="text-end">
                    <span class="lq-status-pill {{ $statusClass }}">{{ $appt->status }}</span>
                    <div style="font-size: 0.72rem; color: var(--lq-mauve); margin-top: 0.25rem;">
                      DP: {{ $appt->dp_status === 'verified' ? '✓ Terverifikasi' : ($appt->dp_status === 'rejected' ? '✗ Ditolak' : 'Menunggu Cek Admin') }}
                    </div>
                  </div>
                </div>

                <div class="row g-3 align-items-center">
                  <div class="col-md-7">
                    <div style="font-size: 0.82rem; color: var(--lq-mauve); margin-bottom: 0.35rem;">
                      Nail Artist: <strong style="color: var(--lq-plum);">{{ $appt->artist?->name ?? 'Aurel' }}</strong> &bull; {{ $appt->station }}
                    </div>
                    <ul class="list-unstyled mb-0" style="font-size: 0.85rem; color: var(--lq-ink);">
                      @foreach($appt->items as $item)
                        <li class="mb-1">
                          &bull; {{ $item->item_name }}
                          @if($item->is_addon)
                            <span style="font-size: 0.72rem; color: var(--lq-rose-deep);">(Add-on)</span>
                          @endif
                          <span style="color: var(--lq-mauve);">&mdash; Rp {{ number_format($item->price, 0, ',', '.') }}</span>
                        </li>
                      @endforeach
                    </ul>
                  </div>

                  <div class="col-md-5 text-md-end">
                    <div style="font-size: 0.75rem; color: var(--lq-mauve);">Total Estimasi / Akhir</div>
                    <div style="font-family: var(--lq-serif); font-size: 1.35rem; font-weight: 600; color: var(--lq-plum); margin-bottom: 0.6rem;">
                      Rp {{ number_format($appt->final_total, 0, ',', '.') }}
                    </div>
                    <a href="{{ url('/jadwal?rebook=' . $appt->booking_code) }}" class="lq-btn lq-btn-primary lq-btn-sm">
                      Rebooking Layanan Ini &rarr;
                    </a>
                  </div>
                </div>
              </div>
            @empty
              <div class="text-center p-5" style="background: #fff; border: 1px solid var(--lq-line-soft); border-radius: var(--lq-radius-lg);">
                <h4 style="font-family: var(--lq-serif); color: var(--lq-ink);">Belum Ada Riwayat Appointment</h4>
                <p style="font-size: 0.88rem; color: var(--lq-mauve); max-width: 380px; margin: 0 auto 1.25rem;">
                  Anda belum memiliki riwayat reservasi yang tercatat pada akun ini. Yuk pilih desain kuku favorit Anda sekarang!
                </p>
                <a href="{{ url('/katalog') }}" class="lq-btn lq-btn-primary">Pilih Layanan Sekarang &rarr;</a>
              </div>
            @endforelse
          </div>
        </div>

      </div>
    </main>

    <script src="{{ asset('js/vendor/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('js/main.js') }}"></script>
  </body>
</html>
