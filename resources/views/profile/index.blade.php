@extends('layouts.mobile.modern')

@section('title')
    <div class="text-center leading-tight">
        <div class="font-extrabold text-[15px] tracking-tight">Profil Pengguna</div>
        <div class="text-[9.5px] font-medium opacity-75">SM-Attendance</div>
    </div>
@endsection

@section('header_left')
    <a href="{{ route('dashboard.index') }}" class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white active:scale-95 transition-all">
        <ion-icon name="chevron-back-outline" class="text-lg"></ion-icon>
    </a>
@endsection

@section('header_right')
    <div class="w-8 h-8 flex items-center justify-center rounded-lg bg-white/10 text-white text-xs font-bold">
        <ion-icon name="person-outline" class="text-lg"></ion-icon>
    </div>
@endsection

@push('mystyle')
    <script>
        (function() {
            var serverScheme = "{{ $general_setting->mobile_theme_scheme ?? 'green' }}";
            var lastServerScheme = localStorage.getItem('smatt_server_scheme');
            if (lastServerScheme !== serverScheme) {
                localStorage.setItem('smatt_server_scheme', serverScheme);
                localStorage.setItem('smatt_theme', serverScheme === 'dark' ? 'dark' : 'light');
            }
            var savedTheme = localStorage.getItem('smatt_theme') || (serverScheme === 'dark' ? 'dark' : 'light');
            if (savedTheme === 'dark') {
                document.documentElement.classList.add('dark');
                if (document.body) document.body.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark', 'dark-mode-active');
                if (document.body) {
                    document.body.classList.remove('dark', 'dark-mode-active');
                }
            }
        })();
    </script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif !important;
            background-color: {{ $t['bg_body'] ?? '#f8fafc' }} !important;
            color: #0f172a !important;
        }

        /* Bento Cards */
        .profile-hero-card {
            background: linear-gradient(135deg, {{ $t['primary'] ?? '#0f766e' }} 0%, {{ $t['primary_dark'] ?? '#115e59' }} 50%, #042f2e 100%);
            border-radius: 24px;
            box-shadow: 0 8px 24px -4px rgba({{ $t['primary_rgb'] ?? '15, 118, 110' }}, 0.35);
        }

        .form-card {
            background-color: #ffffff !important;
            border-radius: 22px !important;
            border: 1.5px solid #e2e8f0 !important;
            box-shadow: 0 4px 18px -2px rgba(15, 23, 42, 0.05) !important;
        }

        .profile-section-title {
            color: #0f172a !important;
            font-size: 13px !important;
            font-weight: 800 !important;
            letter-spacing: -0.01em;
        }

        .input-group-modern {
            position: relative;
            background-color: #f8fafc !important;
            border: 1.5px solid #e2e8f0 !important;
            border-radius: 16px !important;
            transition: all 0.2s ease;
        }

        .input-group-modern:focus-within {
            border-color: {{ $t['primary'] ?? '#0f766e' }} !important;
            background-color: #ffffff !important;
            box-shadow: 0 0 0 3px rgba({{ $t['primary_rgb'] ?? '15, 118, 110' }}, 0.15) !important;
        }

        .input-group-modern input,
        .input-group-modern textarea,
        .input-group-modern select {
            width: 100% !important;
            background: transparent !important;
            border: none !important;
            outline: none !important;
            color: #0f172a !important;
            font-weight: 700 !important;
            font-size: 13.5px !important;
            padding: 22px 14px 8px 42px !important;
        }

        .input-group-modern.is-readonly {
            background-color: #f1f5f9 !important;
            border-color: #e2e8f0 !important;
        }

        .input-group-modern select:disabled,
        .input-group-modern input:disabled,
        .input-group-modern textarea:disabled {
            opacity: 1 !important;
            -webkit-text-fill-color: #0f172a !important;
            cursor: default !important;
        }

        .input-group-modern textarea {
            min-height: 80px !important;
            resize: none !important;
        }

        .input-group-modern label {
            position: absolute;
            left: 42px;
            top: 7px;
            font-size: 10px !important;
            font-weight: 700 !important;
            color: #475569 !important;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            pointer-events: none;
        }

        .input-group-modern .field-icon {
            position: absolute;
            left: 14px;
            top: 15px;
            font-size: 16px !important;
            color: #64748b !important;
            pointer-events: none;
        }

        .upload-drop-zone {
            border: 2px dashed #cbd5e1 !important;
            border-radius: 18px !important;
            padding: 16px !important;
            text-align: center !important;
            background-color: #f8fafc !important;
            cursor: pointer !important;
            transition: all 0.2s ease;
        }

        .upload-drop-zone:hover, .upload-drop-zone:active {
            border-color: {{ $t['primary'] ?? '#0f766e' }} !important;
            background-color: rgba({{ $t['primary_rgb'] ?? '15, 118, 110' }}, 0.04) !important;
        }

        .upload-drop-title {
            color: #0f172a !important;
            font-weight: 800 !important;
            font-size: 12.5px !important;
        }

        .upload-drop-sub {
            color: #64748b !important;
            font-size: 10.5px !important;
            font-weight: 600 !important;
        }

        /* Dark Mode Overrides */
        html.dark body, body.dark {
            background-color: #070b14 !important;
            color: #f8fafc !important;
        }

        html.dark .form-card, body.dark .form-card {
            background: linear-gradient(180deg, #131d31 0%, #0f172a 100%) !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
            box-shadow: 0 8px 25px -4px rgba(0, 0, 0, 0.4) !important;
        }

        html.dark .profile-section-title, body.dark .profile-section-title {
            color: #f8fafc !important;
        }

        html.dark .input-group-modern, body.dark .input-group-modern {
            background-color: #182339 !important;
            border-color: rgba(255, 255, 255, 0.08) !important;
        }

        html.dark .input-group-modern:focus-within, body.dark .input-group-modern:focus-within {
            border-color: #10b981 !important;
            background-color: #1e293b !important;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2) !important;
        }

        html.dark .input-group-modern input, html.dark .input-group-modern textarea, html.dark .input-group-modern select,
        body.dark .input-group-modern input, body.dark .input-group-modern textarea, body.dark .input-group-modern select {
            color: #f8fafc !important;
        }

        html.dark .input-group-modern select option,
        body.dark .input-group-modern select option {
            background-color: #1e293b !important;
            color: #f8fafc !important;
        }

        html.dark .input-group-modern.is-readonly,
        body.dark .input-group-modern.is-readonly {
            background-color: #11192c !important;
        }

        html.dark .input-group-modern select:disabled,
        html.dark .input-group-modern input:disabled,
        html.dark .input-group-modern textarea:disabled,
        body.dark .input-group-modern select:disabled,
        body.dark .input-group-modern input:disabled,
        body.dark .input-group-modern textarea:disabled {
            -webkit-text-fill-color: #f8fafc !important;
        }

        html.dark .input-group-modern label, body.dark .input-group-modern label {
            color: #94a3b8 !important;
        }

        html.dark .input-group-modern .field-icon, body.dark .input-group-modern .field-icon {
            color: #94a3b8 !important;
        }

        html.dark .upload-drop-zone, body.dark .upload-drop-zone {
            background-color: #182339 !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }

        html.dark .upload-drop-title, body.dark .upload-drop-title {
            color: #f8fafc !important;
        }

        html.dark .upload-drop-sub, body.dark .upload-drop-sub {
            color: #94a3b8 !important;
        }
    </style>
@endpush

@section('content')
    <div class="px-1 pt-1 pb-28">
        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" id="formProfile" autocomplete="off">
            @csrf
            @method('PUT')

            {{-- ===== HERO PROFILE CARD ===== --}}
            <div class="profile-hero-card p-5 mb-4 text-white relative overflow-hidden text-center">
                <div class="relative z-10 flex flex-col items-center">
                    {{-- Avatar with Glow & Upload Trigger --}}
                    <div class="relative mb-3">
                        <div class="w-24 h-24 rounded-full p-1 bg-white/20 backdrop-blur-md shadow-xl border border-white/30">
                            @if (!empty($karyawan->foto) && Storage::disk('public')->exists('/karyawan/' . $karyawan->foto))
                                <img id="avatarPreview" src="{{ getfotoKaryawan($karyawan->foto) }}" alt="Profile" class="w-full h-full rounded-full object-cover shadow-inner">
                            @else
                                <img id="avatarPreview" src="{{ asset('assets/img/avatars/No_Image_Available.jpg') }}" alt="Profile" class="w-full h-full rounded-full object-cover shadow-inner">
                            @endif
                        </div>
                        <button type="button" id="btnCameraTrigger" onclick="document.getElementById('foto').click()" class="hidden absolute bottom-0 right-0 w-8 h-8 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs shadow-lg border-2 border-white active:scale-90 transition-transform" title="Ganti Foto">
                            <i class="fa-solid fa-camera"></i>
                        </button>
                    </div>

                    <h2 class="text-base font-extrabold tracking-tight text-white mb-0.5">
                        {{ $karyawan->nama_karyawan ?? $user->name }}
                    </h2>
                    <div class="flex items-center gap-2 flex-wrap justify-center text-xs text-emerald-100/90 font-medium">
                        <span>ID: {{ !empty($karyawan->nik_show) ? $karyawan->nik_show : ($karyawan->nik ?? '-') }}</span>
                        <span>&bull;</span>
                        <span>{{ $karyawan->nama_jabatan ?? 'Karyawan' }}</span>
                    </div>
                    @if (!empty($karyawan->nama_cabang) || !empty($karyawan->nama_dept))
                        <div class="text-[11px] text-emerald-100/80 font-medium mt-0.5">
                            {{ $karyawan->nama_cabang ?? '-' }} &bull; {{ $karyawan->nama_dept ?? '-' }}
                        </div>
                    @endif
                </div>

                {{-- Decorative circles --}}
                <div class="absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-white/10 pointer-events-none blur-xl"></div>
                <div class="absolute -left-6 -top-6 w-24 h-24 rounded-full bg-emerald-400/20 pointer-events-none blur-lg"></div>
            </div>

            {{-- ===== MODE BAR / TOMBOL UBAH ===== --}}
            <div id="viewModeBar" class="mb-3.5 flex items-center justify-between gap-2 px-1">
                <span id="modeBadge" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-slate-200/80 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                    <i class="fa-solid fa-eye text-[10px]"></i> Mode Lihat
                </span>
                <button type="button" id="btnEnableEdit" class="px-4 py-2 rounded-xl text-white text-xs font-extrabold flex items-center gap-1.5 shadow-md active:scale-95 transition-all" style="background: linear-gradient(135deg, {{ $t['primary'] ?? '#0f766e' }} 0%, {{ $t['primary_dark'] ?? '#0d9488' }} 100%);">
                    <i class="fa-solid fa-pen-to-square"></i>
                    <span>Ubah Data</span>
                </button>
            </div>

            {{-- ===== PERSONAL INFORMATION SECTION ===== --}}
            <div class="form-card p-4 mb-3.5 space-y-3">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100 dark:border-slate-800">
                    <div class="w-7 h-7 rounded-lg bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center text-xs font-bold border border-teal-200/60 dark:border-teal-800/60">
                        <i class="fa-solid fa-id-card"></i>
                    </div>
                    <span class="profile-section-title">
                        Informasi Pribadi
                    </span>
                </div>

                {{-- Nama Lengkap --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-user field-icon"></i>
                    <label for="nama_karyawan">Nama Lengkap</label>
                    <input type="text" class="profile-editable" name="nama_karyawan" id="nama_karyawan" value="{{ $karyawan->nama_karyawan ?? '' }}" disabled required>
                </div>

                {{-- No. KTP --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-address-card field-icon"></i>
                    <label for="no_ktp">Nomor KTP (NIK Kependudukan)</label>
                    <input type="text" class="profile-editable" name="no_ktp" id="no_ktp" value="{{ $karyawan->no_ktp ?? '' }}" disabled required>
                </div>

                {{-- Tempat & Tanggal Lahir --}}
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="input-group-modern is-readonly">
                        <i class="fa-solid fa-city field-icon"></i>
                        <label for="tempat_lahir">Tempat Lahir</label>
                        <input type="text" class="profile-editable" name="tempat_lahir" id="tempat_lahir" value="{{ $karyawan->tempat_lahir ?? '' }}" placeholder="-" disabled>
                    </div>
                    <div class="input-group-modern is-readonly">
                        <i class="fa-solid fa-cake-candles field-icon"></i>
                        <label for="tanggal_lahir">Tanggal Lahir</label>
                        <input type="date" class="profile-editable" name="tanggal_lahir" id="tanggal_lahir" value="{{ $karyawan->tanggal_lahir ?? '' }}" disabled>
                    </div>
                </div>

                {{-- Jenis Kelamin & Pendidikan Terakhir --}}
                <div class="grid grid-cols-2 gap-2.5">
                    <div class="input-group-modern is-readonly">
                        <i class="fa-solid fa-venus-mars field-icon"></i>
                        <label for="jenis_kelamin">Jenis Kelamin</label>
                        <select class="profile-editable" name="jenis_kelamin" id="jenis_kelamin" disabled>
                            <option value="L" {{ ($karyawan->jenis_kelamin ?? '') == 'L' ? 'selected' : '' }}>Laki-laki</option>
                            <option value="P" {{ ($karyawan->jenis_kelamin ?? '') == 'P' ? 'selected' : '' }}>Perempuan</option>
                        </select>
                    </div>
                    <div class="input-group-modern is-readonly">
                        <i class="fa-solid fa-graduation-cap field-icon"></i>
                        <label for="pendidikan_terakhir">Pendidikan</label>
                        <select class="profile-editable" name="pendidikan_terakhir" id="pendidikan_terakhir" disabled>
                            <option value="">- Pilih -</option>
                            @foreach (['SD', 'SMP', 'SMA', 'SMK', 'D1', 'D2', 'D3', 'D4', 'S1', 'S2', 'S3'] as $p)
                                <option value="{{ $p }}" {{ ($karyawan->pendidikan_terakhir ?? '') == $p ? 'selected' : '' }}>{{ $p }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Status Tanggungan / Kawin --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-people-roof field-icon"></i>
                    <label for="kode_status_kawin">Status Kawin & Tanggungan</label>
                    <select class="profile-editable" name="kode_status_kawin" id="kode_status_kawin" disabled>
                        <option value="">- Pilih Status -</option>
                        @foreach ($status_kawin ?? [] as $sk)
                            <option value="{{ $sk->kode_status_kawin }}" {{ ($karyawan->kode_status_kawin ?? '') == $sk->kode_status_kawin ? 'selected' : '' }}>
                                {{ $sk->kode_status_kawin }} - {{ $sk->status_kawin }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Status Karyawan (Read-only, hanya diubah Admin HRD) --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-briefcase field-icon"></i>
                    <label for="status_karyawan">Status Karyawan (Hanya Admin HRD)</label>
                    <select id="status_karyawan" disabled>
                        <option value="">- Pilih Status -</option>
                        @foreach ($status_karyawan ?? [] as $skk)
                            <option value="{{ $skk->kode_status_karyawan }}" {{ ($karyawan->status_karyawan ?? '') == $skk->kode_status_karyawan ? 'selected' : '' }}>
                                {{ $skk->nama_status_karyawan }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- No. HP --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-phone field-icon"></i>
                    <label for="no_hp">No. WhatsApp / HP</label>
                    <input type="text" class="profile-editable" name="no_hp" id="no_hp" value="{{ $karyawan->no_hp ?? '' }}" placeholder="-" disabled>
                </div>

                {{-- Alamat --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-location-dot field-icon" style="top:18px;"></i>
                    <label for="alamat">Alamat Tinggal</label>
                    <textarea class="profile-editable" name="alamat" id="alamat" disabled required>{{ $karyawan->alamat ?? '' }}</textarea>
                </div>
            </div>

            {{-- ===== ACCOUNT CREDENTIALS SECTION ===== --}}
            <div class="form-card p-4 mb-3.5 space-y-3">
                <div class="flex items-center gap-2 pb-2.5 border-b border-slate-100 dark:border-slate-800">
                    <div class="w-7 h-7 rounded-lg bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center text-xs font-bold border border-sky-200/60 dark:border-sky-800/60">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <span class="profile-section-title">
                        Akun & Akses
                    </span>
                </div>

                {{-- Username --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-at field-icon"></i>
                    <label for="username">Username Akun</label>
                    <input type="text" class="profile-editable" name="username" id="username" value="{{ $user->username }}" disabled required>
                </div>

                {{-- Email --}}
                <div class="input-group-modern is-readonly">
                    <i class="fa-solid fa-envelope field-icon"></i>
                    <label for="email">Alamat Email</label>
                    <input type="email" class="profile-editable" name="email" id="email" value="{{ $user->email }}" disabled required>
                </div>
            </div>

            {{-- ===== UPLOAD PHOTO SECTION ===== --}}
            <div id="uploadPhotoSection" class="form-card p-4 mb-4 hidden">
                <div class="flex items-center gap-2 pb-2.5 mb-3 border-b border-slate-100 dark:border-slate-800">
                    <div class="w-7 h-7 rounded-lg bg-amber-50 dark:bg-amber-950/60 text-amber-600 dark:text-amber-400 flex items-center justify-center text-xs font-bold border border-amber-200/60 dark:border-amber-800/60">
                        <i class="fa-solid fa-image"></i>
                    </div>
                    <span class="profile-section-title">
                        Foto Profil Baru
                    </span>
                </div>

                <div class="upload-drop-zone flex flex-col items-center justify-center" onclick="document.getElementById('foto').click()">
                    <input type="file" name="foto" id="foto" accept=".jpg, .jpeg, .png" class="hidden" disabled>
                    <div class="w-12 h-12 rounded-2xl bg-teal-50 dark:bg-teal-950/60 text-teal-600 dark:text-teal-400 flex items-center justify-center text-xl mb-2 border border-teal-200/60 dark:border-teal-800/60">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <span class="upload-drop-title block">Ketuk untuk pilih foto profil</span>
                    <span class="upload-drop-sub block mt-0.5">Format JPG, JPEG, PNG (Maks 2MB)</span>
                    <div id="fileName" class="text-xs font-bold text-teal-600 dark:text-teal-400 mt-2 truncate max-w-[240px]"></div>
                </div>
            </div>

            {{-- ===== SUBMIT BUTTONS (ONLY IN EDIT MODE) ===== --}}
            <div id="editActions" class="hidden grid grid-cols-3 gap-2.5">
                <button type="button" id="btnCancelEdit" class="col-span-1 py-3.5 rounded-2xl bg-slate-200 dark:bg-slate-800 text-slate-700 dark:text-slate-200 font-extrabold text-sm flex items-center justify-center gap-1.5 active:scale-95 transition-all">
                    <i class="fa-solid fa-xmark"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" id="btnSimpan" class="col-span-2 py-3.5 rounded-2xl text-white font-extrabold text-sm flex items-center justify-center gap-2 shadow-lg active:scale-98 transition-all" style="background: linear-gradient(135deg, {{ $t['primary'] ?? '#0f766e' }} 0%, {{ $t['primary'] ?? '#0d9488' }} 100%);">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>Simpan Perubahan</span>
                </button>
            </div>
        </form>
    </div>
@endsection

@push('myscript')
    <script>
        // Photo preview on file select
        document.getElementById('foto').addEventListener('change', function() {
            let file = this.files[0];
            const fileNameDisplay = document.getElementById('fileName');
            const avatarPreview = document.getElementById('avatarPreview');

            if (file) {
                fileNameDisplay.textContent = 'Terpilih: ' + file.name;
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (avatarPreview) avatarPreview.src = e.target.result;
                }
                reader.readAsDataURL(file);
            } else {
                fileNameDisplay.textContent = '';
            }
        });

        // Toggle Edit Mode
        document.getElementById('btnEnableEdit').addEventListener('click', function() {
            document.querySelectorAll('.profile-editable').forEach(function(el) {
                el.disabled = false;
                const box = el.closest('.input-group-modern');
                if (box) box.classList.remove('is-readonly');
            });
            document.getElementById('foto').disabled = false;
            document.getElementById('btnCameraTrigger').classList.remove('hidden');
            document.getElementById('uploadPhotoSection').classList.remove('hidden');
            document.getElementById('editActions').classList.remove('hidden');
            document.getElementById('btnEnableEdit').classList.add('hidden');
            const badge = document.getElementById('modeBadge');
            badge.innerHTML = '<i class="fa-solid fa-pen text-[10px]"></i> Mode Ubah Data';
            badge.className = 'inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300';
            document.getElementById('nama_karyawan').focus();
        });

        document.getElementById('btnCancelEdit').addEventListener('click', function() {
            window.location.reload();
        });

        // Form Submit Validation
        $(function() {
            $("#formProfile").submit(function(e) {
                let nama_karyawan = $('input[name="nama_karyawan"]').val();
                let no_ktp = $('input[name="no_ktp"]').val();
                let alamat = $('textarea[name="alamat"]').val();
                let username = $('input[name="username"]').val();
                let email = $('input[name="email"]').val();

                if (!nama_karyawan || !no_ktp || !alamat || !username || !email) {
                    e.preventDefault();
                    Swal.fire({
                        title: "Bidang Belum Lengkap",
                        text: 'Silakan isi seluruh formulir profil dengan lengkap!',
                        icon: "warning",
                        confirmButtonColor: '{{ $t['primary'] ?? '#0f766e' }}',
                        customClass: {
                            popup: 'swal2-modern-choice-popup'
                        }
                    });
                    return false;
                }

                const btn = document.getElementById('btnSimpan');
                btn.disabled = true;
                btn.innerHTML = `<i class="fa-solid fa-circle-notch fa-spin"></i><span>Menyimpan...</span>`;
            });
        });
    </script>
@endpush
