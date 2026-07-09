<?php
/**
 * koleksi.php
 * Halaman ini dijadikan alias/redirect ke tampilan "Koleksi" di dalam aplikasi utama (beranda.php).
 * Alasan: seluruh mesin pemutar musik (player, lirik, riwayat, offline) hidup di beranda.php sebagai SPA.
 * Dengan redirect ini, kartu lagu di halaman Koleksi bisa benar-benar diputar (bukan cuma alert),
 * dan tetap mendapatkan fitur playlist/genre serta lirik lagu terbaru secara otomatis.
 */
header("Location: beranda.php?view=koleksi");
exit();
