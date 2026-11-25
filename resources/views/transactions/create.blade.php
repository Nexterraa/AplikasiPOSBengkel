@extends('layouts.app')

@section('title', 'Transaksi Baru')

@section('content')
<style>
    .trx-table th {
        font-size: 0.75rem;
        letter-spacing: 0.5px;
        font-weight: 700;
        background-color: #f8f9fa;
        white-space: nowrap;
    }
    .trx-table td {
        vertical-align: middle;
        padding-top: 0.65rem;
        padding-bottom: 0.65rem;
    }
    .input-qty-box {
        max-width: 65px;
        margin: 0 auto;
        font-weight: 600;
    }
    .price-display {
        font-variant-numeric: tabular-nums;
        line-height: 1.2;
    }
</style>

<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h4 class="fw-bold mb-1"><i class="bi bi-cart-plus me-2 text-primary"></i> Transaksi Baru</h4>
        <p class="text-muted mb-0 small">Catat servis kendaraan dan penjualan sparepart.</p>
    </div>
    <a href="{{ route('transactions.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Riwayat
    </a>
</div>

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
        <h6 class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Terjadi Kesalahan Validasi:</h6>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<form action="{{ route('transactions.store') }}" method="POST" id="trxForm">
    @csrf

    <div class="row g-4">
        <!-- Kolom Kiri: Informasi Kendaraan, Pemilik, dan Mekanik -->
        <div class="col-lg-5">
            <!-- Card Data Kendaraan & Pemilik -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white fw-bold py-3 border-bottom d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-bicycle me-2 text-primary"></i> Kendaraan & Pelanggan</span>
                    <div class="form-check form-switch mb-0 small">
                        <input class="form-check-input" type="checkbox" id="toggleNewVehicle" name="is_new_vehicle" value="1" {{ (old('is_new_vehicle') || old('plate_number')) ? 'checked' : '' }}>
                        <label class="form-check-label text-muted fw-normal" for="toggleNewVehicle" id="labelToggleVehicle">
                            {{ (old('is_new_vehicle') || old('plate_number')) ? 'Kendaraan Baru' : 'Cari Terdaftar' }}
                        </label>
                    </div>
                </div>
                <div class="card-body">
                    <!-- MODE 1: PENCARIAN KENDARAAN TERDAFTAR (Switch OFF) -->
                    <div id="sectionCariKendaraan">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">
                                <i class="bi bi-search me-1 text-primary"></i>
                                Cari Kendaraan Berdasarkan Plat Nomor
                            </label>
                            <div class="input-group">
                                <input
                                    type="text"
                                    id="inputCariPlat"
                                    class="form-control text-uppercase font-monospace"
                                    placeholder="Ketik plat nomor, contoh: B 1234 ABC"
                                    autocomplete="off"
                                >
                                <button type="button" class="btn btn-outline-secondary" id="btnResetCari" title="Reset Pencarian" style="display:none">
                                    <i class="bi bi-x-circle"></i> Reset
                                </button>
                            </div>
                            <div class="form-text small" id="infoSearchStatus">
                                Ketik plat nomor untuk mencari kendaraan yang sudah terdaftar di sistem.
                            </div>
                        </div>

                        <!-- HASIL PENCARIAN: Muncul saat kendaraan ditemukan (auto-fill) -->
                        <div id="sectionKendaraanDitemukan" style="display:none">
                            <div class="alert alert-success py-2 px-3 mb-3 small d-flex align-items-center">
                                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                                <div>
                                    <strong>Kendaraan Terdaftar Ditemukan!</strong><br>
                                    Data kendaraan dan pemilik berhasil terisi otomatis.
                                </div>
                            </div>
                            <!-- Input tersembunyi untuk data yang ditemukan -->
                            <input type="hidden" name="vehicle_id" id="hiddenVehicleId" value="{{ old('vehicle_id', $selectedVehicleId) }}">
                            <input type="hidden" name="customer_id" id="hiddenCustomerId" value="{{ old('customer_id', $selectedCustomerId) }}">
                            <!-- Info ringkas kendaraan dan pelanggan yang ditemukan -->
                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <div class="small text-muted">Nomor Polisi:</div>
                                        <div class="fw-bold font-monospace text-primary fs-5" id="infoPlat">-</div>
                                    </div>
                                    <span class="badge bg-success">Terdaftar</span>
                                </div>
                                <div class="small text-secondary mb-2" id="infoKendaraan">-</div>
                                <hr class="my-2">
                                <div class="small text-muted mb-1"><i class="bi bi-person-circle me-1"></i> Data Pemilik:</div>
                                <div class="fw-bold" id="infoNamaPemilik">-</div>
                                <div class="small text-muted" id="infoTeleponPemilik">-</div>
                            </div>
                        </div>
                    </div>

                    <!-- MODE 2: FORM TAMBAH DATA KENDARAAN & PELANGGAN BARU (Switch ON) -->
                    <div id="sectionKendaraanBaru" style="display:none">
                        <div class="alert alert-warning py-2 px-3 mb-3 small d-flex align-items-center">
                            <i class="bi bi-plus-circle-fill me-2 fs-5"></i>
                            <div>
                                <strong>Form Kendaraan & Pelanggan Baru</strong><br>
                                Masukkan rincian motor dan data pemilik yang belum terdaftar.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nomor Polisi (Plat Nomor) <span class="text-danger">*</span></label>
                            <input type="text" name="plate_number" id="inputNewPlateNumber" class="form-control text-uppercase font-monospace @error('plate_number') is-invalid @enderror" placeholder="Contoh: B 1234 ABC" value="{{ old('plate_number') }}">
                            @error('plate_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Merek <span class="text-danger">*</span></label>
                                <input type="text" name="brand" id="inputBrand" class="form-control @error('brand') is-invalid @enderror" placeholder="Honda, Yamaha..." value="{{ old('brand') }}">
                                @error('brand')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-semibold small">Model/Tipe <span class="text-danger">*</span></label>
                                <input type="text" name="model" id="inputModel" class="form-control @error('model') is-invalid @enderror" placeholder="Vario 150, NMAX..." value="{{ old('model') }}">
                                @error('model')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Tahun Pembuatan</label>
                            <input type="number" name="year" id="inputYear" class="form-control @error('year') is-invalid @enderror" placeholder="{{ date('Y') }}" value="{{ old('year') }}">
                            @error('year')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <hr class="my-3">
                        <h6 class="fw-bold small text-muted text-uppercase mb-2"><i class="bi bi-person-fill me-1"></i> Data Pemilik Kendaraan</h6>

                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nama Pelanggan / Pemilik <span class="text-danger">*</span></label>
                            <input type="text" name="customer_name" id="inputCustomerName" class="form-control @error('customer_name') is-invalid @enderror" placeholder="Nama lengkap pelanggan" value="{{ old('customer_name') }}">
                            @error('customer_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Nomor Telepon / WhatsApp</label>
                            <input type="text" name="customer_phone" id="inputCustomerPhone" class="form-control @error('customer_phone') is-invalid @enderror" placeholder="08xxxxxxxxxx" value="{{ old('customer_phone') }}">
                            @error('customer_phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <!-- Error dari validasi server untuk kendaraan/pelanggan -->
                    @error('vehicle_id')
                        <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <!-- Card Mekanik & Keluhan -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-header bg-white fw-bold py-3 border-bottom">
                    <i class="bi bi-person-workspace me-2 text-primary"></i> Mekanik & Keluhan Servis
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">
                            Pilih Mekanik <span id="mekanikRequiredAsterisk" class="text-danger" style="display: none;">*</span>
                        </label>
                        <select name="mekanik_id" id="mekanikSelect" class="form-select @error('mekanik_id') is-invalid @enderror">
                            <option value="">-- Pilih Mekanik (Wajib bila ada jasa servis) --</option>
                            @foreach ($mechanics as $m)
                                <option value="{{ $m->id }}" {{ old('mekanik_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->nama_mekanik }} ({{ $m->telepon ?? 'Mekanik' }})
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text small text-muted">
                            Mekanik wajib diisi jika ada jasa servis. Boleh kosong jika hanya pembelian sparepart.
                        </div>
                        @error('mekanik_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Keluhan / Catatan Kendaraan</label>
                        <textarea name="keluhan" rows="3" class="form-control @error('keluhan') is-invalid @enderror" placeholder="Misal: Rem belakang bunyi, oli minta ganti, tarikan berat...">{{ old('keluhan') }}</textarea>
                        @error('keluhan')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Jasa Servis, Sparepart, dan Ringkasan Total -->
        <div class="col-lg-7">
            <!-- Card 1: Jasa Servis -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white fw-bold py-3 border-bottom d-flex justify-content-between align-items-center">
                    <span><i class="bi bi-tools me-2 text-primary"></i> Jasa Servis</span>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddJasa">
                        <i class="bi bi-plus-circle me-1"></i> Tambah Jasa
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 trx-table" id="tableJasa">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-3" style="width: 44%;">Nama Jasa Servis</th>
                                    <th class="text-end" style="width: 20%;">Tarif Satuan</th>
                                    <th class="text-center" style="width: 12%;">Qty</th>
                                    <th class="text-end" style="width: 19%;">Subtotal</th>
                                    <th class="text-center" style="width: 5%;"></th>
                                </tr>
                            </thead>
                            <tbody id="jasaRowsContainer">
                                <!-- Baris Jasa Dinamis -->
                            </tbody>
                        </table>
                    </div>
                    <div id="emptyJasaMessage" class="p-4 text-center text-muted small">
                        Belum ada jasa servis yang ditambahkan. Klik <strong>+ Tambah Jasa</strong> di atas jika kendaraan diservis.
                    </div>
                </div>
            </div>

            <!-- Card 2: Sparepart & Produk -->
            <div class="card border-0 shadow-sm rounded-3 mb-4">
                <div class="card-header bg-white fw-bold py-3 border-bottom d-flex justify-content-between align-items-center">
                    <span class="d-flex align-items-center gap-2">
                        <i class="bi bi-box-seam text-primary fs-5"></i> 
                        <span>Sparepart & Produk</span>
                    </span>
                    <button type="button" class="btn btn-sm btn-primary px-3 fw-semibold shadow-xs" id="btnAddSparepart">
                        <i class="bi bi-plus-lg me-1"></i> Tambah Sparepart
                    </button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 trx-table" id="tableSparepart">
                            <thead class="table-light text-secondary small text-uppercase">
                                <tr>
                                    <th class="ps-3" style="width: 38%;">Sparepart</th>
                                    <th style="width: 18%;">Tipe Harga</th>
                                    <th class="text-end" style="width: 17%;">Harga Satuan</th>
                                    <th class="text-center" style="width: 10%;">Qty</th>
                                    <th class="text-end" style="width: 13%;">Subtotal</th>
                                    <th class="text-center" style="width: 4%;"></th>
                                </tr>
                            </thead>
                            <tbody id="sparepartRowsContainer">
                                <!-- Baris Sparepart Dinamis -->
                            </tbody>
                        </table>
                    </div>
                    <div id="emptySparepartMessage" class="p-4 text-center text-muted small">
                        <div class="mb-2"><i class="bi bi-box-seam text-secondary fs-3"></i></div>
                        Belum ada sparepart yang ditambahkan. Klik <strong class="text-primary">+ Tambah Sparepart</strong> di atas jika ada penggantian suku cadang.
                    </div>
                </div>
            </div>

            <!-- Card 3: Total & Konfirmasi -->
            <div class="card border-0 shadow-sm rounded-3 bg-light">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="text-muted">Subtotal Jasa Servis:</span>
                        <span class="fw-semibold" id="labelTotalJasa">Rp 0</span>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted">Subtotal Sparepart:</span>
                        <span class="fw-semibold" id="labelTotalSparepart">Rp 0</span>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="fs-5 fw-bold text-dark">Total Transaksi:</span>
                        <span class="fs-4 fw-bold text-primary" id="labelGrandTotal">Rp 0</span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mb-4">
                        <span class="badge bg-warning text-dark px-3 py-2">
                            <i class="bi bi-clock-history me-1"></i> Status Awal: BELUM DIBAYAR
                        </span>
                        <span class="text-muted small">Nomor invoice otomatis digenerate (format: INV-YYYYMMDD-XXXX)</span>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold shadow-sm" id="btnSubmitTrx">
                            <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Data JSON untuk JavaScript -->
<script>
    window.POS_SERVICES = @json($services);
    window.POS_SPAREPARTS = @json($spareparts);
</script>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const services = window.POS_SERVICES || [];
    const spareparts = window.POS_SPAREPARTS || [];

    // =========================================================
    // TOGGLE & LIVE SEARCH PLAT NOMOR
    // Switch: Cari Terdaftar <-> Input Kendaraan Baru
    // =========================================================
    const toggleNewVehicle    = document.getElementById('toggleNewVehicle');
    const labelToggleVehicle  = document.getElementById('labelToggleVehicle');
    const sectionCari         = document.getElementById('sectionCariKendaraan');
    const sectionBaru         = document.getElementById('sectionKendaraanBaru');
    const sectionDitemukan    = document.getElementById('sectionKendaraanDitemukan');

    const inputCariPlat       = document.getElementById('inputCariPlat');
    const btnResetCari        = document.getElementById('btnResetCari');
    const infoSearchStatus    = document.getElementById('infoSearchStatus');

    const hiddenVehicleId     = document.getElementById('hiddenVehicleId');
    const hiddenCustomerId    = document.getElementById('hiddenCustomerId');

    const inputNewPlate       = document.getElementById('inputNewPlateNumber');
    const inputBrand          = document.getElementById('inputBrand');
    const inputModel          = document.getElementById('inputModel');
    const inputYear           = document.getElementById('inputYear');
    const inputCustomerName   = document.getElementById('inputCustomerName');
    const inputCustomerPhone  = document.getElementById('inputCustomerPhone');

    // Info kendaraan yang ditemukan
    const infoPlat            = document.getElementById('infoPlat');
    const infoKendaraan       = document.getElementById('infoKendaraan');
    const infoNamaPemilik     = document.getElementById('infoNamaPemilik');
    const infoTeleponPemilik  = document.getElementById('infoTeleponPemilik');

    let searchTimeout = null;

    function updateVehicleMode() {
        if (toggleNewVehicle.checked) {
            // Mode KENDARAAN BARU: Tampilkan form baru, sembunyikan pencarian
            sectionCari.style.display = 'none';
            sectionBaru.style.display = 'block';
            labelToggleVehicle.textContent = 'Kendaraan Baru';

            // Bersihkan ID kendaraan terdaftar agar server membuat kendaraan baru
            hiddenVehicleId.value = '';
            hiddenCustomerId.value = '';

            // Jika sebelumnya kasir mengetik plat di input pencarian, salin ke form baru
            if (inputCariPlat && inputCariPlat.value.trim() && !inputNewPlate.value) {
                inputNewPlate.value = inputCariPlat.value.trim().toUpperCase();
            }
        } else {
            // Mode CARI KENDARAAN: Tampilkan pencarian plat, sembunyikan form baru
            sectionCari.style.display = 'block';
            sectionBaru.style.display = 'none';
            labelToggleVehicle.textContent = 'Cari Terdaftar';

            // Bersihkan field form baru
            inputNewPlate.value = '';
        }
    }

    toggleNewVehicle.addEventListener('change', function () {
        updateVehicleMode();
        if (toggleNewVehicle.checked) {
            inputNewPlate.focus();
        } else {
            inputCariPlat.focus();
        }
    });

    function resetForm() {
        sectionDitemukan.style.display = 'none';
        hiddenVehicleId.value = '';
        hiddenCustomerId.value = '';
        btnResetCari.style.display = 'none';
        infoSearchStatus.textContent = 'Ketik plat nomor untuk mencari kendaraan yang sudah terdaftar di sistem.';
        infoSearchStatus.className = 'form-text small';
    }

    function tampilkanKendaraanDitemukan(data) {
        hiddenVehicleId.value  = data.vehicle_id;
        hiddenCustomerId.value = data.customer_id;
        infoPlat.textContent          = data.plate;
        infoKendaraan.textContent     = data.brand + ' ' + data.model + ' (' + data.year + ')';
        infoNamaPemilik.textContent   = data.customer_name;
        infoTeleponPemilik.textContent = data.customer_phone || 'Tidak ada telepon';

        sectionDitemukan.style.display = 'block';
        infoSearchStatus.textContent = '✓ Kendaraan terdaftar ditemukan dan data terisi otomatis.';
        infoSearchStatus.className = 'form-text small text-success';
        btnResetCari.style.display = 'inline-block';
    }

    // Event: Ketik di kolom plat — cari ke server dengan debounce 400ms
    inputCariPlat.addEventListener('input', function () {
        const plat = this.value.trim();
        clearTimeout(searchTimeout);

        if (plat.length < 2) {
            resetForm();
            return;
        }

        infoSearchStatus.textContent = 'Mencari kendaraan...';
        infoSearchStatus.className = 'form-text small text-muted';

        searchTimeout = setTimeout(function () {
            fetch('{{ route("api.cari-kendaraan") }}?plat=' + encodeURIComponent(plat))
                .then(res => res.json())
                .then(data => {
                    if (data.found) {
                        tampilkanKendaraanDitemukan(data);
                    } else {
                        // Jika tidak ditemukan, beri opsi langsung aktifkan switch kendaraan baru
                        infoSearchStatus.innerHTML = `✗ Plat <strong>${plat.toUpperCase()}</strong> belum terdaftar. <a href="#" id="linkSwitchBaru" class="text-primary fw-semibold">Daftarkan sebagai kendaraan baru?</a>`;
                        infoSearchStatus.className = 'form-text small text-warning';
                        btnResetCari.style.display = 'inline-block';

                        const linkSwitch = document.getElementById('linkSwitchBaru');
                        if (linkSwitch) {
                            linkSwitch.addEventListener('click', function (e) {
                                e.preventDefault();
                                toggleNewVehicle.checked = true;
                                updateVehicleMode();
                            });
                        }
                    }
                })
                .catch(() => {
                    infoSearchStatus.textContent = 'Gagal terhubung ke server. Coba lagi.';
                    infoSearchStatus.className = 'form-text small text-danger';
                });
        }, 400);
    });

    // Tombol Reset: kembali ke kondisi awal
    btnResetCari.addEventListener('click', function () {
        inputCariPlat.value = '';
        resetForm();
        inputCariPlat.focus();
    });

    // Inisialisasi mode saat halaman pertama kali dimuat
    updateVehicleMode();

    // Dinamis Jasa Servis
    const btnAddJasa = document.getElementById('btnAddJasa');
    const jasaContainer = document.getElementById('jasaRowsContainer');
    const emptyJasaMsg = document.getElementById('emptyJasaMessage');
    let jasaIndex = 0;

    function renderJasaOptions() {
        let options = '<option value="">-- Pilih Jasa Servis --</option>';
        services.forEach(s => {
            options += `<option value="${s.id}" data-harga="${s.harga}">${s.nama_jasa} (Rp ${Number(s.harga).toLocaleString('id-ID')})</option>`;
        });
        return options;
    }

    btnAddJasa.addEventListener('click', function () {
        emptyJasaMsg.style.display = 'none';
        const rowId = `jasa_row_${jasaIndex}`;
        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML = `
            <td class="ps-3">
                <select name="jasa_items[${jasaIndex}][jasa_id]" class="form-select form-select-sm select-jasa" required>
                    ${renderJasaOptions()}
                </select>
            </td>
            <td class="text-end">
                <div class="jasa-price-label fw-semibold text-dark price-display">Rp 0</div>
            </td>
            <td class="text-center">
                <input type="number" name="jasa_items[${jasaIndex}][qty]" class="form-control form-control-sm text-center input-jasa-qty input-qty-box" value="1" min="1">
            </td>
            <td class="text-end fw-bold text-dark">
                <div class="jasa-subtotal-label price-display">Rp 0</div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" title="Hapus"><i class="bi bi-trash"></i></button>
            </td>
        `;
        jasaContainer.appendChild(tr);
        jasaIndex++;
        bindJasaRowEvents(tr);
        recalculateTotals();
    });

    function bindJasaRowEvents(row) {
        const select = row.querySelector('.select-jasa');
        const qtyInput = row.querySelector('.input-jasa-qty');
        const priceLabel = row.querySelector('.jasa-price-label');
        const subtotalLabel = row.querySelector('.jasa-subtotal-label');
        const btnRemove = row.querySelector('.btn-remove-row');

        function updateRow() {
            const opt = select.options[select.selectedIndex];
            const price = opt && opt.value ? parseFloat(opt.getAttribute('data-harga')) || 0 : 0;
            const qty = Math.max(1, parseInt(qtyInput.value) || 1);
            const subtotal = price * qty;

            priceLabel.textContent = 'Rp ' + price.toLocaleString('id-ID');
            subtotalLabel.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            recalculateTotals();
        }

        select.addEventListener('change', updateRow);
        qtyInput.addEventListener('input', updateRow);
        btnRemove.addEventListener('click', function () {
            row.remove();
            if (jasaContainer.children.length === 0) {
                emptyJasaMsg.style.display = 'block';
            }
            recalculateTotals();
        });
    }

    // Dinamis Sparepart
    const btnAddSparepart = document.getElementById('btnAddSparepart');
    const sparepartContainer = document.getElementById('sparepartRowsContainer');
    const emptySparepartMsg = document.getElementById('emptySparepartMessage');
    let sparepartIndex = 0;

    function renderSparepartOptions() {
        let options = '<option value="">-- Pilih Sparepart --</option>';
        spareparts.forEach(p => {
            const promoBadge = (p.promo_price && p.promo_price > 0) ? ' [🏷️ Promo]' : '';
            options += `<option value="${p.id}" 
                data-satuan="${p.harga_jual}" 
                data-stok="${p.stok}"
                data-promo-price="${p.promo_price || ''}">
                ${p.nama_sparepart}${promoBadge} (Stok: ${p.stok})
            </option>`;
        });
        return options;
    }

    btnAddSparepart.addEventListener('click', function () {
        emptySparepartMsg.style.display = 'none';
        const currentIndex = sparepartIndex;
        const rowId = `sparepart_row_${currentIndex}`;
        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.setAttribute('data-index', currentIndex);
        tr.innerHTML = `
            <td class="ps-3">
                <select name="sparepart_items[${currentIndex}][sparepart_id]" class="form-select form-select-sm select-sparepart" required>
                    ${renderSparepartOptions()}
                </select>
                <div class="small stock-indicator mt-1"></div>
            </td>
            <td>
                <div class="price-type-cell">
                    <span class="text-muted small">-</span>
                    <input type="hidden" name="sparepart_items[${currentIndex}][price_type]" value="satuan">
                </div>
            </td>
            <td class="text-end">
                <div class="sparepart-price-label text-muted small">-</div>
            </td>
            <td class="text-center">
                <input type="number" name="sparepart_items[${currentIndex}][qty]" class="form-control form-control-sm text-center input-sparepart-qty input-qty-box" value="1" min="1">
            </td>
            <td class="text-end fw-bold text-dark">
                <div class="sparepart-subtotal-label price-display">Rp 0</div>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger btn-remove-row" title="Hapus"><i class="bi bi-trash"></i></button>
            </td>
        `;
        sparepartContainer.appendChild(tr);
        sparepartIndex++;
        bindSparepartRowEvents(tr, currentIndex);
        recalculateTotals();
    });

    function bindSparepartRowEvents(row, rowIndex) {
        const selectPart = row.querySelector('.select-sparepart');
        const priceTypeCell = row.querySelector('.price-type-cell');
        const qtyInput = row.querySelector('.input-sparepart-qty');
        const priceLabel = row.querySelector('.sparepart-price-label');
        const subtotalLabel = row.querySelector('.sparepart-subtotal-label');
        const stockIndicator = row.querySelector('.stock-indicator');
        const btnRemove = row.querySelector('.btn-remove-row');

        function updateOptionsAndPrice() {
            const opt = selectPart.options[selectPart.selectedIndex];
            if (!opt || !opt.value) {
                stockIndicator.innerHTML = '';
                priceTypeCell.innerHTML = `<span class="text-muted small">-</span><input type="hidden" name="sparepart_items[${rowIndex}][price_type]" value="satuan">`;
                priceLabel.innerHTML = `<span class="text-muted small">-</span>`;
                subtotalLabel.textContent = 'Rp 0';
                recalculateTotals();
                return;
            }

            const stock = parseInt(opt.getAttribute('data-stok')) || 0;
            const satuanPrice = parseFloat(opt.getAttribute('data-satuan')) || 0;
            const promoPrice = parseFloat(opt.getAttribute('data-promo-price')) || null;
            const hasPromo = (promoPrice && promoPrice > 0 && promoPrice < satuanPrice);

            // Update badge stok
            stockIndicator.innerHTML = `<span class="badge bg-light text-secondary border"><i class="bi bi-box me-1"></i>Stok: ${stock} unit</span>`;

            // Cek pilihan type harga saat ini
            const existingSelect = priceTypeCell.querySelector('.select-price-type');
            let currentType = existingSelect ? existingSelect.value : (hasPromo ? 'promo' : 'satuan');

            if (hasPromo) {
                priceTypeCell.innerHTML = `
                    <select name="sparepart_items[${rowIndex}][price_type]" class="form-select form-select-sm select-price-type border-danger text-danger fw-bold bg-danger-subtle">
                        <option value="promo" ${currentType === 'promo' ? 'selected' : ''}>🏷️ Promo</option>
                        <option value="satuan" ${currentType === 'satuan' ? 'selected' : ''} class="text-dark">Normal</option>
                    </select>
                `;
                const newSelect = priceTypeCell.querySelector('.select-price-type');
                newSelect.addEventListener('change', updateOptionsAndPrice);
            } else {
                priceTypeCell.innerHTML = `
                    <span class="badge bg-light text-secondary border px-2 py-1"><i class="bi bi-tag me-1"></i>Normal</span>
                    <input type="hidden" name="sparepart_items[${rowIndex}][price_type]" value="satuan">
                `;
                currentType = 'satuan';
            }

            // Validasi Qty terhadap Stok
            let qty = Math.max(1, parseInt(qtyInput.value) || 1);
            if (stock > 0 && qty > stock) {
                qty = stock;
                qtyInput.value = qty;
            }
            qtyInput.max = stock > 0 ? stock : 1;

            // Hitung harga aktif
            let activePrice = (currentType === 'promo' && hasPromo) ? promoPrice : satuanPrice;

            if (currentType === 'promo' && hasPromo) {
                priceLabel.innerHTML = `
                    <div class="fw-bold text-danger price-display">Rp ${promoPrice.toLocaleString('id-ID')}</div>
                    <del class="text-muted small price-display">Rp ${satuanPrice.toLocaleString('id-ID')}</del>
                `;
            } else {
                priceLabel.innerHTML = `
                    <div class="fw-semibold text-dark price-display">Rp ${satuanPrice.toLocaleString('id-ID')}</div>
                `;
            }

            const subtotal = activePrice * qty;
            subtotalLabel.textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            recalculateTotals();
        }

        selectPart.addEventListener('change', updateOptionsAndPrice);
        qtyInput.addEventListener('input', updateOptionsAndPrice);

        btnRemove.addEventListener('click', function () {
            row.remove();
            if (sparepartContainer.children.length === 0) {
                emptySparepartMsg.style.display = 'block';
            }
            recalculateTotals();
        });
    }

    // Perhitungan Total
    const labelTotalJasa = document.getElementById('labelTotalJasa');
    const labelTotalSparepart = document.getElementById('labelTotalSparepart');
    const labelGrandTotal = document.getElementById('labelGrandTotal');
    const mekanikAsterisk = document.getElementById('mekanikRequiredAsterisk');
    const mekanikSelect = document.getElementById('mekanikSelect');

    function recalculateTotals() {
        let totalJasa = 0;
        let hasJasa = false;

        document.querySelectorAll('#jasaRowsContainer tr').forEach(row => {
            const sel = row.querySelector('.select-jasa');
            if (sel && sel.value) {
                hasJasa = true;
                const opt = sel.options[sel.selectedIndex];
                const price = opt ? parseFloat(opt.getAttribute('data-harga')) || 0 : 0;
                const qty = parseInt(row.querySelector('.input-jasa-qty').value) || 1;
                totalJasa += price * qty;
            }
        });

        let totalSparepart = 0;
        document.querySelectorAll('#sparepartRowsContainer tr').forEach(row => {
            const sel = row.querySelector('.select-sparepart');
            if (sel && sel.value) {
                const opt = sel.options[sel.selectedIndex];
                const satuanPrice = parseFloat(opt.getAttribute('data-satuan')) || 0;
                const promoPrice = parseFloat(opt.getAttribute('data-promo-price')) || null;
                const typeInput = row.querySelector('[name$="[price_type]"]');
                const priceType = typeInput ? typeInput.value : 'satuan';

                let price = (priceType === 'promo' && promoPrice) ? promoPrice : satuanPrice;
                const qty = parseInt(row.querySelector('.input-sparepart-qty').value) || 1;
                totalSparepart += price * qty;
            }
        });

        const grandTotal = totalJasa + totalSparepart;

        labelTotalJasa.textContent = 'Rp ' + totalJasa.toLocaleString('id-ID');
        labelTotalSparepart.textContent = 'Rp ' + totalSparepart.toLocaleString('id-ID');
        labelGrandTotal.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');

        if (hasJasa) {
            mekanikAsterisk.style.display = 'inline';
            mekanikSelect.required = true;
        } else {
            mekanikAsterisk.style.display = 'none';
            mekanikSelect.required = false;
        }
    }
});
</script>
@endpush

