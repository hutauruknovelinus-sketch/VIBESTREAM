<?php
// --- CONFIGURATION & CACHING MANAGEMENT ---
ini_set('display_errors', 0);
error_reporting(E_ALL);

$apiKey = 'AIzaSyBsd-RAcDUJ5bc8_BtYDBkPp-1aA9jzZVI'; 
$q = $_GET['q'] ?? '';
$view = $_GET['view'] ?? 'search'; // search (beranda), trending, koleksi

define('CACHE_DIR', __DIR__ . '/cache/');
define('CACHE_EXPIRY', 3600);

if (!is_dir(CACHE_DIR)) {
    mkdir(CACHE_DIR, 0755, true);
}

function dapatkanLaguDariYouTube($kataKunci, $keyAPI, $isTrending = false) {
    $songs = [];
    $cache_key = $isTrending ? 'yt_trending_id' : 'yt_' . md5(strtolower(trim($kataKunci ?: 'rekomendasi_utama')));
    $cache_file_path = CACHE_DIR . $cache_key . '.json';

    if (file_exists($cache_file_path) && (time() - filemtime($cache_file_path) < CACHE_EXPIRY)) {
        $cached_res = file_get_contents($cache_file_path);
        if ($cached_res) {
            return json_decode($cached_res, true);
        }
    } 
    
    if ($isTrending) {
        $url = "https://www.googleapis.com/youtube/v3/videos?part=snippet&chart=mostPopular&regionCode=ID&videoCategoryId=10&maxResults=25&key={$keyAPI}";
    } else {
        $queryFinal = empty($kataKunci) ? "Lagu Pop Indonesia Terbaru Hits 2026" : $kataKunci;
        $url = "https://www.googleapis.com/youtube/v3/search?part=snippet&q=".urlencode($queryFinal)."&maxResults=25&type=video&videoCategoryId=10&key={$keyAPI}";
    }

    $res = @file_get_contents($url);
    
    if($res){
        $data = json_decode($res, true);
        if(isset($data['items'])){
            foreach($data['items'] as $v){
                $videoId = $isTrending ? ($v['id'] ?? '') : ($v['id']['videoId'] ?? '');
                if (!empty($videoId)) {
                    $songs[] = [
                        'title'  => $v['snippet']['title'],
                        'artist' => $v['snippet']['channelTitle'],
                        'id'     => $videoId,
                        'cover'  => $v['snippet']['thumbnails']['high']['url'] ?? $v['snippet']['thumbnails']['default']['url']
                    ];
                }
            }
            if (!empty($songs)) {
                file_put_contents($cache_file_path, json_encode($songs));
            }
        }
    }
    return $songs;
}

// --- BIKIN "SIGNATURE" UNIK DARI JUDUL LAGU: dipakai supaya reupload/video lirik dari lagu YANG SAMA
//     (beda channel, beda embel-embel seperti "KARAOKE", "MIX LIRIK", "RNB VERSION") dianggap 1 lagu saja ---
function bikinSignatureLagu($str) {
    $s = strtolower($str ?? '');
    $s = preg_replace('/\(.*?\)|\[.*?\]|\{.*?\}/', ' ', $s); // buang isi dalam kurung/bracket
    $noise = ['official','music','video','audio','lyric','lyrics','lirik','lagu','karaoke','cover',
        'mix','version','ver','remix','acoustic','instrumental','viral','terbaru','full','album',
        'ost','soundtrack','hq','hd','mv','4k','musik','dj','slow','bass','boosted','live','concert','tiktok'];
    foreach ($noise as $w) {
        $s = preg_replace('/\b' . preg_quote($w, '/') . '\b/', ' ', $s);
    }
    $s = preg_replace('/[^a-z0-9\s]/', ' ', $s);
    $words = array_filter(explode(' ', $s), function($w) { return strlen($w) > 1; });
    $words = array_unique($words);
    sort($words);
    return implode('', $words);
}

// --- Ambil hasil pencarian YouTube dengan cache, supaya query artis yang sama tidak boros kuota API ---
function ambilDataYoutubeUntukRekomendasi($queryStr, $apiKeyLocal) {
    $cacheFile = CACHE_DIR . 'rel_' . md5(strtolower(trim($queryStr))) . '.json';
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < CACHE_EXPIRY)) {
        $cached = json_decode(file_get_contents($cacheFile), true);
        if (is_array($cached)) return $cached;
    }
    $url = "https://www.googleapis.com/youtube/v3/search?part=snippet&q=".urlencode($queryStr)."&type=video&maxResults=25&videoCategoryId=10&key={$apiKeyLocal}";
    $res = @file_get_contents($url);
    if (!$res) {
        if (file_exists($cacheFile)) {
            $cached = json_decode(file_get_contents($cacheFile), true);
            if (is_array($cached)) return $cached;
        }
        return [];
    }
    $data = json_decode($res, true);
    $items = $data['items'] ?? [];
    if (!empty($items)) file_put_contents($cacheFile, json_encode($items));
    return $items;
}

// --- ENDPOINT REKOMENDASI LAGU SEJENIS ---
if (isset($_GET['ajax_related'])) {
    header('Content-Type: application/json');
    $artistName = $_GET['artist'] ?? '';
    $trackTitle = $_GET['title'] ?? '';
    $currentVideoId = $_GET['current_id'] ?? '';
    $relatedSongs = [];

    $cleanArtist = trim(preg_replace('/(- Topic|VEVO)/i', '', $artistName));
    $cleanTitle = trim(preg_replace('/^' . preg_quote($cleanArtist, '/') . '\s*[\-\|]\s*/i', '', $trackTitle));

    // PENTING: query TIDAK memasukkan judul lagu yang sedang diputar, supaya YouTube tidak hanya
    // mengembalikan reupload/video lirik dari lagu yang sama persis (itu penyebab utama "itu-itu lagi").
    $queryUtama = (!empty($cleanArtist) && strlen($cleanArtist) >= 2)
        ? $cleanArtist . " full album lagu pilihan"
        : "Rekomendasi Lagu Indonesia Populer";

    // Gabungkan dengan pool lagu pop/indie umum sebagai cadangan variasi supaya daftar rekomendasi tetap kaya
    $itemsGabungan = array_merge(
        ambilDataYoutubeUntukRekomendasi($queryUtama, $apiKey),
        ambilDataYoutubeUntukRekomendasi("Mix Lagu Pop Indie Indonesia Enak Didengar", $apiKey)
    );

    $seedSignature = bikinSignatureLagu($cleanArtist . ' ' . $cleanTitle);
    $seenSignatures = [$seedSignature => true];

    foreach ($itemsGabungan as $v) {
        if (!isset($v['id']['videoId'])) continue;
        $itemVideoId = $v['id']['videoId'];
        $itemTitle = $v['snippet']['title'];

        if ($itemVideoId === $currentVideoId) continue;

        // Lewati kalau signature-nya sama dengan lagu yang sedang diputar ATAU sudah pernah masuk daftar
        // (ini yang mencegah "Bahagia Lagi (Lirik)", "Bahagia Lagi (Karaoke)", dst dianggap rekomendasi berbeda)
        $itemSignature = bikinSignatureLagu($itemTitle);
        if (isset($seenSignatures[$itemSignature])) continue;
        $seenSignatures[$itemSignature] = true;

        $relatedSongs[] = [
            'title'  => $itemTitle,
            'artist' => $v['snippet']['channelTitle'],
            'id'     => $itemVideoId,
            'cover'  => $v['snippet']['thumbnails']['high']['url'] ?? $v['snippet']['thumbnails']['default']['url']
        ];
    }

    echo json_encode(array_slice($relatedSongs, 0, 25));
    exit;
}

// --- ENDPOINT AJAX ROUTER ---
if (isset($_GET['ajax_view'])) {
    header('Content-Type: application/json');
    $targetView = $_GET['ajax_view'];
    $searchQuery = $_GET['q'] ?? '';
    
    $songs = [];
    $titleText = "VibeStream";
    
    if ($targetView === 'trending') {
        $songs = dapatkanLaguDariYouTube('', $apiKey, true);
        $titleText = "🔥 Trending Indonesia";
    } elseif ($targetView === 'search') {
        $songs = dapatkanLaguDariYouTube($searchQuery, $apiKey, false);
        $titleText = empty($searchQuery) ? "✨ Disarankan Untuk Anda" : "🔍 Hasil Pencarian";
    }
    
    echo json_encode([
        'view' => $targetView,
        'title' => $titleText,
        'songs' => $songs
    ]);
    exit;
}

