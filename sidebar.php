<aside class="w-full md:w-64 bg-[#F0F0F0] p-4 md:p-6 flex flex-col md:gap-8 h-auto md:min-h-screen border-b-[6px] md:border-b-0 md:border-r-[6px] border-black flex-shrink-0 z-50">
    
    <div class="flex flex-row md:flex-col justify-between items-center md:items-stretch w-full gap-4">
        
        <div class="relative group w-full max-w-[210px] md:max-w-none">
            <div class="absolute inset-0 bg-black translate-x-1 translate-y-1 group-hover:translate-x-2 group-hover:translate-y-2 transition-transform"></div>
            <div class="relative bg-[#A3E635] border-4 border-black p-2 md:p-3 flex items-center gap-2 md:gap-3">
                <svg viewBox="0 0 512 512" class="w-8 h-8 md:w-10 md:h-10 flex-shrink-0" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <rect x="40" y="40" width="450" height="450" rx="64" fill="#111111"/>
                    <rect x="18" y="18" width="450" height="450" rx="64" fill="#A3E635" stroke="#111111" stroke-width="26"/>
                    <circle cx="378" cy="88" r="34" fill="#FF6B6B" stroke="#111111" stroke-width="10"/>
                    <text x="243" y="345" font-family="Poppins, Arial, sans-serif" font-weight="700" font-size="290" text-anchor="middle" fill="#111111">V</text>
                </svg>
                <span class="archivo text-lg md:text-2xl font-black italic uppercase tracking-tighter block leading-none">VibeStream</span>
            </div>
        </div>

        <div class="block md:hidden text-right flex-shrink-0">
            <p class="text-[9px] font-black uppercase tracking-[0.2em] text-gray-500">Vibe Player</p>
            <p class="text-[10px] font-bold text-[#4ADE80] bg-black px-2 py-0.5 border-2 border-black inline-flex items-center gap-1.5 uppercase tracking-tighter mt-1 shadow-[2px_2px_0px_0px_rgba(163,230,53,1)]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#4ADE80] animate-pulse"></span> Mobile Mode
            </p>
        </div>

    </div>

    <nav class="flex flex-row md:flex-col gap-2 md:gap-4 w-full mt-4 md:mt-0">
        <p class="hidden md:block text-[10px] font-black uppercase tracking-[0.3em] text-gray-500 mb-2 ml-1">Menu Utama</p>
        
        <button id="nav-search" onclick="handleNavClick('search')" 
           class="nav-link active flex-1 md:flex-none flex items-center justify-center md:justify-start gap-2 md:gap-3 bg-white border-4 border-black p-2.5 md:p-4 font-black uppercase text-xs md:text-sm shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] md:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] hover:bg-[#4ADE80] hover:-translate-y-0.5 md:hover:-translate-y-1 hover:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] md:hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] active:shadow-none active:translate-y-1 transition-all text-left">
           <span class="text-lg md:text-xl">🏠</span> <span class="hidden sm:inline md:inline">Beranda</span>
        </button>

        <button id="nav-trending" onclick="handleNavClick('trending')" 
           class="nav-link flex-1 md:flex-none flex items-center justify-center md:justify-start gap-2 md:gap-3 bg-white border-4 border-black p-2.5 md:p-4 font-black uppercase text-xs md:text-sm shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] md:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] hover:bg-[#FACC15] hover:-translate-y-0.5 md:hover:-translate-y-1 hover:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] md:hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] active:shadow-none active:translate-y-1 transition-all text-left">
           <span class="text-lg md:text-xl">🔥</span> <span class="hidden sm:inline md:inline">Trending</span>
        </button>

        <button id="nav-koleksi" onclick="handleNavClick('koleksi')" 
           class="nav-link flex-1 md:flex-none flex items-center justify-center md:justify-start gap-2 md:gap-3 bg-white border-4 border-black p-2.5 md:p-4 font-black uppercase text-xs md:text-sm shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] md:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] hover:bg-[#FF6B6B] hover:-translate-y-0.5 md:hover:-translate-y-1 hover:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] md:hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] active:shadow-none active:translate-y-1 transition-all text-left">
           <span class="text-lg md:text-xl">📂</span> <span class="hidden sm:inline md:inline">Koleksi</span>
        </button>

        <button id="installAppBtn" onclick="handleInstallClick()"
           class="hidden nav-link flex-1 md:flex-none flex items-center justify-center md:justify-start gap-2 md:gap-3 bg-[#FACC15] border-4 border-black p-2.5 md:p-4 font-black uppercase text-xs md:text-sm shadow-[3px_3px_0px_0px_rgba(0,0,0,1)] md:shadow-[4px_4px_0px_0px_rgba(0,0,0,1)] hover:-translate-y-0.5 md:hover:-translate-y-1 hover:shadow-[5px_5px_0px_0px_rgba(0,0,0,1)] md:hover:shadow-[8px_8px_0px_0px_rgba(0,0,0,1)] active:shadow-none active:translate-y-1 transition-all text-left">
           <span class="text-lg md:text-xl">📲</span> <span class="hidden sm:inline md:inline">Install App</span>
        </button>
    </nav>

    <div class="hidden md:block mt-auto">
        <div class="bg-black text-white p-4 border-4 border-black shadow-[4px_4px_0px_0px_rgba(255,255,255,1)]">
            <p class="text-[9px] font-black uppercase">Playing From</p>
            <p class="text-xs font-bold truncate text-[#4ADE80]">Local Storage Mode</p>
        </div>
    </div>
