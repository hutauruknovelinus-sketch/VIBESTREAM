<?php
/**
 * trending.php
 * Halaman ini dijadikan alias/redirect ke tampilan "Trending" di dalam aplikasi utama (beranda.php).
 * Alasan: seluruh mesin pemutar musik (player, lirik, riwayat, offline) hidup di beranda.php sebagai SPA.
 * Dengan redirect ini, kartu lagu di halaman Trending bisa benar-benar diputar (bukan cuma alert),
 * dan tetap mendapatkan fitur lirik lagu otomatis.
 */
header("Location: beranda.php?view=trending");
exit();