// Initial Load data
$initialSongs = dapatkanLaguDariYouTube($q, $apiKey, false);
$displayTitle = empty($q) ? "✨ Disarankan Untuk Anda" : "🔍 Hasil Pencarian";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>VibeStream | Neubrutalism Player</title>

    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="icon" type="image/png" sizes="32x32" href="assets/favicon-32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="assets/favicon-16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="assets/favicon-180.png">
    <link rel="manifest" href="assets/site.webmanifest">
    <meta name="theme-color" content="#A3E635">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="VibeStream">

    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://www.youtube.com/iframe_api"></script>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght=400;900&display=swap" rel="stylesheet">

    <style>
        :root {
            --bg-color: #F3F4F6;
            --main-accent: #A78BFA; 
            --player-bg: #4ADE80;   
            --brutal-black: #000000;
        }

        body {
            background-color: var(--bg-color);
            color: var(--brutal-black);
            font-family: 'Public Sans', sans-serif;
        }

        .brutal-border { border: 4px solid var(--brutal-black); }
        .brutal-border-md { border: 6px solid var(--brutal-black); }
        .brutal-shadow { box-shadow: 4px 4px 0px 0px var(--brutal-black); }
        .brutal-shadow-sm { box-shadow: 2px 2px 0px 0px var(--brutal-black); }
        .brutal-shadow-lg { box-shadow: 8px 8px 0px 0px var(--brutal-black); }

        .card {
            background: white;
            transition: all 0.1s ease-in-out;
            cursor: pointer;
            position: relative;
        }
        .card:hover {
            transform: translate(-3px, -3px);
            box-shadow: 6px 6px 0px 0px var(--brutal-black);
        }
        .card:active {
            transform: translate(2px, 2px);
            box-shadow: 0px 0px 0px 0px var(--brutal-black);
        }

        .brutal-input {
            border: 4px solid var(--brutal-black);
            box-shadow: 3px 3px 0px 0px var(--brutal-black);
            font-weight: 900;
            outline: none;
        }
        .brutal-btn {
            background: #FF6B6B;
            border: 3px solid var(--brutal-black);
            box-shadow: 3px 3px 0px 0px var(--brutal-black);
            font-weight: 900;
            transition: 0.1s;
        }
        .brutal-btn:active {
            transform: translate(2px, 2px);
            box-shadow: 0px 0px 0px 0px var(--brutal-black);
        }

        .truncate-custom {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .player-bar {
            background: var(--player-bg);
            border-top: 4px solid var(--brutal-black);
            z-index: 100;
            padding-bottom: calc(0.625rem + env(safe-area-inset-bottom));
        }

        @media (min-width: 768px) {
            .player-bar { padding-bottom: calc(1rem + env(safe-area-inset-bottom)); }
        }

        #fullscreenPlayer { padding-bottom: calc(1rem + env(safe-area-inset-bottom)); }

        /* Sedikit polesan agar terasa lebih "app-like" & keren di layar HP */
        @media (max-width: 767px) {
            #dynamic-area { padding-bottom: 8rem; }
            .player-bar { gap: 0.5rem; }
        }

        .cd-rotate {
            animation: spin 5s linear infinite;
        }
        .cd-paused {
            animation-play-state: paused;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        /* Custom Scrollbar Horizontal & Vertical Style Neubrutalism */
        .custom-v-scrollbar::-webkit-scrollbar {
            width: 8px;
            height: 8px;
        }
        .custom-v-scrollbar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.1);
            border: 2px solid var(--brutal-black);
        }
        .custom-v-scrollbar::-webkit-scrollbar-thumb {
            background: var(--brutal-black);
            border: 1px solid white;
        }

        /* --- SMOOTHNESS & FRESH UI UPGRADES --- */
        html { scroll-behavior: smooth; }

        #dynamic-area { scroll-behavior: smooth; }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(10px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .fade-in-content { animation: fadeInUp 0.35s cubic-bezier(0.16, 1, 0.3, 1) both; }

        @keyframes cardPop {
            from { opacity: 0; transform: scale(0.94); }
            to   { opacity: 1; transform: scale(1); }
        }
        .card { animation: cardPop 0.3s ease both; }
        .card:hover { transition: transform 0.15s ease, box-shadow 0.15s ease; }

        /* Skeleton shimmer loader while content refreshes */
        .skeleton {
            position: relative;
            overflow: hidden;
            background: #e5e5e5;
        }
        .skeleton::after {
            content: '';
            position: absolute; inset: 0;
            transform: translateX(-100%);
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.75), transparent);
            animation: shimmer 1.2s infinite;
        }
        @keyframes shimmer { 100% { transform: translateX(100%); } }

        /* Smooth fullscreen player open/close (instead of instant hidden/flex jump) */
        #fullscreenPlayer {
            opacity: 0;
            transform: scale(0.98);
            transition: opacity 0.28s ease, transform 0.28s ease;
            pointer-events: none;
        }
        #fullscreenPlayer.player-visible {
            opacity: 1;
            transform: scale(1);
            pointer-events: auto;
        }

        /* Smooth cover-art crossfade whenever a new track loads */
        #coverImg, #coverImgLarge {
            transition: opacity 0.25s ease;
        }
        .cover-fading { opacity: 0; }

        /* Smoother spin start/stop instead of an abrupt freeze */
        .cd-rotate, .cd-paused {
            transition: filter 0.2s ease;
        }

        /* Gentle press feedback across interactive controls app-wide */
        button, .card { transition: transform 0.12s ease, box-shadow 0.12s ease, background-color 0.15s ease; }

        /* Loading dots for AJAX title state */
        @keyframes dotPulse {
            0%, 80%, 100% { opacity: 0.25; }
            40% { opacity: 1; }
        }
        .loading-dots span { animation: dotPulse 1.2s infinite; }
        .loading-dots span:nth-child(2) { animation-delay: 0.2s; }
        .loading-dots span:nth-child(3) { animation-delay: 0.4s; }

        /* Toast notification (replaces jarring alert() popups) */
        #toast {
            position: fixed;
            bottom: 90px; left: 50%;
            transform: translateX(-50%) translateY(20px);
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.25s ease, transform 0.25s ease;
            z-index: 300;
        }
        #toast.toast-show {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    </style>
