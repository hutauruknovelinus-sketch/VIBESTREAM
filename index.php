<?php
/**
 * Index Landing Page - VibeStream (Ultra Neubrutalism Edition)
 * Deskripsi: Halaman awal sebelum masuk ke Dashboard Utama tanpa tombol autentikasi.
 */

session_start();

// Jika user mengakses halaman ini, opsi masuk langsung diarahkan ke beranda
if (isset($_SESSION['user_logged_in']) && $_SESSION['user_logged_in'] === true) {
    header("Location: beranda.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>VibeStream - Dengar Musik Tanpa Batas</title>

    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon-180.png">
    <link rel="manifest" href="assets/site.webmanifest">
    <meta name="theme-color" content="#A3E635">
    <meta name="description" content="VibeStream - Pemutar musik online gratis dengan lirik lagu, koleksi playlist, dan trending musik Indonesia tanpa perlu registrasi.">

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=Public+Sans:wght@700;900&display=swap" rel="stylesheet">
    
    <style type="text/tailwindcss">
        @layer components {
            .brutal-border { @apply border-[4px] md:border-[5px] border-black; }
            .brutal-border-thick { @apply border-[6px] md:border-[8px] border-black; }
            .brutal-shadow { @apply shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] md:shadow-[10px_10px_0px_0px_rgba(0,0,0,1)]; }
            .brutal-shadow-sm { @apply shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] md:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)]; }
            .brutal-card { @apply bg-white brutal-border brutal-shadow transition-all duration-100; }
            .brutal-btn-mega { @apply bg-[#FACC15] text-black brutal-border-thick shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] md:shadow-[12px_12px_0px_0px_rgba(0,0,0,1)] font-black uppercase text-center transition-all hover:-translate-x-1 hover:-translate-y-1 hover:shadow-[10px_10px_0px_0px_rgba(0,0,0,1)] md:hover:shadow-[18px_18px_0px_0px_rgba(0,0,0,1)] active:translate-x-[4px] active:translate-y-[4px] active:shadow-none bg-[#A3E635]; }
        }

        body { 
            font-family: 'Public Sans', sans-serif; 
            background-color: #EBEBEB;
        }
        .archivo { font-family: 'Archivo Black', sans-serif; }
        
        /* Animasi Marquee custom kaku khas seni koran jalanan */
        @keyframes marquee {
            0% { transform: translateX(0%); }
            100% { transform: translateX(-50%); }
        }
        .animate-marquee {
            display: flex;
            width: 200%;
            animation: marquee 25s linear infinite;
        }
    </style>
</head>
<body class="text-black overflow-x-hidden bg-[#EBEBEB] select-none">

    <nav class="flex items-center justify-between px-4 py-4 md:px-12 fixed w-full z-50 bg-[#F0F0F0] border-b-4 border-black">
        <div class="flex items-center gap-2 cursor-pointer group">
            <div class="bg-[#A3E635] text-black py-2 px-3 md:px-4 border-[3px] border-black shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] flex items-center gap-2 transform -rotate-1 group-hover:rotate-1 transition-transform">
                <svg viewBox="0 0 512 512" class="w-6 h-6 md:w-7 md:h-7 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="40" y="40" width="450" height="450" rx="64" fill="#111111"/>
                    <rect x="18" y="18" width="450" height="450" rx="64" fill="#A3E635" stroke="#111111" stroke-width="26"/>
                    <circle cx="378" cy="88" r="34" fill="#FF6B6B" stroke="#111111" stroke-width="10"/>
                    <text x="243" y="345" font-family="Poppins, Arial, sans-serif" font-weight="700" font-size="290" text-anchor="middle" fill="#111111">V</text>
                </svg>
                <span class="archivo text-lg md:text-2xl uppercase tracking-tight italic block leading-none">VIBESTREAM</span>
            </div>
        </div>
        
        <div class="flex space-x-3 md:space-x-6 text-[10px] md:text-xs font-black uppercase tracking-wider">
            <a href="#fitur" class="bg-white border-2 border-black px-3 py-1.5 shadow-[2px_2px_0px_0px_rgba(0,0,0,1)] hover:bg-[#FF6B6B] transition-colors">FITUR APLIKASI</a>
            <a href="beranda.php" class="bg-black text-white border-2 border-black px-3 py-1.5 shadow-[2px_2px_0px_0px_rgba(74,222,128,1)] hover:bg-[#22D3EE] hover:text-black transition-all">LAUNCH PLAYER ➔</a>
        </div>
    </nav>

    <header class="min-h-screen flex flex-col items-center justify-center text-center px-4 pt-28 pb-20 relative overflow-hidden bg-[#FFDEE9]" style="background-image: linear-gradient(45deg, #FFDEE9 0%, #B5FFFC 100%);">
        
        <div class="hidden lg:block absolute top-32 left-12 bg-white brutal-border p-3 brutal-shadow-sm -rotate-6 font-black text-xs uppercase">
            💿 OTR: ACTIVE STREAMING
        </div>
        
        <div class="hidden lg:block absolute bottom-40 right-16 bg-[#22D3EE] brutal-border p-4 brutal-shadow transform rotate-3 font-black text-sm uppercase">
            📻 NO LOGIN REQUIRED!
        </div>

        <div class="inline-block px-4 py-2 mb-8 bg-black text-[#22D3EE] text-[10px] md:text-xs font-black tracking-widest uppercase border-4 border-black shadow-[4px_4px_0px_0px_rgba(255,107,107,1)] transform -rotate-1">
            ⚡ ENGINE GENERATION V1.0 AVAILABLE NOW
        </div>
        
        <h1 class="archivo text-4xl sm:text-7xl md:text-[6.5rem] uppercase italic leading-[0.95] tracking-tighter mb-10 max-w-6xl">
            <span class="bg-white px-5 py-2 border-4 md:border-8 border-black inline-block my-2 brutal-shadow transform -rotate-2">
                REVOLUSI
            </span> 
            <br>
            <span class="bg-[#FF6B6B] text-white px-6 py-2 border-4 md:border-8 border-black inline-block my-2 brutal-shadow transform rotate-1">
                ALUR MUSIK
            </span>
            <br>
            <span class="bg-[#FACC15] text-black px-8 py-2 border-4 md:border-8 border-black inline-block my-2 brutal-shadow transform -rotate-1">
                TANPA LIMIT.
            </span>
        </h1>
        
        <p class="bg-white border-4 border-black p-4 md:p-6 text-black font-black text-xs sm:text-sm md:text-base max-w-2xl mb-12 brutal-shadow leading-relaxed transform rotate-1">
            Selamat datang di pemutar audio masa kini. Akses jutaan musik mancanegara secara instan tanpa perlu registrasi berbelit. Cukup buka, cari, dan putar sekarang juga.
        </p>

        <div class="w-full sm:w-auto px-6 sm:px-0 flex flex-col sm:flex-row gap-4 items-center justify-center">
            <a href="beranda.php" class="brutal-btn-mega inline-block py-5 px-14 text-sm md:text-xl italic tracking-widest">
                MASUK KE APLIKASI PLAYER ➔
            </a>
            <button id="installAppBtn" onclick="handleInstallClick()"
                    class="hidden bg-black text-[#4ADE80] border-4 md:border-[6px] border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] font-black uppercase text-xs md:text-base italic tracking-widest py-5 px-8 hover:bg-[#111827] transition-colors">
                📲 INSTALL APLIKASI
            </button>
        </div>
    </header>

    <div class="w-full bg-black text-white border-y-4 border-black py-4 overflow-hidden flex items-center z-20">
        <div class="animate-marquee whitespace-nowrap flex font-black text-xs md:text-sm tracking-widest uppercase italic">
            <span>✦ VIBESTREAM AUDIO PLAYER ✦ NO COOKIES TRACKING ✦ LOCALSTORAGE INTEGRATION ✦ AJAX SEARCH ENGINE NO REFRESH ✦ HIGH QUALITY SOUND BITRATE ✦ 100% NEUBRUTALISM STYLE LAYOUT ✦&nbsp;</span>
            <span>✦ VIBESTREAM AUDIO PLAYER ✦ NO COOKIES TRACKING ✦ LOCALSTORAGE INTEGRATION ✦ AJAX SEARCH ENGINE NO REFRESH ✦ HIGH QUALITY SOUND BITRATE ✦ 100% NEUBRUTALISM STYLE LAYOUT ✦&nbsp;</span>
        </div>
    </div>

    <section id="fitur" class="py-24 px-4 md:px-12 bg-[#F0F0F0]">
        <div class="max-w-6xl mx-auto">
            
            <div class="text-center mb-20">
                <span class="archivo text-2xl md:text-5xl uppercase italic bg-[#4ADE80] px-6 py-4 border-[4px] border-black shadow-[6px_6px_0px_0px_rgba(0,0,0,1)] inline-block transform -rotate-1">
                    ARSITEKTUR & FITUR UTAMA
                </span>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-10">
                
                <div class="brutal-card p-6 md:p-8 flex flex-col justify-between group hover:bg-[#A78BFA] transition-colors">
                    <div>
                        <div class="bg-black text-white w-14 h-14 border-2 border-black flex items-center justify-center text-2xl font-black mb-6 shadow-[3px_3px_0px_0px_rgba(74,222,128,1)] transform group-hover:rotate-12 transition-transform">
                            🎧
                        </div>
                        <h3 class="archivo text-lg md:text-xl uppercase mb-3 tracking-tight">HIGH RESOLUTION SOUND</h3>
                        <p class="text-xs md:text-sm font-bold opacity-90 leading-relaxed border-t-2 border-black pt-3 mt-2">
                            Aliran pemutar audio menggunakan kanal instrumen jernih demi menjaga telinga Anda mendapatkan detail frekuensi suara terbaik di kelasnya.
                        </p>
                    </div>
                </div>

                <div class="brutal-card p-6 md:p-8 flex flex-col justify-between group hover:bg-[#FF6B6B] transition-colors">
                    <div>
                        <div class="bg-black text-white w-14 h-14 border-2 border-black flex items-center justify-center text-2xl font-black mb-6 shadow-[3px_3px_0px_0px_rgba(250,204,21,1)] transform group-hover:-rotate-12 transition-transform">
                            📂
                        </div>
                        <h3 class="archivo text-lg md:text-xl uppercase mb-3 tracking-tight">INSTANT LIBRARY STORAGE</h3>
                        <p class="text-xs md:text-sm font-bold opacity-90 leading-relaxed border-t-2 border-black pt-3 mt-2">
                            Kelola koleksi pustaka lagu favorit Anda secara bebas berbasis data internal tanpa menguras memori server hosting atau registrasi akun.
                        </p>
                    </div>
                </div>

                <div class="brutal-card p-6 md:p-8 flex flex-col justify-between group hover:bg-[#22D3EE] transition-colors">
                    <div>
                        <div class="bg-black text-white w-14 h-14 border-2 border-black flex items-center justify-center text-2xl font-black mb-6 shadow-[3px_3px_0px_0px_rgba(167,139,250,1)] transform group-hover:scale-110 transition-transform">
                            ⚡
                        </div>
                        <h3 class="archivo text-lg md:text-xl uppercase mb-3 tracking-tight">NON-STOP BACKGROUND SEARCH</h3>
                        <p class="text-xs md:text-sm font-bold opacity-90 leading-relaxed border-t-2 border-black pt-3 mt-2">
                            Berselancar mencari jutaan judul musisi favorit memakai modul background thread AJAX. Daftar lagu berganti instan tanpa mematikan lagu aktif.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <footer class="py-12 px-4 md:px-12 bg-white border-t-4 border-black text-center">
        <div class="max-w-4xl mx-auto">
            <div class="flex flex-wrap justify-center gap-4 sm:gap-6 mb-8 text-[10px] font-black uppercase tracking-wider">
                <a href="#" class="bg-[#F0F0F0] border-2 border-black px-3 py-1 hover:bg-[#FACC15] transition-all">REGULASI HUKUM</a>
                <a href="#" class="bg-[#F0F0F0] border-2 border-black px-3 py-1 hover:bg-[#4ADE80] transition-all">KEBIJAKAN PRIVASI</a>
                <a href="#" class="bg-[#F0F0F0] border-2 border-black px-3 py-1 hover:bg-[#FF6B6B] transition-all">COOKIES ENGINE</a>
            </div>
            
            <div class="bg-black text-white py-3 px-6 inline-block border-2 border-black shadow-[4px_4px_0px_0px_rgba(34,211,238,1)] transform rotate-1">
                <p class="text-[9px] md:text-xs font-black tracking-widest uppercase">
                    &copy; <?php echo date("Y"); ?> VIBESTREAM DIGITAL MEDIA INDONESIA. ALL RIGHTS RESERVED.
                </p>
            </div>
        </div>
    </footer>

</body>
<script>
    // --- PWA: DAFTARKAN SERVICE WORKER SUPAYA APLIKASI BISA DI-INSTALL/DOWNLOAD ---
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('sw.js').catch((err) => console.warn('Gagal mendaftarkan Service Worker:', err));
        });
    }

    function appSudahTerinstall() {
        return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    }

    let deferredInstallPrompt = null;
    const installAppBtn = document.getElementById('installAppBtn');

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        deferredInstallPrompt = e;
        if (installAppBtn && !appSudahTerinstall()) {
            installAppBtn.classList.remove('hidden');
        }
    });

    async function handleInstallClick() {
        if (deferredInstallPrompt) {
            deferredInstallPrompt.prompt();
            await deferredInstallPrompt.userChoice;
            deferredInstallPrompt = null;
            if (installAppBtn) installAppBtn.classList.add('hidden');
        } else {
            alert('📲 Buka menu Share/Browser (⋮ atau ⬆️) lalu pilih "Add to Home Screen" / "Install App" untuk memasang aplikasi ini.');
        }
    }

    window.addEventListener('appinstalled', () => {
        if (installAppBtn) installAppBtn.classList.add('hidden');
    });
</script>
</html>