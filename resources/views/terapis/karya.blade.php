<!DOCTYPE html>
<html lang="id">
  <head>
    <script>document.documentElement.classList.add('js')</script>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Portofolio Terapis &mdash; Amanails Nail Bar</title>
    <meta name="description" content="Koleksi portofolio karya nail art dan perawatan kuku terapis Amanails Nail Bar.">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:ital,opsz,wght@0,9..144,400;0,9..144,500;0,9..144,600;1,9..144,400;1,9..144,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset('css/terapis.css') }}">
  </head>
  <body style="background: var(--lq-cream); min-height: 100vh;">

    <!-- ===================== NAVBAR (Terapis) ===================== -->
    <header class="lq-nav is-scrolled" data-nav>
      <div class="container">
        <a class="lq-brand" href="{{ route('terapis.dashboard') }}" aria-label="Amanails Nail Bar — Portal Terapis">
          Amanails<span class="lq-dot">.</span>
          <small>Nail Bar</small>
        </a>

        <nav class="lq-nav-desktop" aria-label="Navigasi Terapis">
          <ul class="lq-nav-links">
            <li><a href="{{ route('terapis.dashboard') }}">Jadwal Saya</a></li>
            <li><a href="{{ route('terapis.karya') }}" class="is-active">Portofolio Saya</a></li>
            <li><a href="{{ route('terapis.cuti') }}">Pengajuan Cuti</a></li>
          </ul>
        </nav>

        <div class="lq-nav-cta d-flex align-items-center gap-2">
          <button type="button" class="lq-btn lq-btn-primary lq-btn-sm" data-bs-toggle="modal" data-bs-target="#modalTambahKarya">
            + Tambah Karya
          </button>
          <span class="ms-1 me-2" style="font-size: 0.82rem; color: var(--lq-mauve);">Halo, <strong>{{ Auth::user()->name ?? 'Terapis' }}</strong></span>
          <form action="{{ route('logout') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="lq-btn lq-btn-outline lq-btn-sm">Keluar</button>
          </form>
        </div>
      </div>
    </header>

    <!-- ===================== MAIN CONTENT ===================== -->
    <main style="padding-top: 105px; padding-bottom: 4rem;">
      <div class="container">

        <!-- Header Section (Judul: Portofolio Terapis) -->
        <div class="mb-4">
          <span class="lq-eyebrow" style="font-size: 0.72rem; margin-bottom: 0.35rem; display: block;">Galeri Terapis</span>
          <h1 style="font-family: var(--lq-serif); font-size: 2.2rem; color: var(--lq-ink); margin-bottom: 0.35rem;">
            Portofolio Terapis
          </h1>
          <p style="color: var(--lq-mauve); margin-bottom: 0; font-size: 0.95rem;">
            Dokumentasi karya dari <strong>{{ $terapis['nama'] }}</strong> &middot; {{ $terapis['role'] }} ({{ $terapis['meja_kerja'] }}).
          </p>
        </div>

        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="background: #eef6ee; color: #1e7e34; border: 1px solid #c9ebd0; border-radius: var(--lq-radius); font-size: 0.9rem;">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        @endif

        @if($errors->any())
          <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert" style="border-radius: var(--lq-radius); font-size: 0.88rem;">
            <ul class="mb-0 ps-3">
              @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
              @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
          </div>
        @endif

        <!-- Filter Tab Kategori Bentuk Kuku -->
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 pb-2" style="border-bottom: 1px solid var(--lq-line-soft);">
          <div class="d-flex align-items-center gap-1 flex-wrap">
            <span style="font-size: 0.8rem; color: var(--lq-mauve); margin-right: 0.5rem; font-weight: 500;">Filter Bentuk:</span>
            <button type="button" class="lq-filter-btn is-active" style="padding: 0.35rem 0.8rem; font-size: 0.75rem;" onclick="filterKarya('semua', this)">Semua</button>
            @foreach($nailShapes as $shape)
              <button type="button" class="lq-filter-btn" style="padding: 0.35rem 0.8rem; font-size: 0.75rem;" onclick="filterKarya('{{ strtolower($shape) }}', this)">{{ $shape }}</button>
            @endforeach
          </div>
          <span style="font-size: 0.82rem; color: var(--lq-mauve);" id="karyaCountLabel">
            Menampilkan {{ count($karyaTerapis) }} karya
          </span>
        </div>

        <!-- Grid Galeri Karya Terapis -->
        <div class="row g-4" id="karyaGrid">
          @foreach($karyaTerapis as $karya)
            <div class="col-sm-6 col-lg-3 karya-item" data-shape="{{ strtolower($karya['nail_shape']) }}">
              <div class="lq-karya-card">
                <!-- Foto Karya -->
                <div class="lq-karya-media">
                  <img src="{{ $karya['img'] }}" alt="{{ $karya['judul'] }}">
                  <div style="position: absolute; top: 0.85rem; right: 0.85rem;">
                    <span class="lq-shape-pill" style="background: rgba(250,245,242,0.92); backdrop-filter: blur(4px);">
                      {{ $karya['nail_shape'] }}
                    </span>
                  </div>
                </div>

                <!-- Konten Kartu -->
                <div class="p-3 d-flex flex-column justify-content-between flex-grow-1">
                  <div>
                    <div class="d-flex justify-content-between align-items-center mb-1">
                      <span style="font-size: 0.72rem; letter-spacing: 0.12em; text-transform: uppercase; color: var(--lq-rose-deep); font-weight: 500;">
                        {{ $karya['gaya'] }}
                      </span>
                      <small style="font-size: 0.75rem; color: var(--lq-mauve-soft);">{{ $karya['tanggal'] }}</small>
                    </div>
                    <h4 style="font-family: var(--lq-serif); font-size: 1.18rem; color: var(--lq-ink); margin-bottom: 0.35rem;">
                      {{ $karya['judul'] }}
                    </h4>
                    <p style="font-size: 0.82rem; color: var(--lq-mauve); line-height: 1.45; margin-bottom: 0.75rem;">
                      {{ $karya['deskripsi'] }}
                    </p>
                  </div>

                  <div class="d-flex justify-content-between align-items-center pt-2" style="border-top: 1px solid var(--lq-line-soft);">
                    <div class="d-flex align-items-center gap-2">
                      <span style="font-size: 0.78rem; color: var(--lq-rose-deep); font-weight: 500;">
                        &hearts; {{ $karya['suka'] }} suka
                      </span>
                      <span style="font-size: 0.75rem; color: var(--lq-mauve);">·</span>
                      <span style="font-size: 0.75rem; color: var(--lq-mauve); font-weight: 500;">{{ $karya['durasi'] ?? '60 Menit' }}</span>
                    </div>
                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none"
                            style="font-size: 0.78rem; color: var(--lq-plum); font-weight: 500;"
                            data-id="{{ $karya['id'] }}"
                            data-judul="{{ $karya['judul'] }}"
                            data-gaya="{{ $karya['gaya'] }}"
                            data-category="{{ $karya['category'] ?? 'nail-art-custom' }}"
                            data-shape="{{ $karya['nail_shape'] }}"
                            data-durasi="{{ $karya['durasi'] ?? '60 Menit' }}"
                            data-durasi-num="{{ (int) filter_var($karya['durasi'] ?? '60', FILTER_SANITIZE_NUMBER_INT) }}"
                            data-harga="Rp {{ number_format((int) ($karya['price'] ?? 150000), 0, ',', '.') }}"
                            data-price-num="{{ (int) ($karya['price'] ?? 150000) }}"
                            data-img="{{ $karya['img'] }}"
                            data-tanggal="{{ $karya['tanggal'] }}"
                            data-suka="{{ $karya['suka'] }}"
                            data-deskripsi="{{ $karya['deskripsi'] }}"
                            onclick="bukaDetailKarya(this)">
                      Lihat Detail &rarr;
                    </button>
                  </div>
                </div>
              </div>
            </div>
          @endforeach
        </div>

      </div>
    </main>

    <!-- ===================== MODAL TAMBAH FOTO KARYA ===================== -->
    <div class="modal fade" id="modalTambahKarya" tabindex="-1" aria-labelledby="modalTambahKaryaLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--lq-radius-lg); border: 1px solid var(--lq-line-soft); box-shadow: var(--lq-shadow); background: var(--lq-white);">
          <div class="modal-header" style="background: var(--lq-cream); border-bottom: 1px solid var(--lq-line-soft); padding: 1.5rem 1.8rem;">
            <div>
              <span class="lq-eyebrow" style="font-size: 0.68rem; margin-bottom: 2px;">Lookbook Terapis</span>
              <h4 class="modal-title" id="modalTambahKaryaLabel" style="font-family: var(--lq-serif); font-size: 1.45rem; color: var(--lq-ink); margin: 0;">Tambah Foto Karya Baru</h4>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body" style="padding: 1.8rem;">
            <form id="formKarya" action="{{ route('terapis.karya.store') }}" method="POST" enctype="multipart/form-data">
              @csrf
              <div class="lq-field mb-3">
                <label for="judulKarya">Nama / Model Karya <span class="req">*</span></label>
                <input type="text" class="lq-input" id="judulKarya" name="name" placeholder="Contoh: Glazed Nude Shimmer, Aurora Cat Eye..." required>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <div class="lq-field mb-0">
                    <label for="kategoriKarya">Kategori Katalog <span class="req">*</span></label>
                    <select class="lq-select" id="kategoriKarya" name="category" required>
                      <option value="">Pilih kategori...</option>
                      <option value="nail-art-custom" selected>Nail art custom</option>
                      <option value="gel-polish">Gel Polish</option>
                      <option value="nail-extension">Nail Extension</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="lq-field mb-0">
                    <label for="hargaKarya">Harga Layanan (Rp) <span class="req">*</span></label>
                    <input type="number" class="lq-input" id="hargaKarya" name="price" value="150000" min="0" step="5000" required>
                  </div>
                </div>
              </div>

              <div class="lq-field mb-3">
                <label for="durasiKarya">Estimasi Pengerjaan <span class="req">*</span></label>
                <select class="lq-select" id="durasiKarya" name="duration" required>
                  <option value="45">45 Menit</option>
                  <option value="60" selected>60 Menit</option>
                  <option value="75">75 Menit</option>
                  <option value="90">90 Menit</option>
                  <option value="105">105 Menit</option>
                  <option value="120">120 Menit (2 Jam)</option>
                </select>
              </div>

              <!-- NAIL SHAPE SELECTOR (7 BENTUK KUKU) -->
              <div class="lq-field mb-3">
                <label style="margin-bottom: 0.4rem;">Pilih Bentuk Kuku (Nail Shape) <span class="req">*</span></label>
                <div class="d-flex flex-wrap gap-2">
                  @foreach($nailShapes as $index => $shape)
                    <div>
                      <input type="radio" class="lq-shape-radio" name="nail_shape" id="shape_{{ strtolower($shape) }}" value="{{ $shape }}" {{ $index === 0 ? 'checked' : '' }} required>
                      <label class="lq-shape-label" for="shape_{{ strtolower($shape) }}">
                        {{ $shape }}
                      </label>
                    </div>
                  @endforeach
                </div>
              </div>

              <div class="lq-field mb-3">
                <label for="inputFotoKarya">Unggah File Foto Karya <span class="req">*</span></label>
                <input type="file" class="lq-input" id="inputFotoKarya" name="image" accept="image/*" onchange="previewKarya(event)" required>
              </div>

              <!-- Preview Foto Unggahan -->
              <div id="boxPreviewKarya" class="mb-3 text-center" style="display: none;">
                <div style="position: relative; width: 100%; height: 180px; border-radius: var(--lq-radius); overflow: hidden; border: 1px solid var(--lq-line-soft);">
                  <img id="imgPreviewKarya" src="" alt="Preview Foto" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <small style="font-size: 0.75rem; color: var(--lq-mauve); display: block; margin-top: 4px;">Foto karya yang akan diunggah</small>
              </div>

              <div class="lq-field mb-0">
                <label for="deskripsiKarya">Catatan Bahan / Shade Warna (Opsional)</label>
                <textarea class="lq-textarea" id="deskripsiKarya" name="description" placeholder="Nomor shade kutek, merek base/top coat, teknik kuas..." style="min-height: 70px;"></textarea>
              </div>

              <div class="d-flex justify-content-end gap-2 pt-3 mt-3" style="border-top: 1px solid var(--lq-line-soft);">
                <button type="button" class="lq-btn lq-btn-outline lq-btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="lq-btn lq-btn-primary lq-btn-sm">Simpan ke Portofolio &amp; Katalog</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================== MODAL DETAIL KARYA PORTOFOLIO ===================== -->
    <div class="modal fade" id="modalDetailKarya" tabindex="-1" aria-labelledby="modalDetailKaryaLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius: var(--lq-radius-lg); border: 1px solid var(--lq-line-soft); box-shadow: var(--lq-shadow); background: var(--lq-white); overflow: hidden;">
          <div class="modal-header" style="background: var(--lq-cream); border-bottom: 1px solid var(--lq-line-soft); padding: 1.25rem 1.6rem;">
            <div>
              <span class="lq-eyebrow" style="font-size: 0.68rem; margin-bottom: 2px;" id="detailKaryaGaya">Kategori Karya</span>
              <h4 class="modal-title" id="modalDetailKaryaLabel" style="font-family: var(--lq-serif); font-size: 1.4rem; color: var(--lq-ink); margin: 0;">Detail Portofolio</h4>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body p-4">
            <div class="row g-4 align-items-center">
              <div class="col-md-5">
                <div style="border-radius: var(--lq-radius); overflow: hidden; border: 1px solid var(--lq-line-soft); aspect-ratio: 4/5; background: var(--lq-cream-2);">
                  <img id="detailKaryaImg" src="" alt="Detail Karya" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
              </div>
              <div class="col-md-7">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <span class="badge" style="background: #eef6ee; color: #1e7e34; font-size: 0.72rem; font-weight: 600;">Tampil di Katalog Buyer</span>
                  <small id="detailKaryaTanggal" style="font-size: 0.78rem; color: var(--lq-mauve);">-</small>
                </div>

                <h3 id="detailKaryaJudul" style="font-family: var(--lq-serif); font-size: 1.65rem; color: var(--lq-ink); margin-bottom: 0.5rem;">Nama Karya</h3>
                <div id="detailKaryaHarga" style="font-family: var(--lq-serif); font-size: 1.35rem; color: var(--lq-rose-deep); font-weight: 600; margin-bottom: 1rem;">Rp 0</div>

                <div class="row g-2 mb-3">
                  <div class="col-6">
                    <div class="p-2 px-3 rounded" style="background: var(--lq-cream); border: 1px solid var(--lq-line-soft);">
                      <small style="font-size: 0.68rem; text-transform: uppercase; color: var(--lq-mauve); display: block;">Bentuk Kuku</small>
                      <strong id="detailKaryaShape" style="font-size: 0.9rem; color: var(--lq-plum);">Almond</strong>
                    </div>
                  </div>
                  <div class="col-6">
                    <div class="p-2 px-3 rounded" style="background: var(--lq-cream); border: 1px solid var(--lq-line-soft);">
                      <small style="font-size: 0.68rem; text-transform: uppercase; color: var(--lq-mauve); display: block;">Estimasi Waktu</small>
                      <strong id="detailKaryaDurasi" style="font-size: 0.9rem; color: var(--lq-plum);">60 Menit</strong>
                    </div>
                  </div>
                </div>

                <div class="p-3 rounded mb-3" style="background: var(--lq-cream-2); border: 1px dashed var(--lq-line-soft);">
                  <small style="font-size: 0.72rem; text-transform: uppercase; color: var(--lq-mauve); font-weight: 600; display: block; margin-bottom: 4px;">Catatan Bahan &amp; Teknik</small>
                  <p id="detailKaryaDeskripsi" style="font-size: 0.86rem; color: var(--lq-ink); line-height: 1.55; margin: 0;">-</p>
                </div>

                <div style="font-size: 0.82rem; color: var(--lq-rose-deep); font-weight: 500;" id="detailKaryaSuka">
                  &hearts; 0 suka
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer d-flex justify-content-between align-items-center" style="background: var(--lq-cream-2); border-top: 1px solid var(--lq-line-soft); padding: 0.85rem 1.5rem;">
            <div class="d-flex gap-2">
              <button type="button" class="lq-btn lq-btn-outline lq-btn-sm" onclick="editDariDetailKarya()">Edit</button>
              <button type="button" class="lq-btn lq-btn-sm" style="background: #fdf2f2; color: #a82323; border: 1px solid #f5c6cb;" onclick="hapusDariDetailKarya()">Hapus</button>
            </div>
            <button type="button" class="lq-btn lq-btn-primary lq-btn-sm" data-bs-dismiss="modal">Tutup</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================== MODAL EDIT KARYA PORTOFOLIO ===================== -->
    <div class="modal fade" id="modalEditKarya" tabindex="-1" aria-labelledby="modalEditKaryaLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: var(--lq-radius-lg); border: 1px solid var(--lq-line-soft); box-shadow: var(--lq-shadow); background: var(--lq-white);">
          <div class="modal-header" style="background: var(--lq-cream); border-bottom: 1px solid var(--lq-line-soft); padding: 1.5rem 1.8rem;">
            <div>
              <span class="lq-eyebrow" style="font-size: 0.68rem; margin-bottom: 2px;">Edit Portofolio &amp; Katalog</span>
              <h4 class="modal-title" id="modalEditKaryaLabel" style="font-family: var(--lq-serif); font-size: 1.45rem; color: var(--lq-ink); margin: 0;">Perbarui Karya</h4>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body" style="padding: 1.8rem;">
            <form id="formEditKarya" action="" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')
              <div class="lq-field mb-3">
                <label for="editJudulKarya">Nama / Model Karya <span class="req">*</span></label>
                <input type="text" class="lq-input" id="editJudulKarya" name="name" required>
              </div>

              <div class="row g-3 mb-3">
                <div class="col-md-6">
                  <div class="lq-field mb-0">
                    <label for="editKategoriKarya">Kategori Katalog <span class="req">*</span></label>
                    <select class="lq-select" id="editKategoriKarya" name="category" required>
                      <option value="nail-art-custom">Nail art custom</option>
                      <option value="gel-polish">Gel Polish</option>
                      <option value="nail-extension">Nail Extension</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="lq-field mb-0">
                    <label for="editHargaKarya">Harga Layanan (Rp) <span class="req">*</span></label>
                    <input type="number" class="lq-input" id="editHargaKarya" name="price" min="0" step="5000" required>
                  </div>
                </div>
              </div>

              <div class="lq-field mb-3">
                <label for="editDurasiKarya">Estimasi Pengerjaan <span class="req">*</span></label>
                <select class="lq-select" id="editDurasiKarya" name="duration" required>
                  <option value="45">45 Menit</option>
                  <option value="60">60 Menit</option>
                  <option value="75">75 Menit</option>
                  <option value="90">90 Menit</option>
                  <option value="105">105 Menit</option>
                  <option value="120">120 Menit (2 Jam)</option>
                </select>
              </div>

              <div class="lq-field mb-3">
                <label style="margin-bottom: 0.4rem;">Pilih Bentuk Kuku (Nail Shape) <span class="req">*</span></label>
                <div class="d-flex flex-wrap gap-2">
                  @foreach($nailShapes as $shape)
                    <div>
                      <input type="radio" class="lq-shape-radio" name="nail_shape" id="edit_shape_{{ strtolower($shape) }}" value="{{ $shape }}" required>
                      <label class="lq-shape-label" for="edit_shape_{{ strtolower($shape) }}">
                        {{ $shape }}
                      </label>
                    </div>
                  @endforeach
                </div>
              </div>

              <div class="lq-field mb-3">
                <label for="editInputFotoKarya">Ganti Foto Karya (Opsional)</label>
                <input type="file" class="lq-input" id="editInputFotoKarya" name="image" accept="image/*" onchange="previewEditKarya(event)">
              </div>

              <div id="editBoxPreviewKarya" class="mb-3 text-center">
                <div style="position: relative; width: 100%; height: 160px; border-radius: var(--lq-radius); overflow: hidden; border: 1px solid var(--lq-line-soft);">
                  <img id="editImgPreviewKarya" src="" alt="Preview Foto" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <small style="font-size: 0.75rem; color: var(--lq-mauve); display: block; margin-top: 4px;">Foto saat ini / foto pengganti</small>
              </div>

              <div class="lq-field mb-0">
                <label for="editDeskripsiKarya">Catatan Bahan / Shade Warna (Opsional)</label>
                <textarea class="lq-textarea" id="editDeskripsiKarya" name="description" style="min-height: 70px;"></textarea>
              </div>

              <div class="d-flex justify-content-end gap-2 pt-3 mt-3" style="border-top: 1px solid var(--lq-line-soft);">
                <button type="button" class="lq-btn lq-btn-outline lq-btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="lq-btn lq-btn-primary lq-btn-sm">Simpan Perubahan</button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================== MODAL KONFIRMASI HAPUS KARYA ===================== -->
    <div class="modal fade" id="modalHapusKarya" tabindex="-1" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" style="max-width: 440px;">
        <div class="modal-content" style="border-radius: var(--lq-radius); border: 1px solid var(--lq-line-soft); box-shadow: var(--lq-shadow); background: #fff;">
          <div class="modal-body text-center p-4">
            <h5 style="font-family: var(--lq-serif); font-size: 1.3rem; color: var(--lq-plum); margin-bottom: 0.75rem;">Hapus Karya Portofolio</h5>
            <p style="font-size: 0.88rem; color: var(--lq-ink); line-height: 1.5; margin-bottom: 1.25rem;">
              Apakah Anda yakin ingin menghapus karya <strong id="hapusKaryaNama">-</strong>? Karya ini juga akan dihapus dari Katalog Buyer.
            </p>
            <form id="formHapusKarya" action="" method="POST" class="d-flex justify-content-center gap-2">
              @csrf
              @method('DELETE')
              <button type="button" class="lq-btn lq-btn-outline lq-btn-sm" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="lq-btn lq-btn-sm" style="background: #a82323; color: #fff; border: 1px solid #a82323;">Ya, Hapus Karya</button>
            </form>
          </div>
        </div>
      </div>
    </div>

    <!-- Footer -->
    <footer style="padding: 1.8rem 0; border-top: 1px solid var(--lq-line-soft); text-align: center; font-size: 0.82rem; color: var(--lq-mauve); background: var(--lq-cream);">
      &copy; {{ date('Y') }} Amanails Nail Bar &middot; Khusus Akses Internal Terapis
    </footer>

    <script src="{{ asset('js/vendor/bootstrap.bundle.min.js') }}"></script>
    <script>
      var uploadedKaryaImgUrl = '';

      function previewKarya(event) {
        var file = event.target.files[0];
        if (file) {
          var reader = new FileReader();
          reader.onload = function(e) {
            uploadedKaryaImgUrl = e.target.result;
            document.getElementById('imgPreviewKarya').src = uploadedKaryaImgUrl;
            document.getElementById('boxPreviewKarya').style.display = 'block';
          };
          reader.readAsDataURL(file);
        }
      }

      function previewEditKarya(event) {
        var file = event.target.files[0];
        if (file) {
          var reader = new FileReader();
          reader.onload = function(e) {
            document.getElementById('editImgPreviewKarya').src = e.target.result;
          };
          reader.readAsDataURL(file);
        }
      }

      var activeDetailKaryaBtn = null;

      function bukaDetailKarya(btn) {
        activeDetailKaryaBtn = btn;
        document.getElementById('detailKaryaGaya').textContent = btn.getAttribute('data-gaya') || 'Portofolio Terapis';
        document.getElementById('detailKaryaJudul').textContent = btn.getAttribute('data-judul') || '';
        document.getElementById('detailKaryaShape').textContent = btn.getAttribute('data-shape') || 'Almond';
        document.getElementById('detailKaryaDurasi').textContent = btn.getAttribute('data-durasi') || '60 Menit';
        document.getElementById('detailKaryaHarga').textContent = btn.getAttribute('data-harga') || 'Rp 150.000';
        document.getElementById('detailKaryaImg').src = btn.getAttribute('data-img') || '';
        document.getElementById('detailKaryaTanggal').textContent = btn.getAttribute('data-tanggal') || '';
        document.getElementById('detailKaryaSuka').innerHTML = '&hearts; ' + (btn.getAttribute('data-suka') || '0') + ' suka';
        document.getElementById('detailKaryaDeskripsi').textContent = btn.getAttribute('data-deskripsi') || '-';

        var modalEl = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalDetailKarya'));
        modalEl.show();
      }

      function editDariDetailKarya() {
        if (!activeDetailKaryaBtn) return;
        var detailModal = bootstrap.Modal.getInstance(document.getElementById('modalDetailKarya'));
        if (detailModal) detailModal.hide();
        bukaEditKarya(activeDetailKaryaBtn);
      }

      function hapusDariDetailKarya() {
        if (!activeDetailKaryaBtn) return;
        var detailModal = bootstrap.Modal.getInstance(document.getElementById('modalDetailKarya'));
        if (detailModal) detailModal.hide();
        bukaHapusKarya(activeDetailKaryaBtn);
      }

      function bukaEditKarya(btn) {
        var id = btn.getAttribute('data-id');
        var form = document.getElementById('formEditKarya');
        form.action = '/terapis/karya/' + id;

        document.getElementById('editJudulKarya').value = btn.getAttribute('data-judul') || '';
        document.getElementById('editKategoriKarya').value = btn.getAttribute('data-category') || 'nail-art-custom';
        document.getElementById('editHargaKarya').value = btn.getAttribute('data-price-num') || '150000';
        document.getElementById('editDurasiKarya').value = btn.getAttribute('data-durasi-num') || '60';
        document.getElementById('editDeskripsiKarya').value = btn.getAttribute('data-deskripsi') || '';
        document.getElementById('editImgPreviewKarya').src = btn.getAttribute('data-img') || '';
        document.getElementById('editInputFotoKarya').value = '';

        var shape = (btn.getAttribute('data-shape') || 'Almond').toLowerCase();
        var radio = document.getElementById('edit_shape_' + shape);
        if (radio) radio.checked = true;

        var modalEl = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalEditKarya'));
        modalEl.show();
      }

      function bukaHapusKarya(btn) {
        var id = btn.getAttribute('data-id');
        var judul = btn.getAttribute('data-judul') || 'karya ini';
        document.getElementById('formHapusKarya').action = '/terapis/karya/' + id;
        document.getElementById('hapusKaryaNama').textContent = '"' + judul + '"';

        var modalEl = bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHapusKarya'));
        modalEl.show();
      }

      function filterKarya(shape, btn) {
        var items = document.querySelectorAll('.karya-item');
        var buttons = document.querySelectorAll('.lq-filter-btn');
        buttons.forEach(function(b) { b.classList.remove('is-active'); });
        if (btn) btn.classList.add('is-active');

        var visibleCount = 0;
        items.forEach(function(item) {
          var itemShape = item.getAttribute('data-shape');
          if (shape === 'semua' || itemShape === shape) {
            item.style.display = 'block';
            visibleCount++;
          } else {
            item.style.display = 'none';
          }
        });

        document.getElementById('karyaCountLabel').innerText = 'Menampilkan ' + visibleCount + ' karya';
      }
    </script>
  </body>
</html>
