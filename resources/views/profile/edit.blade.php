@extends('layouts.app')

@section('title', 'Ubah Profil')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h3 class="fw-bold mb-1"><i class="bi bi-person-gear text-primary me-2"></i>Ubah Profil</h3>
        <p class="text-muted mb-0">Kelola foto profil, informasi akun, dan kata sandi Anda</p>
    </div>
    <span class="badge bg-{{ $user->isAdmin() ? 'danger' : 'primary' }} fs-6 px-3 py-2 text-uppercase shadow-sm">
        <i class="bi bi-shield-lock me-1"></i> {{ $user->role }}
    </span>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
                <ul class="mb-0 ps-3 small">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-4 align-items-center mb-4 pb-3 border-bottom">
                <div class="col-md-auto text-center">
                    @if ($user->foto_url)
                        <img src="{{ $user->foto_url }}" alt="{{ $user->name }}" id="profilePhotoPreview" class="avatar-profile-lg shadow-sm">
                    @else
                        <div id="profilePhotoPlaceholder" class="avatar-profile-placeholder shadow-sm">
                            <i class="bi bi-person-fill fs-1"></i>
                        </div>
                        <img src="" alt="Preview" id="profilePhotoPreview" class="avatar-profile-lg shadow-sm d-none">
                    @endif
                </div>
                <div class="col-md">
                    <label for="foto" class="form-label fw-semibold">Foto Profil</label>
                    <input type="file" class="form-control @error('foto') is-invalid @enderror" id="foto" name="foto" accept=".jpg,.jpeg,.png,.webp,image/*">
                    <div class="form-text text-muted small">
                        Format JPG, PNG, atau WEBP (maks. 2 MB). Tampilan otomatis disesuaikan proporsional (1:1).
                    </div>
                    @if ($user->foto)
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="hapus_foto" id="hapus_foto" value="1">
                            <label class="form-check-label small text-danger" for="hapus_foto">
                                Hapus foto profil saat ini
                            </label>
                        </div>
                    @endif
                </div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label fw-semibold">Nama Lengkap</label>
                    <input type="text" class="form-control @error('name') is-invalid @enderror" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="col-md-6">
                    <label for="email" class="form-label fw-semibold">Alamat Email</label>
                    <input type="email" class="form-control @error('email') is-invalid @enderror" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="col-12"><hr class="my-2"></div>
                <div class="col-12">
                    <h6 class="fw-bold text-muted text-uppercase small mb-0"><i class="bi bi-key me-1"></i> Ubah Password (Opsional)</h6>
                </div>

                <div class="col-md-4">
                    <label for="current_password" class="form-label fw-semibold">Password Saat Ini</label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('current_password') is-invalid @enderror" id="current_password" name="current_password" placeholder="Kosongkan jika tidak diubah">
                        <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="current_password" title="Tampilkan / Sembunyikan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <div class="form-text small">Diperlukan jika ingin mengubah password.</div>
                </div>

                <div class="col-md-4">
                    <label for="password" class="form-label fw-semibold">Password Baru</label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="Minimal 8 karakter">
                        <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="password" title="Tampilkan / Sembunyikan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-4">
                    <label for="password_confirmation" class="form-label fw-semibold">Konfirmasi Password Baru</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" placeholder="Ulangi password baru">
                        <button class="btn btn-outline-secondary toggle-password-btn" type="button" data-target="password_confirmation" title="Tampilkan / Sembunyikan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-2">
                <button type="submit" class="btn btn-primary px-4 fw-semibold">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Toggle fitur mata password pada semua input password
    document.querySelectorAll('.toggle-password-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const targetInput = document.getElementById(this.dataset.target);
            const icon = this.querySelector('i');
            if (!targetInput || !icon) return;

            const isPassword = targetInput.getAttribute('type') === 'password';
            targetInput.setAttribute('type', isPassword ? 'text' : 'password');
            icon.classList.toggle('bi-eye', !isPassword);
            icon.classList.toggle('bi-eye-slash', isPassword);
        });
    });

    // Live preview foto profil sebelum disimpan
    const fotoInput = document.getElementById('foto');
    const previewImg = document.getElementById('profilePhotoPreview');
    const placeholder = document.getElementById('profilePhotoPlaceholder');

    if (fotoInput && previewImg) {
        fotoInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) return;

            const reader = new FileReader();
            reader.onload = function (e) {
                previewImg.src = e.target.result;
                previewImg.classList.remove('d-none');
                if (placeholder) placeholder.classList.add('d-none');
            };
            reader.readAsDataURL(file);
        });
    }
});
</script>
@endpush
