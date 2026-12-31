import Alpine from 'alpinejs';
import Swal from 'sweetalert2';
import QRCode from 'qrcode';
import {
    createIcons,
    Activity,
    AlertTriangle,
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    ArrowUpRight,
    Award,
    BarChart3,
    Bell,
    BookOpen,
    BookOpenCheck,
    Briefcase,
    Building2,
    Calculator,
    Calendar,
    Check,
    CheckCircle2,
    CheckSquare,
    ChevronDown,
    ChevronLeft,
    ChevronRight,
    Clock,
    Coins,
    Compass,
    Copy,
    CreditCard,
    Download,
    Edit3,
    ExternalLink,
    Eye,
    FileBarChart2,
    FileQuestion,
    FileText,
    Filter,
    Flag,
    Flame,
    Gift,
    Globe,
    GraduationCap,
    HelpCircle,
    Highlighter,
    Info,
    KeyRound,
    Landmark,
    Languages,
    LayoutDashboard,
    Layers,
    Lock,
    LockKeyhole,
    LogOut,
    Mail,
    MailCheck,
    Map,
    MapPin,
    Maximize2,
    Megaphone,
    Menu,
    MessageCircle,
    Minimize2,
    Moon,
    Package,
    Phone,
    Play,
    PlayCircle,
    Plus,
    QrCode,
    RefreshCw,
    RotateCcw,
    Scale,
    Search,
    Send,
    Share2,
    Shield,
    ShieldAlert,
    ShieldCheck,
    SlidersHorizontal,
    Smartphone,
    Sparkles,
    Star,
    Strikethrough,
    Sun,
    Target,
    Trash2,
    TrendingUp,
    Trophy,
    Unlock,
    UserCheck,
    UserPlus,
    Users,
    Wallet,
    X,
    Zap,
} from 'lucide';

window.Alpine = Alpine;
window.Swal = Swal;

window.JebolinQr = {
    async renderDataUrl(text, options = {}) {
        if (!text) return '';
        try {
            return await QRCode.toDataURL(String(text), {
                width: options.width || 240,
                margin: options.margin ?? 2,
                color: {
                    dark: options.dark || '#0B1F42',
                    light: options.light || '#FFFFFF',
                },
                errorCorrectionLevel: 'M',
            });
        } catch (err) {
            return '';
        }
    },
};

