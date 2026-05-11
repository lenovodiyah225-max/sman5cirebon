<?php

use App\Http\Controllers\AcademicController;
use App\Http\Controllers\SnbpController;
use App\Http\Controllers\AiConsultationController;
use Illuminate\Support\Facades\Route;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PtnAcceptanceController;
use App\Http\Controllers\PtnInformationController;


// --- Jembatan Antigravity (Sistem Rendering Halaman .ag) ---
if (!function_exists('antigravity')) {
    function antigravity($viewPath, $data = []) {
        $path = base_path('resources/js/Pages/' . $viewPath . '.ag');
        if (!file_exists($path)) return "File .ag tidak ditemukan di: " . $path;
        
        $content = file_get_contents($path);
        preg_match('/<template[^>]*>(.*)<\/template>/is', $content, $matches);
        $template = $matches[1] ?? $content;

        if (strpos($content, 'layout="MainLayout"') !== false) {
            $layoutPath = base_path('resources/js/Layouts/MainLayout.ag');
            if (file_exists($layoutPath)) {
                $lContent = file_get_contents($layoutPath);
                preg_match('/<template[^>]*>(.*)<\/template>/is', $lContent, $lMatches);
                $template = str_replace('<slot />', $template, $lMatches[1] ?? '');
            }
        }
        
        // Inject statically replaced CSRF token for forms
        $csrfToken = csrf_token();
        $template = str_replace('__CSRF_TOKEN__', $csrfToken, $template);


        // Ambil Errors & Old Input dari Session secara otomatis
        $errorsArr = session('errors') ? session('errors')->getBags() : [];
        $defaultErrors = isset($errorsArr['default']) ? $errorsArr['default']->getMessages() : [];
        $flatErrors = [];
        foreach ($defaultErrors as $key => $msgs) { $flatErrors[$key] = $msgs[0]; }
        $jsonErrors = json_encode((object) $flatErrors);
        $jsonOldInput = json_encode((object) (session()->getOldInput() ?? []));
        $data['status'] = session('status') ?? null;
        $jsonProps = json_encode((object) $data);
        $jsonUser = json_encode((object) (auth()->user() ? auth()->user()->toArray() : []));

        return response(<<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="$csrfToken">
    <title>V-STUDENT</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800;900&display=swap" rel="stylesheet">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'sans-serif'] }
                }
            }
        }
    </script>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>

    <style>
        html { font-size: 14px; scroll-behavior: smooth; }
        @media (min-width: 640px) { html { font-size: 16px; } }
        @media (min-width: 1024px) { html { font-size: 18px; } }
        body { font-family: 'Inter', sans-serif; letter-spacing: -0.01em; overflow-x: hidden; }
        [v-cloak] { display: none; }
        .font-bold { font-weight: 800; }
        .pb-safe { padding-bottom: env(safe-area-inset-bottom); }
    </style>