</aside>

<style>
    /* Styling khusus Neubrutalism untuk tombol navigasi yang sedang Aktif */
    .nav-link.active {
        background-color: #000 !important;
        color: #fff !important;
        transform: translate(3px, 3px) !important;
        box-shadow: none !important;
    }
    @media (min-width: 768px) {
        .nav-link.active {
            transform: translate(4px, 4px) !important;
        }
    }
</style>

<script>
    /**
     * Mengatur perpindahan halaman secara internal SPA dan merubah state tombol menu aktif
     */
    function handleNavClick(targetView) {
        // 1. Panggil fungsi inti penukaran view konten di beranda.php (mode SPA)
        if (typeof switchView === 'function') {
            switchView(targetView);
        } else {
            // Fallback: sedang berada di halaman berdiri sendiri (koleksi.php/trending.php),
            // arahkan langsung ke aplikasi utama supaya navigasi tetap berfungsi.
            window.location.href = 'beranda.php?view=' + targetView;
            return;
        }

        // 2. Bersihkan semua class 'active' dari semua tombol navigasi
        document.querySelectorAll('.nav-link').forEach(btn => {
            btn.classList.remove('active');
        });

        // 3. Tambahkan class 'active' ke tombol yang baru saja diklik
        const activeButton = document.getElementById('nav-' + targetView);
        if (activeButton) {
            activeButton.classList.add('active');
        }
    }

    // Menangani sinkronisasi tombol jika halaman di-reload langsung dengan parameter URL tertentu
    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);
        const currentViewParam = urlParams.get('view') || 'search';
        
        document.querySelectorAll('.nav-link').forEach(btn => btn.classList.remove('active'));
        
        let activeId = 'nav-search';
        if (currentViewParam === 'trending') activeId = 'nav-trending';
        if (currentViewParam === 'koleksi') activeId = 'nav-koleksi';
        
        const currentActive = document.getElementById(activeId);
        if (currentActive) currentActive.classList.add('active');
    });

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

    // Chrome/Edge/Android akan memicu event ini kalau aplikasi memenuhi syarat untuk di-install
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
            // Safari/iOS & browser lain tidak mendukung prompt otomatis -> kasih instruksi manual
            const pesan = '📲 Buka menu Share/Browser (⋮ atau ⬆️) lalu pilih "Add to Home Screen" / "Install App" untuk memasang aplikasi ini.';
            if (typeof showToast === 'function') {
                showToast(pesan);
            } else {
                alert(pesan);
            }
        }
    }

    window.addEventListener('appinstalled', () => {
        if (installAppBtn) installAppBtn.classList.add('hidden');
        if (typeof showToast === 'function') showToast('✅ VibeStream berhasil di-install!');
    });
</script>