window.JebolinModal = {
    toastSukses(pesan) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: pesan,
            showConfirmButton: false,
            timer: 3800,
            timerProgressBar: true,
        });
    },
    toastGalat(pesan) {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'error',
            title: pesan,
            showConfirmButton: false,
            timer: 4600,
            timerProgressBar: true,
        });
    },
    konfirmasiKeluar(formId) {
        Swal.fire({
            icon: 'question',
            title: 'Keluar dari akun?',
            text: 'Sesi aktif Anda akan ditutup dengan aman. Anda bisa masuk kembali kapan saja.',
            showCancelButton: true,
            confirmButtonText: 'Ya, Keluar',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#0B1F42',
            cancelButtonColor: '#64748B',
            reverseButtons: true,
        }).then((hasil) => {
            if (hasil.isConfirmed) {
                const form = document.getElementById(formId);
                if (form) form.submit();
            }
        });
    },
    konfirmasiMulaiUjian(formEl, { judul, durasi, biayaLabel, isGratis }) {
        const warnaBiaya = isGratis ? '#1D4ED8' : '#C27803';
        const safeJudul = String(judul || 'Tryout CAT').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const safeDurasi = String(durasi || 15).replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const safeBiaya = String(biayaLabel || 'Gratis').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        Swal.fire({
            icon: 'info',
            title: 'Siap masuk ruang ujian?',
            html: `
                <div style="text-align:left; font-size:0.86rem; color:#334155;">
                    <div style="padding:10px 12px; border-radius:12px; background:#F8F7F4; border:1px solid #E6E1D6; margin-bottom:12px;">
                        <strong style="color:#0B1F42;">${safeJudul}</strong><br>
                        <span>Durasi ${safeDurasi} menit · <strong style="color:${warnaBiaya};">${safeBiaya}</strong></span>
                    </div>
                    <ul style="margin:0; padding-left:18px; line-height:1.65;">
                        <li>Ujian berjalan dalam <strong>mode layar penuh terkunci</strong>.</li>
                        <li>Pindah tab atau keluar fullscreen tercatat sebagai pelanggaran (maks. 3×).</li>
                        <li>Tidak dapat berhenti sebelum waktu habis atau dikumpulkan.</li>
                    </ul>
                </div>
            `,
            showCancelButton: true,
            confirmButtonText: 'Mulai Sekarang',
            cancelButtonText: 'Nanti Dulu',
            confirmButtonColor: warnaBiaya,
            cancelButtonColor: '#64748B',
            reverseButtons: true,
        }).then((hasil) => {
            if (hasil.isConfirmed && formEl) formEl.submit();
        });
    },
    konfirmasiRombak(formEl, jumlahSoal) {
        const jumlah = Math.min(15, Number(jumlahSoal || 0));
        Swal.fire({
            icon: 'warning',
            title: 'Mulai latihan perbaikan?',
            text: `Anda akan mengulang ${jumlah} soal yang belum dikuasai dalam sesi perbaikan gratis.`,
            showCancelButton: true,
            confirmButtonText: 'Mulai Perbaikan Gratis',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#C27803',
            cancelButtonColor: '#64748B',
            reverseButtons: true,
        }).then((hasil) => {
            if (hasil.isConfirmed && formEl) formEl.submit();
        });
    },
    konfirmasiUbahStatusAkun(formEl, nama, akanAktif) {
        const aksi = akanAktif ? 'mengaktifkan kembali' : 'menonaktifkan sementara';
        Swal.fire({
            icon: akanAktif ? 'question' : 'warning',
            title: akanAktif ? 'Aktifkan akun?' : 'Nonaktifkan akun?',
            text: `Anda akan ${aksi} akun ${nama}. Perubahan ini langsung tercatat pada log aktivitas.`,
            showCancelButton: true,
            confirmButtonText: akanAktif ? 'Ya, Aktifkan' : 'Ya, Nonaktifkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: akanAktif ? '#15803D' : '#DC2626',
            cancelButtonColor: '#64748B',
            reverseButtons: true,
        }).then((hasil) => {
            if (hasil.isConfirmed && formEl) formEl.submit();
        });
    },
};

window.toggleTemaJebolin = () => {
    const html = document.documentElement;
    const sekarangDark = html.classList.contains('dark');
    if (sekarangDark) {
        html.classList.remove('dark');
        localStorage.setItem('jebolin_tema', 'light');
    } else {
        html.classList.add('dark');
        localStorage.setItem('jebolin_tema', 'dark');
    }
    window.dispatchEvent(new CustomEvent('jebolin-tema-berubah', { detail: { dark: !sekarangDark } }));
};

window.renderLucideIcons = () => {
    createIcons({
        icons: {
            Activity,
            AlertTriangle,
            ArrowDown,
            ArrowLeft,
            ArrowRight,
            ArrowUpRight,
            Award,
            BarChart3,
            Bell,
            BookOpen,
            BookOpenCheck,
            Briefcase,
            Building2,
            Calculator,
            Calendar,
            Check,
            CheckCircle2,
            CheckSquare,
            ChevronDown,
            ChevronLeft,
            ChevronRight,
            Clock,
            Coins,
            Compass,
            Copy,
            CreditCard,
            Download,
            Edit3,
            ExternalLink,
            Eye,
            FileBarChart2,
            FileQuestion,
            FileText,
            Filter,
            Flag,
            Flame,
            Gift,
            Globe,
            GraduationCap,
            HelpCircle,
            Highlighter,
            Info,
            KeyRound,
            Landmark,
            Languages,
            LayoutDashboard,
            Layers,
            Lock,
            LockKeyhole,
            LogOut,
            Mail,
            MailCheck,
            Map,
            MapPin,
            Maximize2,
            Megaphone,
            Menu,
            MessageCircle,
            Minimize2,
            Moon,
            Package,
            Phone,
            Play,
            PlayCircle,
            Plus,
            QrCode,
            RefreshCw,
            RotateCcw,
            Scale,
            Search,
            Send,
            Share2,
            Shield,
            ShieldAlert,
            ShieldCheck,
            SlidersHorizontal,
            Smartphone,
            Sparkles,
            Star,
            Strikethrough,
            Sun,
            Target,
            Trash2,
            TrendingUp,
            Trophy,
            Unlock,
            UserCheck,
            UserPlus,
            Users,
            Wallet,
            X,
            Zap,
        },
    });
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
});

Alpine.start();