</head>
<body class="bg-[#F8FAFC] text-slate-700 antialiased">
    <div id="app" v-cloak>$template</div>
    <script>
        const { createApp } = Vue;
        createApp({
            data() {
                const p = $jsonProps || {};
                const err = $jsonErrors || {};
                const old = $jsonOldInput || {};
                
                return { 
                    ...p, 
                    auth: { user: $jsonUser || {} }, 
                    errors: err,
                    oldInput: old,
                    currentPath: window.location.pathname,
                    
                    // UI States
                    isMobileMenuOpen: false,
                    isDark: localStorage.getItem('isDark') === 'true',
                    lang: localStorage.getItem('lang') || 'id',
                    currentQuote: '',

                    // State Modals
                    showModalDetail: false,
                    showModalEdit: false,
                    showModalProfile: false,
                    selectedSiswa: null,
                    isCameraOpen: false,
                    cameraStream: null,
                    
                    // Profile & Settings
                    profileForm: {
                        name: '',
                        identifier: '',
                        role: '',
                        avatar: null,
                        avatar_file: null // To hold the uploaded file object
                    },

                    // Form Edit Data & Nilai
                    editForm: { nama: '', nisn: '', old_nisn: '', kelas: '', semesters: { 1: [], 2: [], 3: [], 4: [], 5: [] } },

                    // Referensi Data (Kelas XII A - XII J)
                    listMapel: [
                        "Semester 1", "Semester 2", "Semester 3", "Semester 4", "Semester 5",
                        "Pendidikan Agama", "Pendidikan Kewarganegaraan", "Bahasa Indonesia", 
                        "Matematika Wajib", "Matematika Peminatan", 
                        "Bahasa Inggris Wajib", "Bahasa Inggris Peminatan", 
                        "Sejarah Wajib", "Sejarah Peminatan", 
                        "Fisika", "Kimia", "Biologi", "Ekonomi", "Sosiologi", "Geografi", 
                        "Prakarya dan Kewirausahaan", "Seni Budaya", "Bahasa Sunda", "Bahasa Jepang"
                    ],
                    listKelas: ["XII A", "XII B", "XII C", "XII D", "XII E", "XII F", "XII G", "XII H", "XII I", "XII J"],
                    
                    form: { 
                        nama_siswa: '', nisn: '', kelas: '',
                        ptn_1: p.snbp ? p.snbp.ptn_1 : '', 
                        prodi_1: p.snbp ? p.snbp.prodi_1 : '', 
                        ptn_2: p.snbp ? p.snbp.ptn_2 : '', 
                        prodi_2: p.snbp ? p.snbp.prodi_2 : '' 
                    },
                    formAlumni: { nama_lengkap: '', tahun_lulus: '', universitas: '', jurusan: '', dokumen: null, foto: null, foto_base64: '' },
                    semesters: { 1: [{mapel:'', nilai:''}], 2: [{mapel:'', nilai:''}], 3: [{mapel:'', nilai:''}], 4: [{mapel:'', nilai:''}], 5: [{mapel:'', nilai:''}] },
                    
                    csrfToken: '$csrfToken',
                    aiChatInput: '',
                    messages: [{ role: 'ai', text: 'Halo! Saya NELAPEDIA. Ada yang bisa saya bantu mengenai rencana studi atau pilihan PTN Anda?' }],

                    // Global states
                    snbpList: p.snbpList || [],
                    searchQuery: p.searchQuery || '',
                    isDark: false,
                    lang: localStorage.getItem('lang') || 'id',
                    quotes: {
                        id: [
                            "Wujudkan potensi terbaikmu melalui progres hari ini.",
                            "Setiap langkah kecil membawamu lebih dekat ke target.",
                            "Konsistensi adalah kunci utama setiap pencapaian.",
                            "Fokus pada proses, hasil akan mengikuti dengan sendirinya.",
                            "Jadikan hari ini sebagai investasi untuk masa depanmu."
                        ],
                        en: [
                            "Unlock your best potential through today's progress.",
                            "Every small step brings you closer to your goal.",
                            "Consistency is the ultimate key to every achievement.",
                            "Focus on the process, results will follow naturally.",
                            "Make today an investment for your future self."
                        ]
                    },
                    currentQuote: "",

                    // === CALENDAR STATE ===
                    currentDate: new Date(),
                    showCalendarModal: false,
                    isEditingCalendar: false,
                    calendarForm: {
                        id: null, title: '', description: '', start_date: '', end_date: '', type: 'event', color: '#6366f1', reminder_at: ''
                    },
                    selectedCalendarEvent: null,
                    daysOfWeek: ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'],
                    calendarColors: ['#6366f1', '#f43f5e', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4'],

                    // Lolos PTN State
                    showModalBukti: false,
                    selectedAcceptance: null,
                    formLolos: {
                        nama_siswa: p.acceptance?.nama_siswa || '',
                        nisn: p.acceptance?.nisn || '',
                        kelas: p.acceptance?.kelas || '',
                        universitas: p.acceptance?.universitas || '',
                        prodi: p.acceptance?.prodi || '',
                        file: null
                    },
                    previewUrl: null,

                    // PTN Information State
                    ptnSearch: p.currentSearch || '',
                    activePtnTab: 'faculties',
                    selectedFaculty: null,

                    // Registration State
                    regRole: 'Siswa',

                    // Role Selection (Post-Google Login)
                    roleSelection: {
                        role: 'Siswa',
                        nisn_nip: '',
                        isLoading: false,
                        error: null
                    },
                    
                    // Input Grade Mode
                    gradeInputMode: null
                };
            },
            mounted() {
                // Initialize selectedFaculty if ptn.faculties exists
                if (this.ptn && this.ptn.faculties && this.ptn.faculties.length > 0) {
                    this.selectedFaculty = this.ptn.faculties[0];
                }

                // Initialize Dark Mode
                const savedDark = localStorage.getItem('isDark') === 'true';
                this.isDark = savedDark;
                if (this.isDark) document.documentElement.classList.add('dark');
                else document.documentElement.classList.remove('dark');

                if (this.auth.user && this.auth.user.id) {
                    const savedHistory = localStorage.getItem('ai_messages_' + this.auth.user.id);
                    if (savedHistory) {
                        try {
                            const parsed = JSON.parse(savedHistory);
                            if (Array.isArray(parsed) && parsed.length > 0) {
                                this.messages = parsed;
                            }
                        } catch(e) {}
                    }
                }
                this.setRandomQuote();

                // Auto-fill formLolos if user is student
                if (this.auth.user && this.auth.user.role === 'Siswa') {
                    if (!this.formLolos.nama_siswa) this.formLolos.nama_siswa = this.auth.user.name;
                    if (!this.formLolos.nisn) this.formLolos.nisn = this.auth.user.nisn_nip;
                }

                // Background Alarm System
                setInterval(() => {
                    const now = new Date();
                    if (this.events) {
                        this.events.forEach(event => {
                            if (event.reminder_at) {
                                const rTime = new Date(event.reminder_at);
                                if (Math.abs(now - rTime) < 60000 && !event.alerted) {
                                    event.alerted = true;
                                    alert(`PENGINGAT: \${event.title}`);
                                }
                            }
                        });
                    }
                }, 30000);
            },
            computed: {
                filteredSnbp() {
                    if (!this.snbpList) return [];
                    const q = (this.searchQuery || '').toLowerCase().trim();
                    if (!q) return this.snbpList;
                    return this.snbpList.filter(s => {
                        const name = (s.user.name || '').toLowerCase();
                        const p1 = (s.ptn_1 || '').toLowerCase();
                        const p2 = (s.ptn_2 || '').toLowerCase();
                        return name.includes(q) || p1.includes(q) || p2.includes(q);
                    });
                },
                currentMonthName() {
                    if (!this.currentDate) return '';
                    return this.currentDate.toLocaleString('id-ID', { month: 'long' });
                },
                currentYear() {
                    if (!this.currentDate) return '';
                    return this.currentDate.getFullYear();
                },
                calendarDays() {
                    if (!this.currentDate) return [];
                    const year = this.currentDate.getFullYear();
                    const month = this.currentDate.getMonth();
                    const firstDay = new Date(year, month, 1).getDay();
                    const lastDate = new Date(year, month + 1, 0).getDate();
                    const prevMonthLastDate = new Date(year, month, 0).getDate();
                    const days = [];
                    for (let i = firstDay - 1; i >= 0; i--) {
                        days.push({ day: prevMonthLastDate - i, isCurrentMonth: false, fullDate: new Date(year, month - 1, prevMonthLastDate - i) });
                    }
                    const today = new Date();
                    for (let i = 1; i <= lastDate; i++) {
                        const d = new Date(year, month, i);
                        days.push({ day: i, isCurrentMonth: true, isToday: d.toDateString() === today.toDateString(), fullDate: d });
                    }
                    const totalFilled = days.length;
                    for (let i = 1; i <= (42 - totalFilled); i++) {
                        days.push({ day: i, isCurrentMonth: false, fullDate: new Date(year, month + 1, i) });
                    }
                    return days;
                },
                upcomingEvents() {
                    if (!this.events) return [];
                    const today = new Date();
                    return [...this.events]
                        .filter(e => new Date(e.start_date) >= today)
                        .sort((a, b) => new Date(a.start_date) - new Date(b.start_date))
                        .slice(0, 5);
                }
            },
            methods: {
                logout() { window.location.href = '/logout-manual'; },
                
                toggleDarkMode() {
                    this.isDark = !this.isDark;
                    localStorage.setItem('isDark', this.isDark);
                    if (this.isDark) document.documentElement.classList.add('dark');
                    else document.documentElement.classList.remove('dark');
                },

                toggleLanguage() {
                    this.lang = this.lang === 'id' ? 'en' : 'id';
                    localStorage.setItem('lang', this.lang);
                    this.setRandomQuote();
                },
                
                setRandomQuote() {
                    const q = this.quotes[this.lang];
                    this.currentQuote = q[Math.floor(Math.random() * q.length)];
                },

                openProfileSettings() {
                    this.profileForm = {
                        name: this.auth.user.name,
                        identifier: this.auth.user.nisn_nip || '',
                        role: this.auth.user.role,
                        avatar: this.auth.user.avatar ? '/storage/' + this.auth.user.avatar : null,
                        avatar_file: null
                    };
                    this.showModalProfile = true;
                },

                async saveProfile() {
                    if(!this.profileForm.name) return alert('Nama tidak boleh kosong');
                    if(!this.profileForm.identifier) return alert('NISN/NIP tidak boleh kosong');
                    
                    const fd = new FormData();
                    fd.append('name', this.profileForm.name);
                    fd.append('identifier', this.profileForm.identifier);
                    
                    // Jika ada file avatar baru yang dipilih
                    const avatarInput = document.getElementById('avatar-input');
                    if (avatarInput && avatarInput.files[0]) {
                        fd.append('avatar_file', avatarInput.files[0]);
                    }

                    const r = await fetch('/api/profile/update', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrfToken },
                        body: fd
                    });
                    
                    const data = await r.json();
                    if(r.ok) {
                        this.auth.user.name = this.profileForm.name;
                        this.auth.user.nisn_nip = this.profileForm.identifier;
                        if (data.avatar_url) {
                            // Update avatar path in local user object (strip /storage/ part for consistency if needed, or just let template handles it)
                            // The response from server gives full URL, but we just need the path or use the URL
                            // To keep it simple, let's refresh page or update local state
                        }
                        alert('Pengaturan akun berhasil disimpan.');
                        window.location.reload(); // Refresh to update all avatar instances
                    } else {
                        alert('Gagal: ' + (data.error || 'Server error'));
                    }
                },

                async deleteAccount() {
                    if(!confirm('Apakah Anda yakin ingin menghapus akun secara permanen? Data kredensial akan dihapus, namun riwayat nilai (jika Anda siswa) akan disimpan di sistem sekolah.')) return;
                    
                    const r = await fetch('/api/profile/delete', {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': this.csrfToken, 'Accept': 'application/json' }
                    });
                    
                    if(r.ok) {
                        alert('Akun berhasil dihapus permanen.');
                        window.location.href = '/login';
                    } else {
                        const err = await r.json();
                        alert('Gagal: ' + (err.error || 'Server error'));
                    }
                },

                handleAvatarUpload(e) {
                    const file = e.target.files[0];
                    if (file) {
                        this.profileForm.avatar = URL.createObjectURL(file);
                    }
                },
                
                showDetail(nisn) {
                    this.selectedSiswa = this.records.find(r => r.nisn === nisn);
                    this.showModalDetail = true;
                },

                filterNilai(nisn, smt) {
                    if (!this.details) return [];
                    return this.details.filter(d => String(d.nisn) === String(nisn) && d.semester == smt);
                },

                calculateSmtAverage(nisn, smt) {
                    const nilai = this.filterNilai(nisn, smt);
                    if (nilai.length === 0) return '0.00';
                    const sum = nilai.reduce((acc, n) => acc + parseFloat(n.nilai || 0), 0);
                    return (sum / nilai.length).toFixed(2);
                },

                prepareEdit(item) {
                    this.editForm.nama = item.nama_siswa;
                    this.editForm.nisn = item.nisn;
                    this.editForm.old_nisn = item.nisn;
                    this.editForm.kelas = item.kelas;
                    const structure = {};
                    [1,2,3,4,5].forEach(s => {
                        const nilaiSmt = (this.details || []).filter(d => String(d.nisn) === String(item.nisn) && d.semester == s);
                        structure[s] = nilaiSmt.length ? nilaiSmt.map(n => ({ mapel: n.mata_pelajaran, nilai: n.nilai })) : [{ mapel: '', nilai: '' }];
                    });
                    this.editForm.semesters = structure;
                    this.showModalEdit = true;
                },

                async saveUpdate() {
                    if(!confirm('Simpan perubahan data rapor?')) return;
                    const r = await fetch('/api/input-nilai-update-full', {
                        method: 'PUT',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '$csrfToken' },
                        body: JSON.stringify({ old_nisn: this.editForm.old_nisn, nisn: this.editForm.nisn, nama_siswa: this.editForm.nama, kelas: this.editForm.kelas, data_semesters: this.editForm.semesters })
                    });
                    if(r.ok) window.location.reload();
                },

                async deleteSiswa(nisn) {
                    if(!confirm('Hapus data siswa ini secara permanen?')) return;
                    await fetch('/api/siswa/delete/' + nisn, { 
                        method: 'DELETE', 
                        headers: { 'X-CSRF-TOKEN': '$csrfToken' } 
                    });
                    window.location.reload();
                },

                // === ALUMNI METHODS ===
                handleDocAlumni(e) { this.formAlumni.dokumen = e.target.files[0]; },
                handleFotoAlumni(e) { this.formAlumni.foto = e.target.files[0]; },
                async openCamera() {
                    this.isCameraOpen = true;
                    try {
                        this.cameraStream = await navigator.mediaDevices.getUserMedia({ video: true });
                        this.\$nextTick(() => {
                            if(this.\$refs.videoElement) this.\$refs.videoElement.srcObject = this.cameraStream;
                        });
                    } catch(e) { alert("Webcam gagal diakses atau tidak ada izin"); this.isCameraOpen = false; }
                },
                captureProfile() {
                    const canvas = document.createElement('canvas');
                    const video = this.\$refs.videoElement;
                    canvas.width = video.videoWidth; canvas.height = video.videoHeight;
                    canvas.getContext('2d').drawImage(video, 0, 0);
                    this.formAlumni.foto_base64 = canvas.toDataURL('image/jpeg', 0.8);
                    this.closeCamera();
                },
                closeCamera() {
                    if (this.cameraStream) { this.cameraStream.getTracks().forEach(t => t.stop()); }
                    this.isCameraOpen = false; this.cameraStream = null;
                },
                async submitAlumni() {
                    if(!this.formAlumni.nama_lengkap) return alert('Nama Alumni wajib diisi');
                    const fd = new FormData();
                    Object.keys(this.formAlumni).forEach(k => {
                        if(this.formAlumni[k]) fd.append(k, this.formAlumni[k]);
                    });
                    const r = await fetch('/api/alumni/store', { method: 'POST', headers: { 'X-CSRF-TOKEN': '$csrfToken' }, body: fd });
                    if(r.ok) { alert('Data Alumni berhasil disimpan'); window.location.reload(); }
                    else { alert('Gagal menyimpan. Pastikan tipe dan ukuran file sesuai.'); }
                },
                async hapusAlumni(id) {
                    if(!confirm('Hapus rujukan alumni ini?')) return;
                    await fetch('/api/alumni/delete/'+id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': '$csrfToken' } });
                    window.location.reload();
                },

                addRow(s) { this.semesters[s].push({ mapel: '', nilai: '' }); },
                removeRow(s, i) { if(this.semesters[s].length > 1) this.semesters[s].splice(i, 1); },
                
                async submitFullRapor() {
                    const r = await fetch('/api/input-nilai-full-manual', { 
                        method: 'POST', 
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '$csrfToken' }, 
                        body: JSON.stringify({ nama_siswa: this.form.nama_siswa, nisn: this.form.nisn, kelas: this.form.kelas, data_semesters: this.semesters })
                    });
                    if(r.ok) window.location.href = '/guru/dashboard';
                },
                
                async submitSnbp() {
                    if (!this.form.ptn_1 || !this.form.prodi_1) {
                        return alert('Pilihan 1 (Kampus & Prodi) wajib diisi.');
                    }
                    const r = await fetch('/api/snbp/submit', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': this.csrfToken },
                        body: JSON.stringify({
                            ptn_1: this.form.ptn_1, prodi_1: this.form.prodi_1,
                            ptn_2: this.form.ptn_2, prodi_2: this.form.prodi_2
                        })
                    });
                    if (r.ok) {
                        alert('Aspirasi PTN berhasil disimpan.');
                        window.location.reload();
                    } else {
                        alert('Gagal menyimpan aspirasi.');
                    }
                },
                
                async sendAiMessage() {
                    const txt = this.aiChatInput.trim() || 'Tolong beri saya saran mengenai peluang SNBP saya.';
                    this.messages.push({ role: 'user', text: txt });
                    this.aiChatInput = '';
                    this.messages.push({ role: 'ai', text: 'Sedang memikirkan...' });

                    try {
                        const response = await fetch('/api/ai/consult', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': '$csrfToken' },
                            body: JSON.stringify({ message: txt, history: this.messages.slice(0, -2) })
                        });
                        const data = await response.json();
                        
                        this.messages = this.messages.filter(m => m.text !== 'Sedang memikirkan...');
                        if (data.error) {
                            this.messages.push({ role: 'ai', text: 'Terdapat Kesalahan: ' + data.error });
                        } else {
                            this.messages.push({ role: 'ai', text: data.analisis_ai });
                        }
                        if (this.auth.user && this.auth.user.id) {
                            localStorage.setItem('ai_messages_' + this.auth.user.id, JSON.stringify(this.messages));
                        }
                    } catch(err) {
                        this.messages = this.messages.filter(m => m.text !== 'Sedang memikirkan...');
                        this.messages.push({ role: 'ai', text: 'Sistem error jaringan.' });
                    }
                },

                // === LOLOS PTN METHODS ===
                handleFile(e) {
                    const file = e.target.files[0];
                    if (file) {
                        this.formLolos.file = file;
                        if (file.type.startsWith('image/')) {
                            this.previewUrl = URL.createObjectURL(file);
                        } else {
                            this.previewUrl = null;
                        }
                    }
                },
                async submitLolos() {
                    if (!this.formLolos.universitas || !this.formLolos.prodi) {
                        return alert('Mohon isi Universitas dan Program Studi');
                    }
                    const fd = new FormData();
                    fd.append('nama_siswa', this.formLolos.nama_siswa);
                    fd.append('nisn', this.formLolos.nisn);
                    fd.append('kelas', this.formLolos.kelas);
                    fd.append('universitas', this.formLolos.universitas);
                    fd.append('prodi', this.formLolos.prodi);
                    if (this.formLolos.file) fd.append('bukti_lulus', this.formLolos.file);

                    const r = await fetch('/api/lolos-ptn/submit', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': this.csrfToken },
                        body: fd
                    });
                    if (r.ok) {
                        alert('Selamat! Data kelulusan Anda berhasil disimpan.');
                        // Reset form agar bisa input lagi
                        this.formLolos.universitas = '';
                        this.formLolos.prodi = '';
                        this.formLolos.file = null;
                        this.previewUrl = null;
                        if (this.acceptance) this.acceptance.bukti_lulus = null;
                        if (this.\$refs.fileInput) this.\$refs.fileInput.value = '';
                    } else {
                        alert('Gagal menyimpan data.');
                    }
                },
                viewBukti(item) {
                    this.selectedAcceptance = item;
                    this.showModalBukti = true;
                },
                async deleteAcceptance(id) {
                    if (!confirm('Apakah Anda yakin ingin menghapus data kelulusan ini?')) return;
                    const r = await fetch('/api/lolos-ptn/delete/' + id, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': this.csrfToken }
                    });
                    if (r.ok) {
                        alert('Data berhasil dihapus.');
                        window.location.reload();
                    } else {
                        alert('Gagal menghapus data.');
                    }
                },

                triggerBulkUpload() {
                    this.\$refs.bulkFileInput.click();
                },

                async handleBulkUpload(e) {
                    const file = e.target.files[0];
                    if (!file) return;

                    if (!confirm('Impor data dari file ' + file.name + '? Ini akan menambah data nilai ke sistem.')) return;

                    try {
                        const dataBuffer = await file.arrayBuffer();
                        const workbook = XLSX.read(dataBuffer);
                        const firstSheet = workbook.SheetNames[0];
                        // Convert to JSON objects with headers as keys for flexible mapping
                        const jsonData = XLSX.utils.sheet_to_json(workbook.Sheets[firstSheet]);

                        if (jsonData.length === 0) {
                            alert('File kosong atau tidak terbaca.');
                            return;
                        }

                        const r = await fetch('/api/input-nilai-bulk', {
                            method: 'POST',
                            headers: { 
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({ data: jsonData })
                        });
                        const res = await r.json();
                        if (r.ok) {
                            alert('Berhasil mengimpor ' + res.count + ' data nilai.');
                            window.location.href = '/guru/dashboard';
                        } else {
                            alert('Gagal: ' + (res.message || 'Error saat mengimpor file.'));
                        }
                    } catch (err) {
                        console.error(err);
                        alert('Terjadi kesalahan saat memproses file: ' + err.message);
                    } finally {
                        e.target.value = '';
                    }
                },



                // === PTN INFO METHODS ===
                handleSearch() {
                    const params = new URLSearchParams();
                    if (this.ptnSearch) params.set('search', this.ptnSearch);
                    window.location.href = '/ptn?' + params.toString();
                },
                filterByProvince(prov) {
                    const params = new URLSearchParams(window.location.search);
                    if (prov !== 'all') params.set('province', prov);
                    else params.delete('province');
                    window.location.href = '/ptn?' + params.toString();
                },
                filterByType(type) {
                    const params = new URLSearchParams(window.location.search);
                    if (type !== 'all') params.set('type', type);
                    else params.delete('type');
                    window.location.href = '/ptn?' + params.toString();
                },
                resetFilters() {
                    window.location.href = '/ptn';
                },

                // === CALENDAR METHODS ===
                prevMonth() {
                    this.currentDate = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() - 1, 1);
                },
                nextMonth() {
                    this.currentDate = new Date(this.currentDate.getFullYear(), this.currentDate.getMonth() + 1, 1);
                },
                getEventsForDate(date) {
                    if (!this.events) return [];
                    const dStr = date.toDateString();
                    return this.events.filter(e => new Date(e.start_date).toDateString() === dStr);
                },
                selectCalendarDate(date) {
                    const localDate = new Date(date);
                    localDate.setHours(8, 0, 0, 0);
                    this.calendarForm = { title: '', description: '', start_date: localDate.toISOString().slice(0, 16), end_date: '', type: 'event', color: '#6366f1', reminder_at: '' };
                    this.isEditingCalendar = false;
                    this.showCalendarModal = true;
                },
                editCalendarEvent(event) {
                    this.calendarForm = {
                        id: event.id, title: event.title, description: event.description,
                        start_date: event.start_date.slice(0, 16).replace(' ', 'T'),
                        end_date: event.end_date ? event.end_date.slice(0, 16).replace(' ', 'T') : '',
                        type: event.type, color: event.color,
                        reminder_at: event.reminder_at ? event.reminder_at.slice(0, 16).replace(' ', 'T') : ''
                    };
                    this.isEditingCalendar = true;
                    this.showCalendarModal = true;
                },
                async saveCalendarEvent() {
                    const url = this.isEditingCalendar ? `/api/kalender/update/\${this.calendarForm.id}` : '/api/kalender/store';
                    const r = await fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '$csrfToken' },
                        body: JSON.stringify(this.calendarForm)
                    });
                    if (r.ok) window.location.reload();
                    else alert('Gagal menyimpan agenda.');
                },
                async deleteCalendarEvent(id) {
                    if (!confirm('Hapus agenda ini?')) return;
                    const r = await fetch(`/api/kalender/delete/\${id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': '$csrfToken' } });
                    if (r.ok) window.location.reload();
                },
                showEventDetail(event) {
                    this.selectedCalendarEvent = event;
                },
                formatDateRange(start, end) {
                    const s = new Date(start);
                    const dateStr = s.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
                    const timeStr = s.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                    if (!end) return `\${dateStr} • \${timeStr}`;
                    const e = new Date(end);
                    return `\${dateStr} • \${timeStr} - \${e.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })}`;
                },
                formatTime(dt) {
                    return new Date(dt).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                },

                // === ROLE SELECTION METHODS ===
                async submitRole() {
                    this.roleSelection.isLoading = true;
                    this.roleSelection.error = null;
                    
                    try {
                        const response = await fetch('/api/select-role', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                role: this.roleSelection.role,
                                nisn_nip: this.roleSelection.nisn_nip
                            })
                        });
                        
                        const data = await response.json();
                        
                        if (response.ok) {
                            window.location.href = data.redirect;
                        } else {
                            this.roleSelection.error = data.message || 'Terjadi kesalahan. Pastikan NISN/NIP belum terdaftar.';
                            if (data.errors && data.errors.nisn_nip) {
                                this.roleSelection.error = data.errors.nisn_nip[0];
                            }
                        }
                    } catch (err) {
                        this.roleSelection.error = 'Gagal menghubungi server.';
                    } finally {
                        this.roleSelection.isLoading = false;
                    }
                }
            }
        }).mount('#app');
    </script>
</body>
</html>
HTML);
    }
}

// --- Auth Routes ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLinkEmail'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

    // Google Auth
    Route::get('/auth/google', [App\Http\Controllers\GoogleAuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [App\Http\Controllers\GoogleAuthController::class, 'handleGoogleCallback']);
});

Route::middleware(['auth'])->group(function() {
    Route::get('/select-role', [App\Http\Controllers\GoogleAuthController::class, 'showSelectRole'])->name('select-role');
    Route::post('/api/select-role', [App\Http\Controllers\GoogleAuthController::class, 'updateRole']);
});

Route::get('/', function() {
    if (Auth::check()) {
        return Auth::user()->role === 'Siswa' ? redirect('/siswa/dashboard') : redirect('/guru/dashboard');
    }
    return redirect('/login');
});
Route::get('/logout-manual', [AuthController::class, 'logout']);

// --- Protected Group ---
Route::middleware(['auth'])->group(function () {
    // API & CRUD
    Route::post('/api/profile/update', [AuthController::class, 'updateProfile']);
    Route::delete('/api/profile/delete', [AuthController::class, 'deleteAccount']);
    Route::post('/api/input-nilai-full-manual', [AcademicController::class, 'storeFullManual']);
    Route::post('/api/input-nilai-bulk', [AcademicController::class, 'storeBulk']);
    Route::put('/api/input-nilai-update-full', [AcademicController::class, 'updateFullRapor']);
    Route::delete('/api/siswa/delete/{nisn}', [AcademicController::class, 'deleteSiswa']);

    // GURU
    Route::get('/guru/dashboard', [AcademicController::class, 'index'])->name('guru.dashboard');
    Route::get('/export-ranking', [AcademicController::class, 'exportRanking'])->name('export.ranking');
    Route::get('/nilai', fn() => antigravity('Guru/ManageGrades'));
    Route::get('/guru/alumni', [App\Http\Controllers\AlumniController::class, 'indexGuru']);
    Route::post('/api/alumni/store', [App\Http\Controllers\AlumniController::class, 'store']);
    Route::delete('/api/alumni/delete/{id}', [App\Http\Controllers\AlumniController::class, 'delete']);
    
    // SISWA
    Route::get('/siswa/dashboard', [AcademicController::class, 'indexSiswa'])->name('siswa.dashboard');
    
    Route::get('/siswa/konsultasi', function() {
        if (Auth::user()->role !== 'Siswa') return redirect('/guru/dashboard');
        return antigravity('Siswa/AiConsultation');
    });
    
    Route::get('/siswa/alumni', [App\Http\Controllers\AlumniController::class, 'indexSiswa']);

    Route::get('/siswa/aspirasi', [SnbpController::class, 'showAspirasi']);
    Route::get('/guru/aspirasi', [SnbpController::class, 'showMonitoring']);

    Route::post('/api/snbp/submit', [SnbpController::class, 'store']);
    Route::post('/api/ai/consult', [AiConsultationController::class, 'consult']);

    // LOLOS PTN
    Route::get('/siswa/lolos-ptn', [PtnAcceptanceController::class, 'indexSiswa']);
    Route::post('/api/lolos-ptn/submit', [PtnAcceptanceController::class, 'storeSiswa']);
    Route::get('/guru/lolos-ptn', [PtnAcceptanceController::class, 'indexGuru']);
    Route::get('/export-lolos-ptn', [PtnAcceptanceController::class, 'exportSpreadsheet']);
    Route::delete('/api/lolos-ptn/delete/{id}', [PtnAcceptanceController::class, 'destroy']);

    // PTN INFORMATION
    Route::get('/ptn', [PtnInformationController::class, 'index'])->name('ptn.index');
    Route::get('/ptn/{slug}', [PtnInformationController::class, 'show'])->name('ptn.show');

    // ACADEMIC CALENDAR
    Route::get('/kalender', [App\Http\Controllers\AcademicCalendarController::class, 'index']);
    Route::post('/api/kalender/store', [App\Http\Controllers\AcademicCalendarController::class, 'store']);
    Route::post('/api/kalender/update/{id}', [App\Http\Controllers\AcademicCalendarController::class, 'update']);
    Route::delete('/api/kalender/delete/{id}', [App\Http\Controllers\AcademicCalendarController::class, 'destroy']);
});