</head>
<body class="flex flex-col md:flex-row h-screen w-screen overflow-hidden select-none">

    <div class="w-full md:w-auto flex-shrink-0 z-50">
        <?php include 'sidebar.php'; ?>
    </div>

    <div class="flex-1 flex flex-col min-w-0 relative h-full bg-[#FFDEE9]" style="background-image: linear-gradient(0deg, #FFDEE9 0%, #B5FFFC 100%);">
        
        <header class="p-4 md:p-6 flex flex-col sm:flex-row justify-between items-center gap-4 flex-shrink-0">
            <h1 id="pageTitle" class="text-lg md:text-2xl font-black uppercase bg-white px-4 py-1.5 brutal-border brutal-shadow text-center sm:text-left w-full sm:w-auto">
                <?= $displayTitle ?>
            </h1>
            
            <div id="searchBarContainer" class="relative w-full sm:w-72 md:w-96">
                <input id="searchInput" 
                       type="text" 
                       value="<?= htmlspecialchars($q) ?>"
                       placeholder="Cari musik pilihan..." 
                       class="brutal-input w-full py-2.5 md:py-3 px-4 md:px-5 text-xs md:text-sm uppercase bg-white">
            </div>
        </header>

        <main id="dynamic-area" class="p-4 md:p-6 overflow-y-auto flex-1 pb-36 md:pb-32 custom-v-scrollbar">
            <div id="spotify-layout-container" class="space-y-8">
                
                <?php if(empty($q)): ?>
                
                <div id="quick-access-section" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <?php 
                    $quickItems = array_slice($initialSongs, 0, 8);
                    foreach($quickItems as $s): 
                    ?>
                    <div class="card brutal-border brutal-shadow-sm bg-white flex items-center h-16 overflow-hidden pr-2 relative"
                         onclick="playMusic('<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')">
                        <button onclick="toggleLike(event, '<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')" 
                                class="absolute top-1 right-1 z-10 bg-white border-2 border-black px-1 hover:bg-pink-400 transition-colors text-xs">
                            💖
                        </button>
                        <img src="<?= $s['cover'] ?>" class="h-full aspect-square object-cover brutal-border border-y-0 border-l-0 border-r-4 border-black flex-shrink-0">
                        <div class="px-3 min-w-0 flex-1 pr-6">
                            <h4 class="font-black text-xs uppercase truncate" title="<?= htmlspecialchars($s['title']) ?>"><?= htmlspecialchars($s['title']) ?></h4>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div id="jump-back-section">
                    <div class="flex justify-between items-center mb-3">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-yellow-300 px-2 py-0.5 brutal-border transform rotate-1">Jump back in</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-black/60 bg-white border border-black px-1.5 py-0.5">Geser Samping →</span>
                    </div>
                    <div id="history-container" class="flex gap-4 overflow-x-auto pb-3 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        <div id="history-empty" class="w-full text-center py-4 bg-white brutal-border font-bold text-xs uppercase text-gray-400">
                            Belum ada riwayat musik yang didengar.
                        </div>
                    </div>
                </div>

                <div id="offline-section">
                    <div class="flex justify-between items-center mb-1">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-[#4ADE80] px-2 py-0.5 brutal-border transform -rotate-1">⬇ Tersimpan Offline</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-black/60 bg-white border border-black px-1.5 py-0.5">Geser Samping →</span>
                    </div>
                    <p class="text-[9px] md:text-[10px] font-bold uppercase text-black/50 mb-2">*Akses cepat tanpa perlu mencari ulang. Pemutaran audio tetap butuh koneksi internet.</p>
                    <div id="offline-container" class="flex gap-4 overflow-x-auto pb-3 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        <div id="offline-empty" class="w-full text-center py-4 bg-white brutal-border font-bold text-xs uppercase text-gray-400">
                            Belum ada lagu yang disimpan offline.
                        </div>
                    </div>
                </div>

                <div id="new-music-section">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-black text-white px-2 py-0.5 transform -rotate-1">It's New Music Friday!</h2>
                        <span class="text-xs font-black uppercase underline cursor-pointer hover:text-red-500">Show all</span>
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        <?php 
                        $verticalItems = array_slice($initialSongs, 8, 12);
                        foreach($verticalItems as $s): 
                        ?>
                        <div class="card brutal-border brutal-shadow p-3 flex-none w-56 snap-start flex flex-col justify-between"
                             onclick="playMusic('<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')">
                            <div class="relative w-full mb-2.5">
                                <button onclick="toggleLike(event, '<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')" 
                                        class="absolute top-1.5 right-1.5 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">
                                    💖
                                </button>
                                <div class="brutal-border overflow-hidden aspect-square bg-black w-full">
                                    <img src="<?= $s['cover'] ?>" class="w-full h-full object-cover" loading="lazy">
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-black text-xs uppercase truncate mb-0.5" title="<?= htmlspecialchars($s['title']) ?>"><?= htmlspecialchars($s['title']) ?></h3>
                                <p class="text-[10px] font-bold opacity-60 uppercase truncate"><?= htmlspecialchars($s['artist']) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div id="recents-section">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-white px-2 py-0.5 brutal-border">Recents</h2>
                        <span class="text-xs font-black uppercase underline cursor-pointer hover:text-red-500">Show all</span>
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        <?php 
                        $circleItems = array_slice($initialSongs, 14, 12);
                        foreach($circleItems as $s): 
                        ?>
                        <div class="card brutal-border brutal-shadow p-3 flex-none w-56 snap-start flex flex-col items-center text-center"
                             onclick="playMusic('<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')">
                            <div class="relative mb-3">
                                <button onclick="toggleLike(event, '<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')" 
                                        class="absolute top-0 right-0 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">
                                    💖
                                </button>
                                <div class="brutal-border rounded-full overflow-hidden aspect-square bg-black w-24 h-24 sm:w-28 sm:h-28">
                                    <img src="<?= $s['cover'] ?>" class="w-full h-full object-cover" loading="lazy">
                                </div>
                            </div>
                            <div class="w-full min-w-0">
                                <h3 class="font-black text-xs uppercase truncate" title="<?= htmlspecialchars($s['artist']) ?>"><?= htmlspecialchars($s['artist']) ?></h3>
                                <p class="text-[9px] font-bold opacity-50 uppercase mt-0.5">Artist</p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php else: ?>
                
                <div id="search-view-grid">
                    <div id="grid-container" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4">
                        <?php foreach($initialSongs as $s): ?>
                        <div class="card brutal-border brutal-shadow p-3 flex flex-col justify-between" 
                             onclick="playMusic('<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')">
                            <div class="relative w-full mb-3">
                                <button onclick="toggleLike(event, '<?= $s['id'] ?>', '<?= addslashes($s['title']) ?>', '<?= addslashes($s['artist']) ?>', '<?= $s['cover'] ?>')" 
                                        class="absolute top-1.5 right-1.5 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">
                                    💖
                                </button>
                                <div class="brutal-border overflow-hidden bg-black aspect-video w-full">
                                    <img src="<?= $s['cover'] ?>" class="w-full h-full object-cover opacity-90" loading="lazy">
                                </div>
                            </div>
                            <div class="flex-1 flex flex-col justify-between min-w-0">
                                <h3 class="font-black text-sm uppercase mb-1 truncate-custom" title="<?= htmlspecialchars($s['title']) ?>">
                                    <?= htmlspecialchars($s['title']) ?>
                                </h3>
                                <p class="text-xs font-bold opacity-70 uppercase truncate">
                                    <?= htmlspecialchars($s['artist']) ?>
                                </p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <div id="toast" class="bg-black text-white font-black text-[11px] md:text-xs uppercase px-4 py-2.5 border-4 border-black shadow-[4px_4px_0px_0px_rgba(74,222,128,1)] max-w-[90vw] text-center"></div>

    <div class="player-bar fixed bottom-0 left-0 w-full p-2.5 md:p-4 flex flex-row justify-between items-center gap-2">
        <div class="flex items-center gap-3 md:gap-4 flex-1 min-w-0">
            <div id="coverContainer" class="hidden sm:block flex-shrink-0 relative cursor-pointer" onclick="openFullscreenPlayer()">
                <div id="cdDisk" class="w-12 h-12 md:w-14 md:h-14 rounded-full brutal-border bg-black overflow-hidden relative flex items-center justify-center aspect-square">
                    <img id="coverImg" src="" class="w-full h-full object-cover rounded-full">
                    <div class="absolute w-3 h-3 bg-[#4ADE80] border-2 border-black rounded-full z-10"></div>
                </div>
            </div>

            <div class="flex flex-col min-w-0 cursor-pointer flex-1" onclick="openFullscreenPlayer()">
                <span id="titleLabel" class="font-black uppercase text-[11px] md:text-sm truncate">Pilih Musik...</span>
                <span id="artistLabel" class="text-[8px] md:text-[10px] font-bold uppercase opacity-80 truncate"></span>
            </div>
        </div>

        <div class="flex items-center gap-2 md:gap-6 flex-shrink-0">
            <button onclick="prev()" class="brutal-btn p-1 md:p-2 w-8 md:w-12 text-xs md:text-xl">⏮</button>
            <button id="playBtn" onclick="playPause()" class="brutal-btn p-1 md:p-2 w-10 md:w-16 text-sm md:text-2xl">▶</button>
            <button onclick="next()" class="brutal-btn p-1 md:p-2 w-8 md:w-12 text-xs md:text-xl">⏭</button>
        </div>

        <div class="hidden lg:flex flex-1 justify-end items-center">
            <button onclick="openFullscreenPlayer()" class="bg-black text-white px-4 py-1 font-black text-xs italic transform -rotate-2 hover:rotate-0 transition-transform">
                FULLSCREEN 🎛
            </button>
        </div>
    </div>

    <div id="fullscreenPlayer" class="fixed inset-0 bg-[#FF6B6B] z-[200] flex flex-col p-4 md:p-6 overflow-hidden" style="background-image: linear-gradient(135deg, #FF6B6B 0%, #A78BFA 100%);">
        <header class="w-full flex justify-between items-center flex-shrink-0 mb-4 z-10">
            <button onclick="closeFullscreenPlayer()" class="brutal-btn bg-white px-4 py-2 text-xs md:text-sm uppercase tracking-wider">
                ← KEMBALI
            </button>
            <div class="bg-black text-white font-black px-4 py-1.5 text-xs uppercase transform rotate-3">VIBING MODE</div>
        </header>

        <div class="flex-1 w-full max-w-7xl mx-auto flex flex-col md:flex-row gap-6 items-stretch min-h-0 overflow-y-auto md:overflow-hidden">
            <div class="flex-1 flex flex-col items-center justify-center gap-4 p-2 flex-shrink-0 md:border-r-4 md:border-black md:pr-6">
                <div class="relative w-44 h-44 sm:w-56 sm:h-56 md:w-64 md:h-64 lg:w-72 lg:h-72 flex-shrink-0">
                    <div class="absolute inset-0 rounded-full bg-black translate-x-3 translate-y-3"></div>
                    <div id="cdDiskLarge" class="w-full h-full rounded-full brutal-border-md bg-black overflow-hidden relative flex items-center justify-center aspect-square">
                        <img id="coverImgLarge" src="" class="w-full h-full object-cover rounded-full opacity-95">
                        <div class="absolute w-10 h-10 sm:w-12 sm:h-12 md:w-16 md:h-16 bg-white border-4 border-black rounded-full z-20 flex items-center justify-center">
                            <div class="w-3 h-3 md:w-4 md:h-4 bg-black rounded-full"></div>
                        </div>
                    </div>
                </div>
                <div class="text-center w-full max-w-lg px-2 flex flex-col items-center gap-1">
                    <div class="bg-white text-black text-xs sm:text-sm md:text-base lg:text-lg font-black uppercase p-2 brutal-border brutal-shadow-sm max-w-full">
                        <h2 id="titleLabelLarge" class="line-clamp-2 overflow-hidden break-words">Judul Musik</h2>
                    </div>
                    <div><p id="artistLabelLarge" class="bg-black text-white text-[9px] sm:text-xs font-bold uppercase py-0.5 px-2 inline-block mt-1">Nama Artis</p></div>
                </div>
                <div class="flex justify-center items-center gap-4 mt-1">
                    <button onclick="prev()" class="brutal-btn bg-white p-1.5 w-10 md:w-12 text-xs md:text-sm">⏮</button>
                    <button id="playBtnLarge" onclick="playPause()" class="brutal-btn bg-yellow-300 p-2 w-12 md:w-16 text-sm md:text-lg">▶</button>
                    <button onclick="next()" class="brutal-btn bg-white p-1.5 w-10 md:w-12 text-xs md:text-sm">⏭</button>
                </div>
                <button id="offlineBtnLarge" onclick="toggleOffline()"
                        class="brutal-btn bg-white px-4 py-2 text-[10px] md:text-xs uppercase mt-1 tracking-wider hover:bg-[#4ADE80] transition-colors">
                    ⬇ Simpan Offline
                </button>
            </div>

            <div class="w-full md:w-[420px] lg:w-[480px] flex flex-col min-h-[350px] md:min-h-0 bg-white/10 brutal-border p-3 brutal-shadow-sm">
                <div class="mb-3 flex-shrink-0 grid grid-cols-2 gap-2">
                    <button id="tabRekomendasiBtn" onclick="switchPlayerTab('rekomendasi')"
                            class="player-tab-btn bg-yellow-300 text-black border-2 border-black font-black text-[9px] sm:text-[10px] md:text-xs px-2 py-2.5 uppercase tracking-wider shadow-[3px_3px_0px_rgba(0,0,0,1)] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none transition-all">
                        ✨ Rekomendasi
                    </button>
                    <button id="tabLirikBtn" onclick="switchPlayerTab('lirik')"
                            class="player-tab-btn bg-white text-black border-2 border-black font-black text-[9px] sm:text-[10px] md:text-xs px-2 py-2.5 uppercase tracking-wider shadow-[3px_3px_0px_rgba(0,0,0,1)] active:translate-x-[2px] active:translate-y-[2px] active:shadow-none transition-all">
                        🎤 Lirik Lagu
                    </button>
                </div>
                <div id="related-container" class="flex-1 flex flex-col gap-2 overflow-y-auto pr-1 custom-v-scrollbar max-h-[500px] md:max-h-none">
                    <p class="text-white font-black text-xs uppercase tracking-widest animate-pulse opacity-80 m-auto text-center">Memuat rekomendasi...</p>
                </div>
                <div id="lyrics-container" class="hidden flex-1 flex-col overflow-y-auto pr-1 custom-v-scrollbar max-h-[500px] md:max-h-none bg-white/95 brutal-border p-4 whitespace-pre-line text-xs sm:text-sm font-bold leading-relaxed text-black">
                    <p class="font-black text-xs uppercase tracking-widest opacity-50 m-auto text-center">Pilih & putar musik untuk melihat liriknya di sini.</p>
                </div>
            </div>
        </div>
    </div>

    <div id="createPlaylistModal" class="fixed inset-0 z-[300] hidden items-center justify-center bg-black/60 p-4">
        <div class="bg-white brutal-border-md brutal-shadow-lg w-full max-w-md p-5 md:p-6 relative">
            <button onclick="closeCreatePlaylistModal()" class="absolute top-2 right-2 brutal-btn bg-white w-8 h-8 text-sm">✕</button>
            <h3 class="archivo text-lg md:text-xl uppercase mb-1 bg-[#4ADE80] inline-block px-3 py-1 brutal-border transform -rotate-1">📁 Koleksi Baru</h3>
            <p class="text-[10px] font-bold uppercase opacity-60 mt-3 mb-1">Nama Koleksi</p>
            <input id="newPlaylistName" type="text" maxlength="40" placeholder="Misal: Lagu Galau Malam"
                   class="brutal-input w-full py-2.5 px-3 text-sm font-bold bg-white">
            <p class="text-[10px] font-bold uppercase opacity-60 mt-4 mb-2">Pilih Genre</p>
            <div id="genreChipContainer" class="flex flex-wrap gap-2 mb-6"></div>
            <button onclick="submitCreatePlaylist()" class="brutal-btn bg-[#A3E635] w-full py-3 text-xs uppercase">Buat Koleksi ➔</button>
        </div>
    </div>

    <div id="addSongModal" class="fixed inset-0 z-[300] hidden items-center justify-center bg-black/60 p-4">
        <div class="bg-white brutal-border-md brutal-shadow-lg w-full max-w-lg p-5 md:p-6 relative max-h-[85vh] flex flex-col">
            <button onclick="closeAddSongModal()" class="absolute top-2 right-2 brutal-btn bg-white w-8 h-8 text-sm">✕</button>
            <h3 class="archivo text-lg md:text-xl uppercase mb-4 bg-[#FACC15] inline-block px-3 py-1 brutal-border transform -rotate-1">➕ Tambah Lagu</h3>
            <div id="addSongList" class="flex-1 overflow-y-auto custom-v-scrollbar space-y-2 pr-1"></div>
            <button onclick="submitAddSongs()" class="brutal-btn bg-[#4ADE80] w-full py-3 text-xs uppercase mt-4">Tambahkan ke Koleksi</button>
        </div>
    </div>

    <div id="player" class="fixed -top-[1000px]"></div>

    <script>
        let player;
        let isPlaying = false;
        let mainPlaylist = <?= json_encode($initialSongs) ?>; 
        let recommendedPlaylist = []; 
        let currentIndex = -1;
        let currentView = '<?= $view ?>'; 
        let globalSearchQuery = '<?= addslashes($q) ?>'; 
        let currentSongData = null;      // Lagu yang sedang aktif diputar saat ini
        let recentPlayedIds = [];        // Buffer ID lagu yang baru saja diputar (anti-ulang)

        const titleLabel = document.getElementById('titleLabel');
        const artistLabel = document.getElementById('artistLabel');
        const coverImg = document.getElementById('coverImg');
        const coverContainer = document.getElementById('coverContainer');
        const playBtn = document.getElementById('playBtn');
        const cdDisk = document.getElementById('cdDisk');

        const fullscreenPlayer = document.getElementById('fullscreenPlayer');
        const titleLabelLarge = document.getElementById('titleLabelLarge');
        const artistLabelLarge = document.getElementById('artistLabelLarge');
        const coverImgLarge = document.getElementById('coverImgLarge');
        const playBtnLarge = document.getElementById('playBtnLarge');
        const cdDiskLarge = document.getElementById('cdDiskLarge');
        const relatedContainer = document.getElementById('related-container');

        const pageTitle = document.getElementById('pageTitle');
        const searchInput = document.getElementById('searchInput');
        const layoutContainer = document.getElementById('spotify-layout-container');

        function onYouTubeIframeAPIReady() {
            player = new YT.Player('player', {
                height: '0', width: '0',
                events: { 
                    'onStateChange': onPlayerStateChange,
                    'onReady': () => {
                        console.log("YT Player Connected");
                        renderHistory();
                        renderOffline();
                    }
                }
            });
        }

        // --- NOTIFIKASI TOAST (pengganti alert() yang kaku) ---
        let toastTimer;
        function showToast(message) {
            const toast = document.getElementById('toast');
            if(!toast) return;
            toast.innerText = message;
            toast.classList.add('toast-show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => toast.classList.remove('toast-show'), 2600);
        }

        // --- NORMALISASI JUDUL: dipakai agar lagu dgn judul sama (termasuk reupload/lirik video beda channel)
        //     tidak terputar berulang saat pindah ke lagu berikutnya ---
        function normalizeTitle(str) {
            let s = (str || '').toLowerCase();
            s = s.replace(/\(.*?\)|\[.*?\]|\{.*?\}/g, ' ');
            const noiseWords = [
                'official','music','video','audio','lyric','lyrics','lirik','lagu','karaoke','cover',
                'mix','version','ver','remix','acoustic','instrumental','viral','terbaru','full','album',
                'ost','soundtrack','hq','hd','mv','4k','musik','dj','slow','bass','boosted','live','concert','tiktok'
            ];
            noiseWords.forEach(w => {
                s = s.replace(new RegExp('\\b' + w + '\\b', 'g'), ' ');
            });
            s = s.replace(/[^a-z0-9\s]/g, ' ');
            const words = s.split(/\s+/).filter(w => w.length > 1);
            const uniqueSorted = [...new Set(words)].sort();
            return uniqueSorted.join('');
        }

        // --- RENDER SEKSYEN JUMP BACK IN DARI LOCALSTORAGE ---
        function renderHistory() {
            const historyContainer = document.getElementById('history-container');
            if(!historyContainer) return;
            
            let historyData = JSON.parse(localStorage.getItem('vibe_history')) || [];
            
            if(historyData.length === 0) {
                historyContainer.innerHTML = `
                    <div id="history-empty" class="w-full text-center py-4 bg-white brutal-border font-bold text-xs uppercase text-gray-400">
                        Belum ada riwayat musik yang didengar.
                    </div>`;
                return;
            }

            historyContainer.innerHTML = historyData.map(s => {
                const judulAman = s.title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const artisAman = s.artist.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                return `
                    <div class="card brutal-border brutal-shadow p-3 flex-none w-36 sm:w-40 snap-start flex flex-col justify-between bg-emerald-50"
                         onclick="playMusic('${s.id}', '${judulAman}', '${artisAman}', '${s.cover}')">
                        <div class="brutal-border overflow-hidden aspect-square bg-black mb-2 w-full relative">
                            <button onclick="toggleLike(event, '${s.id}', '${judulAman}', '${artisAman}', '${s.cover}')" 
                                    class="absolute top-1 right-1 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">💖</button>
                            <img src="${s.cover}" class="w-full h-full object-cover" loading="lazy">
                            <span class="absolute bottom-1 right-1 bg-black text-white text-[8px] px-1 font-black uppercase border border-white">History</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-black text-[11px] uppercase truncate mb-0.5" title="${judulAman}">${s.title}</h3>
                            <p class="text-[9px] font-bold opacity-60 uppercase truncate">With ${s.artist}</p>
                        </div>
                    </div>`;
            }).join('');
        }

        // --- SIMPAN MUSIK / KEYWORD SEARCH KE LOCALSTORAGE ---
        function simpanKeHistory(id, title, artist, cover) {
            let historyData = JSON.parse(localStorage.getItem('vibe_history')) || [];
            
            // Hapus duplikasi jika lagu sudah pernah diputar
            historyData = historyData.filter(s => s.id !== id);
            
            // Masukkan ke tumpukan paling atas
            historyData.unshift({ id, title, artist, cover });
            
            // Batasi riwayat maksimal 12 lagu saja agar tidak penuh
            if(historyData.length > 12) historyData.pop();
            
            localStorage.setItem('vibe_history', JSON.stringify(historyData));
            renderHistory();
        }

        // --- RENDER SEKSYEN LAGU YANG DISIMPAN OFFLINE ---
        function renderOffline() {
            const offlineContainer = document.getElementById('offline-container');
            if(!offlineContainer) return;

            let offlineData = JSON.parse(localStorage.getItem('vibe_offline')) || [];

            if(offlineData.length === 0) {
                offlineContainer.innerHTML = `
                    <div id="offline-empty" class="w-full text-center py-4 bg-white brutal-border font-bold text-xs uppercase text-gray-400">
                        Belum ada lagu yang disimpan offline.
                    </div>`;
                return;
            }

            offlineContainer.innerHTML = offlineData.map(s => {
                const judulAman = s.title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const artisAman = s.artist.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                return `
                    <div class="card brutal-border brutal-shadow p-3 flex-none w-36 sm:w-40 snap-start flex flex-col justify-between bg-lime-50"
                         onclick="playMusic('${s.id}', '${judulAman}', '${artisAman}', '${s.cover}')">
                        <div class="brutal-border overflow-hidden aspect-square bg-black mb-2 w-full relative">
                            <img src="${s.cover}" class="w-full h-full object-cover" loading="lazy">
                            <span class="absolute bottom-1 right-1 bg-[#4ADE80] text-black text-[8px] px-1 font-black uppercase border border-black">⬇ Offline</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-black text-[11px] uppercase truncate mb-0.5" title="${judulAman}">${s.title}</h3>
                            <p class="text-[9px] font-bold opacity-60 uppercase truncate">With ${s.artist}</p>
                        </div>
                    </div>`;
            }).join('');
        }

        // --- TOGGLE SIMPAN/HAPUS LAGU AKTIF DARI DAFTAR OFFLINE ---
        function toggleOffline() {
            if (!currentSongData) {
                showToast('⚠ Putar musik dulu sebelum menyimpannya offline.');
                return;
            }
            let offlineData = JSON.parse(localStorage.getItem('vibe_offline')) || [];
            const exists = offlineData.find(s => s.id === currentSongData.id);

            if (exists) {
                offlineData = offlineData.filter(s => s.id !== currentSongData.id);
                showToast('🗑 Dihapus dari daftar Offline.');
            } else {
                offlineData.unshift(currentSongData);
                if (offlineData.length > 30) offlineData.pop();
                showToast('⬇ Tersimpan! Bisa dibuka lagi tanpa perlu mencari ulang.');
            }
            localStorage.setItem('vibe_offline', JSON.stringify(offlineData));
            updateOfflineButtonState();
            renderOffline();
        }

        function updateOfflineButtonState() {
            const btn = document.getElementById('offlineBtnLarge');
            if (!btn || !currentSongData) return;
            let offlineData = JSON.parse(localStorage.getItem('vibe_offline')) || [];
            const saved = offlineData.some(s => s.id === currentSongData.id);
            btn.innerText = saved ? '✅ Tersimpan Offline' : '⬇ Simpan Offline';
            btn.classList.toggle('bg-[#4ADE80]', saved);
            btn.classList.toggle('bg-white', !saved);
        }

        function playMusic(id, title, artist, cover, isFromRecommended = false) {
            // Jika lagu yang diklik SAMA PERSIS dengan yang sedang aktif, jangan reload dari awal.
            // Cukup buka player & lanjutkan (mencegah lagu "restart"/dobel saat tombol tak sengaja diklik lagi).
            if (currentSongData && currentSongData.id === id) {
                openFullscreenPlayer();
                if (!isPlaying) player.playVideo();
                return;
            }

            if (!isFromRecommended) {
                let index = mainPlaylist.findIndex(s => s.id === id);
                if(index === -1) {
                    mainPlaylist.push({id, title, artist, cover});
                    currentIndex = mainPlaylist.length - 1;
                } else {
                    currentIndex = index;
                }
            }

            // Hentikan sepenuhnya lagu yang sedang berjalan sebelum memuat yang baru,
            // supaya audio lama tidak pernah tumpang tindih / terus terputar di background.
            if (player && typeof player.stopVideo === 'function') {
                player.stopVideo();
            }

            // Fade singkat pada cover agar transisi terasa halus, bukan berganti mendadak.
            [coverImg, coverImgLarge].forEach(el => el && el.classList.add('cover-fading'));

            titleLabel.innerText = title;
            artistLabel.innerText = artist;
            titleLabelLarge.innerText = title;
            artistLabelLarge.innerText = artist;

            setTimeout(() => {
                coverImg.src = cover;
                coverImgLarge.src = cover;
                coverContainer.classList.remove('hidden');
                [coverImg, coverImgLarge].forEach(el => el && el.classList.remove('cover-fading'));
            }, 120);

            cdDisk.classList.remove('cd-rotate', 'cd-paused');
            cdDiskLarge.classList.remove('cd-rotate', 'cd-paused');

            player.loadVideoById(id);
            openFullscreenPlayer();

            // Catat lagu aktif & riwayat anti-ulang (dipakai next() & rekomendasi agar judul yang sama tidak terputar lagi)
            currentSongData = { id, title, artist, cover };
            recentPlayedIds = recentPlayedIds.filter(rid => rid !== id);
            recentPlayedIds.unshift(id);
            if (recentPlayedIds.length > 20) recentPlayedIds.pop();

            ambilRekomendasiLagu(artist, title, id);
            ambilLirik(artist, title);
            simpanKeHistory(id, title, artist, cover);
            updateOfflineButtonState();
        }

        function ambilRekomendasiLagu(artist, title, currentId) {
            relatedContainer.innerHTML = `
                <div class="w-full h-14 skeleton brutal-border"></div>
                <div class="w-full h-14 skeleton brutal-border"></div>
                <div class="w-full h-14 skeleton brutal-border"></div>`;
            fetch(`${window.location.pathname}?ajax_related=1&artist=${encodeURIComponent(artist)}&title=${encodeURIComponent(title)}&current_id=${currentId}`)
                .then(res => res.json())
                .then(data => {
                    // Buang lagu yang ID-nya sudah pernah diputar baru-baru ini ATAU judulnya sama
                    // dengan lagu yang sedang aktif, supaya tidak "muter itu-itu lagi".
                    const normCurrent = normalizeTitle(title);
                    const seenTitles = new Set([normCurrent]);
                    const filtered = data.filter(s => {
                        const nt = normalizeTitle(s.title);
                        if (recentPlayedIds.includes(s.id)) return false;
                        if (seenTitles.has(nt)) return false;
                        seenTitles.add(nt);
                        return true;
                    });

                    recommendedPlaylist = filtered;
                    if(filtered.length === 0) {
                        relatedContainer.innerHTML = `<p class="text-white font-black text-xs opacity-60 m-auto text-center">Tidak ada rekomendasi sejenis.</p>`;
                        return;
                    }
                    relatedContainer.innerHTML = filtered.map((s, idx) => {
                        const judulAman = s.title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const artisAman = s.artist.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        return `
                            <div class="bg-white border-2 border-black shadow-[2px_2px_0px_rgba(0,0,0,1)] p-1.5 flex flex-row items-center gap-2.5 cursor-pointer hover:bg-yellow-100 transition-colors w-full fade-in-content"
                                 onclick="playMusic('${s.id}', '${judulAman}', '${artisAman}', '${s.cover}', true)">
                                <span class="font-black text-[10px] bg-black text-white w-5 h-5 flex items-center justify-center flex-shrink-0 border border-black">${idx + 1}</span>
                                <img src="${s.cover}" class="w-10 h-10 object-cover brutal-border flex-shrink-0">
                                <div class="min-w-0 flex-1">
                                    <h4 class="font-black text-[11px] uppercase truncate" title="${judulAman}">${s.title}</h4>
                                    <p class="text-[9px] font-bold opacity-70 uppercase truncate mt-0.5">${s.artist}</p>
                                </div>
                                <button onclick="toggleLike(event, '${s.id}', '${judulAman}', '${artisAman}', '${s.cover}')" 
                                        class="bg-white border-2 border-black px-1 hover:bg-pink-400 text-xs">💖</button>
                                <div class="text-[10px] font-black opacity-40 pr-1">▶</div>
                            </div>`;
                    }).join('');
                });
        }

        // --- SISTEM TAB PANEL PLAYER (Rekomendasi <-> Lirik) ---
        const relatedContainerEl = document.getElementById('related-container');
        const lyricsContainerEl = document.getElementById('lyrics-container');
        const tabRekomendasiBtn = document.getElementById('tabRekomendasiBtn');
        const tabLirikBtn = document.getElementById('tabLirikBtn');

        function switchPlayerTab(tab) {
            const isLirik = tab === 'lirik';
            lyricsContainerEl.classList.toggle('hidden', !isLirik);
            lyricsContainerEl.classList.toggle('flex', isLirik);
            relatedContainerEl.classList.toggle('hidden', isLirik);
            relatedContainerEl.classList.toggle('flex', !isLirik);

            tabLirikBtn.classList.toggle('bg-yellow-300', isLirik);
            tabLirikBtn.classList.toggle('bg-white', !isLirik);
            tabRekomendasiBtn.classList.toggle('bg-yellow-300', !isLirik);
            tabRekomendasiBtn.classList.toggle('bg-white', isLirik);
        }

        // --- BERSIHKAN JUDUL DARI IMBUHAN YOUTUBE AGAR PENCARIAN LIRIK LEBIH AKURAT ---
        function bersihkanUntukLirik(str) {
            return (str || '')
                .replace(/\(.*?\)|\[.*?\]|\{.*?\}/g, ' ')
                .replace(/(- Topic|VEVO)/gi, ' ')
                .replace(/official( music)? video|official( audio| lyric video)?|lyrics?( video)?|lirik( lagu| video)?|karaoke|mix lirik|full album|(m\/v|mv)\b|hd|4k/gi, ' ')
                .replace(/\s{2,}/g, ' ')
                .trim();
        }

        // --- TEBAK PASANGAN {ARTIS, JUDUL} DARI TEKS JUDUL VIDEO ---
        // "artist" yang dikirim ke sini biasanya nama CHANNEL uploader video lirik (mis. "Lyrics HK",
        // "Bintik Musik"), BUKAN nama artis asli lagunya, jadi pencarian lirik akan selalu gagal kalau
        // hanya mengandalkan itu. Judul video YouTube untuk lagu Indonesia biasanya berformat
        // "Artis - Judul Lagu (embel-embel)", jadi kita coba tebak dari situ, dengan beberapa kandidat cadangan.
        function tebakKandidatLirik(rawTitle, rawArtist) {
            const bersih = bersihkanUntukLirik(rawTitle);
            const kandidat = [];
            const pemisah = /\s+[-–|~]\s+/;

            if (pemisah.test(bersih)) {
                const bagian = bersih.split(pemisah).map(s => s.trim()).filter(Boolean);
                if (bagian.length >= 2) {
                    kandidat.push({ artist: bagian[0], title: bagian.slice(1).join(' ') });
                    kandidat.push({ artist: bagian[1], title: bagian[0] }); // jaga-jaga kalau urutannya "Judul - Artis"
                }
            }

            const channelBersih = bersihkanUntukLirik(rawArtist);
            if (channelBersih) kandidat.push({ artist: channelBersih, title: bersih });
            kandidat.push({ artist: '', title: bersih }); // cadangan terakhir: cari tanpa nama artis sama sekali

            return kandidat;
        }

        let lyricsRequestToken = 0;
        function ambilLirik(artist, title) {
            const myToken = ++lyricsRequestToken;
            lyricsContainerEl.innerHTML = `
                <p class="font-black text-xs uppercase tracking-widest opacity-60 m-auto text-center animate-pulse">🎤 Mencari lirik lagu...</p>`;

            const kandidatList = tebakKandidatLirik(title, artist);
            const searchUrl = `https://www.google.com/search?q=${encodeURIComponent('lirik ' + bersihkanUntukLirik(title))}`;

            function tampilkanLirik(lyricsText, sumber) {
                if (myToken !== lyricsRequestToken) return; // Lagu sudah berganti, abaikan hasil basi
                lyricsContainerEl.innerHTML = `
                    <div class="mb-3 pb-2 border-b-2 border-black/20 flex justify-between items-end gap-2">
                        <div class="min-w-0">
                            <p class="font-black text-sm uppercase truncate">${title}</p>
                            <p class="text-[10px] font-bold opacity-60 uppercase">${artist}</p>
                        </div>
                        <span class="text-[8px] font-black uppercase bg-black text-[#4ADE80] px-1.5 py-0.5 flex-shrink-0">${sumber}</span>
                    </div>
                    <div class="fade-in-content">${lyricsText.trim().replace(/\n{3,}/g, '\n\n')}</div>
                    <a href="${searchUrl}" target="_blank" rel="noopener" class="mt-4 inline-block text-[10px] font-black uppercase underline opacity-60 hover:opacity-100">Cari versi lain di Google →</a>`;
            }

            function tampilkanGagal() {
                if (myToken !== lyricsRequestToken) return;
                lyricsContainerEl.innerHTML = `
                    <div class="m-auto text-center px-2">
                        <p class="font-black text-xs uppercase tracking-widest opacity-60 mb-3">😔 Lirik tidak ditemukan di database.</p>
                        <a href="${searchUrl}" target="_blank" rel="noopener" class="brutal-btn inline-block bg-yellow-300 px-4 py-2 text-[10px] uppercase">Cari Lirik di Google ➔</a>
                    </div>`;
            }

            // Coba tiap kandidat {artist, title} satu-satu ke lyrics.ovh sampai ketemu
            function cobaLyricsOvh(idx) {
                if (myToken !== lyricsRequestToken) return;
                if (idx >= kandidatList.length) { tampilkanGagal(); return; }
                const { artist: a, title: t } = kandidatList[idx];
                if (!a || !t) { cobaLyricsOvh(idx + 1); return; }
                fetch(`https://api.lyrics.ovh/v1/${encodeURIComponent(a)}/${encodeURIComponent(t)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (myToken !== lyricsRequestToken) return;
                        if (data && data.lyrics && data.lyrics.trim()) {
                            tampilkanLirik(data.lyrics, 'Lyrics.ovh');
                        } else {
                            cobaLyricsOvh(idx + 1);
                        }
                    })
                    .catch(() => cobaLyricsOvh(idx + 1));
            }

            // Coba tiap kandidat {artist, title} satu-satu ke LRCLIB dulu (database lebih lengkap termasuk lagu Indonesia)
            function cobaLrclib(idx) {
                if (myToken !== lyricsRequestToken) return;
                if (idx >= kandidatList.length) { cobaLyricsOvh(0); return; }
                const { artist: a, title: t } = kandidatList[idx];
                if (!t) { cobaLrclib(idx + 1); return; }
                const url = a
                    ? `https://lrclib.net/api/search?track_name=${encodeURIComponent(t)}&artist_name=${encodeURIComponent(a)}`
                    : `https://lrclib.net/api/search?track_name=${encodeURIComponent(t)}`;
                fetch(url)
                    .then(res => res.ok ? res.json() : [])
                    .then(hasil => {
                        if (myToken !== lyricsRequestToken) return;
                        const match = Array.isArray(hasil) ? hasil.find(x => x.plainLyrics && x.plainLyrics.trim()) : null;
                        if (match) {
                            tampilkanLirik(match.plainLyrics, 'LRCLIB');
                        } else {
                            cobaLrclib(idx + 1);
                        }
                    })
                    .catch(() => cobaLrclib(idx + 1));
            }

            cobaLrclib(0);
        }

        function next() {
            const normCurrent = currentSongData ? normalizeTitle(currentSongData.title) : '';

            // Cari kandidat berikutnya di daftar rekomendasi yang BUKAN lagu yang sama / baru saja diputar
            while (recommendedPlaylist.length > 0) {
                const candidate = recommendedPlaylist.shift();
                const isSameId = currentSongData && candidate.id === currentSongData.id;
                const isSameTitle = normalizeTitle(candidate.title) === normCurrent;
                const wasRecentlyPlayed = recentPlayedIds.includes(candidate.id);
                if (!isSameId && !isSameTitle && !wasRecentlyPlayed) {
                    playMusic(candidate.id, candidate.title, candidate.artist, candidate.cover, true);
                    return;
                }
            }

            // Fallback ke playlist utama, lewati juga jika kebetulan lagu yang sama
            if (mainPlaylist.length > 1) {
                let attempts = 0;
                do {
                    currentIndex = (currentIndex + 1) % mainPlaylist.length;
                    attempts++;
                } while (
                    mainPlaylist[currentIndex] &&
                    currentSongData &&
                    (mainPlaylist[currentIndex].id === currentSongData.id ||
                     normalizeTitle(mainPlaylist[currentIndex].title) === normCurrent) &&
                    attempts < mainPlaylist.length
                );
                const s = mainPlaylist[currentIndex];
                if (s) playMusic(s.id, s.title, s.artist, s.cover, false);
            }
        }

        function prev() {
            if(mainPlaylist.length <= 1) return;
            currentIndex = (currentIndex - 1 + mainPlaylist.length) % mainPlaylist.length;
            const s = mainPlaylist[currentIndex];
            playMusic(s.id, s.title, s.artist, s.cover, false);
        }

        function playPause() {
            if(!player) return;
            isPlaying ? player.pauseVideo() : player.playVideo();
        }

        function onPlayerStateChange(event) {
            if (event.data == YT.PlayerState.PLAYING) {
                isPlaying = true;
                playBtn.innerText = "⏸"; playBtnLarge.innerText = "⏸";
                cdDisk.classList.add('cd-rotate'); cdDisk.classList.remove('cd-paused');
                cdDiskLarge.classList.add('cd-rotate'); cdDiskLarge.classList.remove('cd-paused');
            } else {
                isPlaying = false;
                playBtn.innerText = "▶"; playBtnLarge.innerText = "▶";
                cdDisk.classList.add('cd-paused'); cdDiskLarge.classList.add('cd-paused');
            }
            if (event.data == YT.PlayerState.ENDED) next();
        }

        function openFullscreenPlayer() {
            if(titleLabel.innerText === "Pilih Musik...") return;
            fullscreenPlayer.classList.add('player-visible');
            updateOfflineButtonState();
        }

        function closeFullscreenPlayer() {
            fullscreenPlayer.classList.remove('player-visible');
        }

        function toggleLike(e, id, title, artist, cover) {
            e.stopPropagation();
            let koleksi = JSON.parse(localStorage.getItem('vibe_koleksi')) || [];
            const exists = koleksi.find(s => s.id === id);
            if(exists) {
                koleksi = koleksi.filter(s => s.id !== id);
                showToast("🗑 Dihapus dari Favorit!");
            } else {
                koleksi.push({id, title, artist, cover});
                showToast("💖 Berhasil ditambah ke Favorit!");
            }
            localStorage.setItem('vibe_koleksi', JSON.stringify(koleksi));
            if(currentView === 'koleksi') renderKoleksi();
        }

        // ============================================================
        //  SISTEM KOLEKSI BERBASIS PLAYLIST & GENRE
        //  vibe_koleksi   = daftar favorit cepat (tombol 💖 di seluruh app)
        //  vibe_playlists = daftar folder koleksi buatan user, masing2 punya genre
        // ============================================================
        const GENRE_PRESETS = [
            { name: 'Pop',        emoji: '🎤', color: 'bg-pink-300' },
            { name: 'Rock',       emoji: '🎸', color: 'bg-red-300' },
            { name: 'Dangdut',    emoji: '🥁', color: 'bg-orange-300' },
            { name: 'Hip-Hop',    emoji: '🎧', color: 'bg-purple-300' },
            { name: 'Jazz',       emoji: '🎷', color: 'bg-yellow-300' },
            { name: 'EDM',        emoji: '⚡', color: 'bg-cyan-300' },
            { name: 'Indie',      emoji: '🌿', color: 'bg-lime-300' },
            { name: 'R&B / Soul', emoji: '💜', color: 'bg-violet-300' },
            { name: 'Reggae',     emoji: '🌴', color: 'bg-green-300' },
            { name: 'Galau',      emoji: '🌧', color: 'bg-blue-300' },
            { name: 'Lainnya',    emoji: '🎵', color: 'bg-gray-300' },
        ];
        let selectedGenre = GENRE_PRESETS[0];
        let activePlaylistId = null; // null = sedang di grid folder, bukan di dalam salah satu koleksi

        function getPlaylists() {
            return JSON.parse(localStorage.getItem('vibe_playlists')) || [];
        }
        function savePlaylists(list) {
            localStorage.setItem('vibe_playlists', JSON.stringify(list));
        }
        function genreMeta(genreName) {
            return GENRE_PRESETS.find(g => g.name === genreName) || GENRE_PRESETS[GENRE_PRESETS.length - 1];
        }

        // --- HALAMAN UTAMA KOLEKSI: GRID FOLDER (Favorit + Playlist buatan sendiri) ---
        function renderKoleksi() {
            activePlaylistId = null;
            const favorit = JSON.parse(localStorage.getItem('vibe_koleksi')) || [];
            const playlists = getPlaylists();
            mainPlaylist = favorit;

            const favCovers = favorit.slice(0, 4).map(s => `<img src="${s.cover}" class="w-1/2 h-1/2 object-cover border border-black">`).join('') || `<div class="w-full h-full flex items-center justify-center text-3xl">💖</div>`;

            const folderCard = (idAttr, title, subtitle, coversHtml, bg, onclickAttr) => `
                <div class="card brutal-border brutal-shadow p-3 flex flex-col justify-between cursor-pointer" ${onclickAttr}>
                    <div class="brutal-border overflow-hidden bg-black aspect-square w-full mb-2.5 grid grid-cols-2 grid-rows-2 ${bg}">
                        ${coversHtml}
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-black text-xs uppercase truncate mb-0.5">${title}</h3>
                        <p class="text-[10px] font-bold opacity-70 uppercase truncate">${subtitle}</p>
                    </div>
                </div>`;

            let cardsHtml = folderCard('fav', '💖 Favorit Saya', `${favorit.length} lagu`, favCovers, 'bg-pink-100', `onclick="openPlaylistDetail(null)"`);

            cardsHtml += playlists.map(pl => {
                const meta = genreMeta(pl.genre);
                const covers = pl.songs.slice(0, 4).map(s => `<img src="${s.cover}" class="w-1/2 h-1/2 object-cover border border-black">`).join('') || `<div class="w-full h-full flex items-center justify-center text-3xl">${meta.emoji}</div>`;
                return folderCard(pl.id, `📁 ${pl.name}`, `${meta.emoji} ${pl.genre} · ${pl.songs.length} lagu`, covers, meta.color + '/40', `onclick="openPlaylistDetail('${pl.id}')"`);
            }).join('');

            cardsHtml += `
                <div class="card brutal-border brutal-shadow p-3 flex flex-col items-center justify-center gap-2 cursor-pointer bg-white/60 hover:bg-[#A3E635] aspect-auto min-h-[140px]"
                     onclick="openCreatePlaylistModal()">
                    <span class="text-3xl">➕</span>
                    <span class="font-black text-[10px] uppercase text-center">Buat Koleksi Baru</span>
                </div>`;

            layoutContainer.innerHTML = `
                <div class="mb-2">
                    <p class="text-[10px] font-black uppercase opacity-50 tracking-widest">Kelompokkan lagu favoritmu ke dalam koleksi/playlist sesuai genre atau mood 🎧</p>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">${cardsHtml}</div>`;
        }

        // --- DETAIL ISI SATU KOLEKSI (Favorit atau playlist buatan) ---
        function openPlaylistDetail(playlistId) {
            activePlaylistId = playlistId;
            const isFav = playlistId === null;
            const playlists = getPlaylists();
            const pl = isFav ? null : playlists.find(p => p.id === playlistId);
            if (!isFav && !pl) { renderKoleksi(); return; }

            const songs = isFav ? (JSON.parse(localStorage.getItem('vibe_koleksi')) || []) : pl.songs;
            mainPlaylist = songs;
            const meta = isFav ? null : genreMeta(pl.genre);
            const title = isFav ? '💖 Favorit Saya' : `📁 ${pl.name}`;
            const badge = isFav ? '' : `<span class="${meta.color} border-2 border-black font-black text-[10px] uppercase px-2 py-1 ml-2">${meta.emoji} ${pl.genre}</span>`;

            const emptyState = `
                <div class="col-span-full border-4 border-dashed border-black p-10 text-center bg-white">
                    <p class="font-black text-sm uppercase mb-3">Belum ada lagu di sini.</p>
                    ${!isFav ? `<button onclick="openAddSongModal()" class="brutal-btn bg-[#FACC15] inline-block px-5 py-2.5 text-xs uppercase">➕ Tambah Lagu dari Favorit</button>` : ''}
                </div>`;

            const grid = songs.length === 0 ? emptyState : `
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4">
                    ${songs.map(s => {
                        const judulAman = s.title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const artisAman = s.artist.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const removeAction = isFav
                            ? `toggleLike(event, '${s.id}', '', '', '')`
                            : `removeSongFromPlaylist(event, '${playlistId}', '${s.id}')`;
                        return `
                        <div class="card brutal-border brutal-shadow p-3 relative flex flex-col justify-between"
                             onclick="playMusic('${s.id}', '${judulAman}', '${artisAman}', '${s.cover}', false)">
                            <div class="relative w-full mb-2">
                                <button onclick="${removeAction}"
                                        class="absolute top-1.5 right-1.5 z-10 bg-red-500 border-2 border-black p-1 text-white hover:bg-black transition-colors text-[10px] font-black">X</button>
                                <div class="brutal-border overflow-hidden bg-black aspect-square w-full">
                                    <img src="${s.cover}" class="w-full h-full object-cover">
                                </div>
                            </div>
                            <div class="min-w-0">
                                <h3 class="font-black text-xs uppercase truncate mb-0.5">${s.title}</h3>
                                <p class="text-[10px] font-bold opacity-70 uppercase truncate">${s.artist}</p>
                            </div>
                        </div>`;
                    }).join('')}
                </div>`;

            layoutContainer.innerHTML = `
                <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                    <div class="flex items-center flex-wrap">
                        <button onclick="renderKoleksi()" class="brutal-btn bg-white px-3 py-2 text-[10px] uppercase mr-3">← Semua Koleksi</button>
                        <h2 class="text-lg font-black uppercase inline-block">${title}</h2>
                        ${badge}
                    </div>
                    <div class="flex gap-2">
                        ${!isFav ? `<button onclick="openAddSongModal()" class="brutal-btn bg-[#FACC15] px-3 py-2 text-[10px] uppercase">➕ Tambah Lagu</button>
                        <button onclick="deletePlaylist('${playlistId}')" class="brutal-btn bg-red-400 px-3 py-2 text-[10px] uppercase">🗑 Hapus Koleksi</button>` : ''}
                    </div>
                </div>
                ${grid}`;
        }

        // --- MODAL: BUAT KOLEKSI BARU ---
        function openCreatePlaylistModal() {
            selectedGenre = GENRE_PRESETS[0];
            document.getElementById('newPlaylistName').value = '';
            const chipContainer = document.getElementById('genreChipContainer');
            chipContainer.innerHTML = GENRE_PRESETS.map((g, idx) => `
                <button type="button" onclick="pilihGenre(${idx})" data-genre-idx="${idx}"
                        class="genre-chip border-2 border-black font-black text-[10px] uppercase px-3 py-1.5 transition-all ${idx === 0 ? g.color + ' shadow-[3px_3px_0px_rgba(0,0,0,1)] -translate-x-0.5 -translate-y-0.5' : 'bg-white'}">
                    ${g.emoji} ${g.name}
                </button>`).join('');
            const modal = document.getElementById('createPlaylistModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function pilihGenre(idx) {
            selectedGenre = GENRE_PRESETS[idx];
            document.querySelectorAll('.genre-chip').forEach((btn, i) => {
                const g = GENRE_PRESETS[i];
                btn.className = `genre-chip border-2 border-black font-black text-[10px] uppercase px-3 py-1.5 transition-all ${i === idx ? g.color + ' shadow-[3px_3px_0px_rgba(0,0,0,1)] -translate-x-0.5 -translate-y-0.5' : 'bg-white'}`;
            });
        }
        function closeCreatePlaylistModal() {
            const modal = document.getElementById('createPlaylistModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        function submitCreatePlaylist() {
            const nameInput = document.getElementById('newPlaylistName');
            const name = nameInput.value.trim();
            if (!name) { showToast('⚠ Isi dulu nama koleksinya.'); return; }

            const playlists = getPlaylists();
            playlists.push({
                id: 'pl_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7),
                name,
                genre: selectedGenre.name,
                songs: []
            });
            savePlaylists(playlists);
            closeCreatePlaylistModal();
            showToast(`📁 Koleksi "${name}" berhasil dibuat!`);
            renderKoleksi();
        }

        // --- MODAL: TAMBAH LAGU DARI FAVORIT KE KOLEKSI AKTIF ---
        function openAddSongModal() {
            if (!activePlaylistId) return;
            const favorit = JSON.parse(localStorage.getItem('vibe_koleksi')) || [];
            const playlists = getPlaylists();
            const pl = playlists.find(p => p.id === activePlaylistId);
            if (!pl) return;

            const availableSongs = favorit.filter(s => !pl.songs.some(ps => ps.id === s.id));
            const listEl = document.getElementById('addSongList');

            if (availableSongs.length === 0) {
                listEl.innerHTML = `<p class="text-center font-black text-xs uppercase opacity-50 py-8">Semua lagu favorit sudah ada di koleksi ini, atau favoritmu masih kosong. Tambahkan lagu ke Favorit dulu lewat tombol 💖.</p>`;
            } else {
                listEl.innerHTML = availableSongs.map(s => `
                    <label class="flex items-center gap-3 border-2 border-black p-2 cursor-pointer hover:bg-lime-50 transition-colors">
                        <input type="checkbox" value="${s.id}" class="add-song-checkbox w-4 h-4 flex-shrink-0">
                        <img src="${s.cover}" class="w-10 h-10 object-cover border border-black flex-shrink-0">
                        <div class="min-w-0 flex-1">
                            <p class="font-black text-[11px] uppercase truncate">${s.title}</p>
                            <p class="text-[9px] font-bold opacity-60 uppercase truncate">${s.artist}</p>
                        </div>
                    </label>`).join('');
            }

            const modal = document.getElementById('addSongModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeAddSongModal() {
            const modal = document.getElementById('addSongModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        function submitAddSongs() {
            const favorit = JSON.parse(localStorage.getItem('vibe_koleksi')) || [];
            const checked = Array.from(document.querySelectorAll('.add-song-checkbox:checked')).map(c => c.value);
            if (checked.length === 0) { showToast('⚠ Pilih minimal satu lagu.'); return; }

            const playlists = getPlaylists();
            const pl = playlists.find(p => p.id === activePlaylistId);
            if (!pl) return;

            checked.forEach(id => {
                const song = favorit.find(s => s.id === id);
                if (song && !pl.songs.some(s => s.id === id)) pl.songs.push(song);
            });
            savePlaylists(playlists);
            closeAddSongModal();
            showToast(`✅ ${checked.length} lagu ditambahkan ke koleksi!`);
            openPlaylistDetail(activePlaylistId);
        }

        function removeSongFromPlaylist(e, playlistId, songId) {
            e.stopPropagation();
            const playlists = getPlaylists();
            const pl = playlists.find(p => p.id === playlistId);
            if (!pl) return;
            pl.songs = pl.songs.filter(s => s.id !== songId);
            savePlaylists(playlists);
            showToast('🗑 Lagu dihapus dari koleksi.');
            openPlaylistDetail(playlistId);
        }

        function deletePlaylist(playlistId) {
            if (!confirm('Hapus koleksi ini beserta seluruh isinya?')) return;
            let playlists = getPlaylists();
            playlists = playlists.filter(p => p.id !== playlistId);
            savePlaylists(playlists);
            showToast('🗑 Koleksi berhasil dihapus.');
            renderKoleksi();
        }

        function renderSkeletonGrid() {
            let cards = '';
            for (let i = 0; i < 10; i++) {
                cards += `<div class="skeleton brutal-border aspect-video w-full"></div>`;
            }
            layoutContainer.innerHTML = `<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 2xl:grid-cols-5 gap-4">${cards}</div>`;
        }

        function switchView(targetView) {
            currentView = targetView;
            const paramQuery = (targetView === 'search' && globalSearchQuery) ? `&q=${encodeURIComponent(globalSearchQuery)}` : '';
            const newUrl = window.location.pathname + '?view=' + targetView + paramQuery;
            history.pushState({view: targetView}, '', newUrl);

            if (searchInput) searchInput.value = globalSearchQuery;

            if(targetView === 'koleksi') {
                pageTitle.innerText = '💖 Koleksi Saya';
                renderKoleksi();
            } else {
                pageTitle.innerHTML = (targetView === 'trending' ? '🔥 Memuat Trending' : '✨ Memuat Beranda') +
                    ' <span class="loading-dots inline-block"><span>.</span><span>.</span><span>.</span></span>';
                renderSkeletonGrid();

                fetch(`${window.location.pathname}?ajax_view=${targetView}&q=${encodeURIComponent(globalSearchQuery)}`)
                    .then(res => res.json())
                    .then(data => {
                        pageTitle.innerText = data.title;
                        mainPlaylist = data.songs;
                        
                        if(globalSearchQuery === '' && targetView === 'search') {
                            bukaTemplateSpotify(data.songs);
                        } else {
                            bukaTemplateSearchGrid(data.songs);
                        }
                        renderHistory();
                        renderOffline();
                    });
            }
        }

        function bukaTemplateSearchGrid(songs) {
            if(songs.length === 0) {
                layoutContainer.innerHTML = `<div class="p-10 bg-white brutal-border brutal-shadow text-center font-black uppercase text-sm">Musik tidak ditemukan.</div>`;
                return;
            }
            layoutContainer.innerHTML = `
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
                    ${songs.map(s => {
                        const judulAman = s.title.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        const artisAman = s.artist.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                        return `
                            <div class="card brutal-border brutal-shadow p-3 flex flex-col justify-between" onclick="playMusic('${s.id}', '${judulAman}', '${artisAman}', '${s.cover}', false)">
                                <div class="relative w-full mb-2">
                                    <button onclick="toggleLike(event, '${s.id}', '${judulAman}', '${artisAman}', '${s.cover}')" 
                                            class="absolute top-1.5 right-1.5 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">💖</button>
                                    <div class="brutal-border overflow-hidden bg-black aspect-video w-full">
                                        <img src="${s.cover}" class="w-full h-full object-cover">
                                    </div>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-black text-xs uppercase truncate mb-0.5" title="${judulAman}">${s.title}</h3>
                                    <p class="text-[10px] font-bold opacity-70 uppercase truncate">${s.artist}</p>
                                </div>
                            </div>`;
                    }).join('')}
                </div>`;
        }

        function bukaTemplateSpotify(songs) {
            const top8 = songs.slice(0, 8);
            const mid6 = songs.slice(8, 20);
            const bottomCircle = songs.slice(14, 25);

            let htmlStr = `
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    ${top8.map(s => `
                        <div class="card brutal-border brutal-shadow-sm bg-white flex items-center h-16 overflow-hidden pr-2 relative"
                             onclick="playMusic('${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')">
                            <button onclick="toggleLike(event, '${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')" 
                                    class="absolute top-1 right-1 z-10 bg-white border-2 border-black px-1 hover:bg-pink-400 transition-colors text-xs">💖</button>
                            <img src="${s.cover}" class="h-full aspect-square object-cover brutal-border border-y-0 border-l-0 border-r-4 border-black flex-shrink-0">
                            <div class="px-3 min-w-0 flex-1 pr-6"><h4 class="font-black text-xs uppercase truncate">${s.title}</h4></div>
                        </div>`).join('')}
                </div>

                <div>
                    <div class="flex justify-between items-center mb-3">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-yellow-300 px-2 py-0.5 brutal-border transform rotate-1">Jump back in</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-black/60 bg-white border border-black px-1.5 py-0.5">Geser Samping →</span>
                    </div>
                    <div id="history-container" class="flex gap-4 overflow-x-auto pb-3 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-3">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-[#4ADE80] px-2 py-0.5 brutal-border transform -rotate-1">⬇ Tersimpan Offline</h2>
                        <span class="text-[10px] font-black uppercase tracking-wider text-black/60 bg-white border border-black px-1.5 py-0.5">Geser Samping →</span>
                    </div>
                    <div id="offline-container" class="flex gap-4 overflow-x-auto pb-3 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-black text-white px-2 py-0.5 transform -rotate-1">It's New Music Friday!</h2>
                        <span class="text-xs font-black uppercase underline cursor-pointer">Show all</span>
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        ${mid6.map(s => `
                            <div class="card brutal-border brutal-shadow p-3 flex-none w-56 snap-start flex flex-col justify-between" onclick="playMusic('${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')">
                                <div class="relative w-full mb-2">
                                    <button onclick="toggleLike(event, '${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')" 
                                            class="absolute top-1.5 right-1.5 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">💖</button>
                                    <div class="brutal-border overflow-hidden aspect-square bg-black w-full"><img src="${s.cover}" class="w-full h-full object-cover"></div>
                                </div>
                                <div class="min-w-0">
                                    <h3 class="font-black text-xs uppercase truncate mb-0.5">${s.title}</h3>
                                    <p class="text-[10px] font-bold opacity-60 uppercase truncate">${s.artist}</p>
                                </div>
                            </div>`).join('')}
                    </div>
                </div>

                <div>
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-xl font-black uppercase tracking-tight bg-white px-2 py-0.5 brutal-border">Recents</h2>
                        <span class="text-xs font-black uppercase underline cursor-pointer">Show all</span>
                    </div>
                    <div class="flex gap-4 overflow-x-auto pb-4 pt-1 snap-x snap-mandatory custom-v-scrollbar">
                        ${bottomCircle.map(s => `
                            <div class="card brutal-border brutal-shadow p-3 flex-none w-56 snap-start flex flex-col items-center text-center" onclick="playMusic('${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')">
                                <div class="relative mb-2">
                                    <button onclick="toggleLike(event, '${s.id}', '${s.title.replace(/'/g, "\\'")}', '${s.artist.replace(/'/g, "\\'")}', '${s.cover}')" 
                                            class="absolute top-0 right-0 z-10 bg-white border-2 border-black p-1 hover:bg-pink-400 transition-colors text-xs">💖</button>
                                    <div class="brutal-border rounded-full overflow-hidden aspect-square bg-black w-24 h-24"><img src="${s.cover}" class="w-full h-full object-cover"></div>
                                </div>
                                <div class="w-full min-w-0">
                                    <h3 class="font-black text-xs uppercase truncate">${s.artist}</h3>
                                    <p class="text-[9px] font-bold opacity-50 uppercase mt-0.5">Artist</p>
                                </div>
                            </div>`).join('')}
                    </div>
                </div>`;
            
            layoutContainer.innerHTML = htmlStr;
            renderHistory(); // Refresh element history setelah template beranda dibuat
            renderOffline(); // Refresh daftar lagu tersimpan offline
        }

        let searchTimer;
        if(searchInput) {
            function jalankanPencarianAJAX(kataKunci) {
                globalSearchQuery = kataKunci;
                currentView = 'search';
                pageTitle.innerHTML = '🔍 Mencari <span class="loading-dots inline-block"><span>.</span><span>.</span><span>.</span></span>';
                renderSkeletonGrid();

                fetch(`${window.location.pathname}?ajax_view=search&q=${encodeURIComponent(kataKunci)}`)
                    .then(response => response.json())
                    .then(data => {
                        pageTitle.innerText = data.title;
                        mainPlaylist = data.songs;
                        
                        if(kataKunci === '') {
                            bukaTemplateSpotify(data.songs);
                        } else {
                            bukaTemplateSearchGrid(data.songs);
                        }
                        
                        const newUrl = window.location.pathname + '?view=search' + (kataKunci ? `&q=${encodeURIComponent(kataKunci)}` : '');
                        history.replaceState({view: 'search'}, '', newUrl);
                    });
            }

            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimer);
                const q = this.value.trim();
                searchTimer = setTimeout(() => { jalankanPencarianAJAX(q); }, 700);
            });

            searchInput.addEventListener('keydown', function(e) {
                if(e.key === 'Enter') {
                    clearTimeout(searchTimer);
                    jalankanPencarianAJAX(this.value.trim());
                }
            });
        }

        window.addEventListener('popstate', function(e) {
            switchView(e.state?.view || 'search');
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeFullscreenPlayer();
                closeCreatePlaylistModal();
                closeAddSongModal();
            }
        });

        // Tutup modal jika area gelap di luar kotak modal diklik
        document.getElementById('createPlaylistModal').addEventListener('click', function(e) {
            if (e.target === this) closeCreatePlaylistModal();
        });
        document.getElementById('addSongModal').addEventListener('click', function(e) {
            if (e.target === this) closeAddSongModal();
        });
        
        // Panggil render riwayat pertama kali saat dokumen siap,
        // dan langsung tampilkan view yang diminta lewat URL (?view=koleksi / ?view=trending)
        document.addEventListener('DOMContentLoaded', () => {
            renderHistory();
            if (currentView === 'koleksi' || currentView === 'trending') {
                switchView(currentView);
            }
        });
    </script>
</body>
</html>