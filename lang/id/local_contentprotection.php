<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.
//
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// but WITHOUT ANY WARRANTY; without even the implied warranty of
//
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Indonesian strings.
 *
 * @package    local_contentprotection
 * @copyright  2026 aziznrrn
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


defined('MOODLE_INTERNAL') || die();

$string['allevents'] = 'Semua peristiwa';
$string['allusers'] = 'Semua pengguna';
$string['applymode'] = 'Course yang diproteksi';
$string['applymode_all'] = 'Semua course';
$string['applymode_categories'] = 'Hanya kategori terpilih';
$string['applymode_courses'] = 'Hanya course terpilih';
$string['applymode_desc'] = 'Proteksi hanya aktif pada halaman course. Pilih semua course, kategori/course tertentu, atau hanya aktivitas SCORM. Halaman di luar course (dasbor, profil, admin, beranda) tidak pernah diproteksi.';
$string['applymode_scorm'] = 'Hanya aktivitas SCORM';
$string['categories'] = 'Kategori';
$string['categories_desc'] = 'Pilih kategori berdasarkan nama (gunakan kotak pencarian untuk menyaring). Digunakan saat "Hanya kategori terpilih".';
$string['clearlogs'] = 'Hapus semua log';
$string['clearlogsconfirm'] = 'Hapus semua catatan log pelanggaran? Tidak dapat dibatalkan.';
$string['clearlogsdone'] = 'Semua log dihapus.';
$string['col_course'] = 'Course';
$string['col_detail'] = 'Detail';
$string['col_event'] = 'Peristiwa';
$string['col_ip'] = 'IP';
$string['col_time'] = 'Waktu';
$string['col_user'] = 'Pengguna';
$string['courses'] = 'Course';
$string['courses_desc'] = 'Pilih course berdasarkan nama (gunakan kotak pencarian untuk menyaring). Digunakan saat "Hanya course terpilih".';
$string['devtools_action'] = 'Respons Developer Tools';
$string['devtoolsaction_blur'] = 'Buramkan seluruh halaman';
$string['devtoolsaction_logout'] = 'Logout otomatis';
$string['devtoolsaction_none'] = 'Tidak ada aksi';
$string['devtoolsaction_redirect'] = 'Arahkan ke Dashboard';
$string['devtoolsaction_warn'] = 'Hanya tampilkan peringatan';
$string['devtoolsdetect'] = 'Deteksi Developer Tools';
$string['devtoolsdetect_desc'] = 'Deteksi upaya (best-effort). Pilih respons saat Developer Tools terdeteksi terbuka.';
$string['disabledragimage'] = 'Nonaktifkan drag gambar';
$string['disablerightclick'] = 'Nonaktifkan klik kanan (context menu)';
$string['disableselection'] = 'Nonaktifkan seleksi teks';
$string['disableshortcuts'] = 'Nonaktifkan shortcut keyboard';
$string['disableshortcuts_desc'] = 'Pilih shortcut yang diblokir.';
$string['enable'] = 'Aktifkan perlindungan konten';
$string['enable_desc'] = 'Saklar utama. Jika nonaktif, tidak ada proteksi atau watermark yang disisipkan.';
$string['event_contextmenu'] = 'Percobaan klik kanan';
$string['event_copy'] = 'Percobaan copy';
$string['event_cut'] = 'Percobaan cut';
$string['event_devtools'] = 'DevTools dibuka';
$string['event_drag'] = 'Percobaan drag gambar';
$string['event_f12'] = 'F12 ditekan';
$string['event_paste'] = 'Percobaan paste';
$string['event_print'] = 'Percobaan print';
$string['event_save'] = 'Percobaan save';
$string['event_screenshot'] = 'Percobaan screenshot';
$string['event_select'] = 'Percobaan seleksi';
$string['event_selectall'] = 'Percobaan select all';
$string['event_viewsource'] = 'Percobaan view source';
$string['filter_event'] = 'Saring berdasar peristiwa';
$string['filter_user'] = 'Saring berdasar pengguna';
$string['jswarning_devtools'] = 'Developer Tools dinonaktifkan pada halaman ini.';
$string['jswarning_screenshot'] = 'Screenshot tidak diperbolehkan pada halaman ini. Aktivitas ini dicatat.';
$string['logenabled'] = 'Catat percobaan pelanggaran';
$string['logenabled_desc'] = 'Rekam klik kanan, shortcut, DevTools, dan pelanggaran seleksi ke log yang dapat dilaporkan.';
$string['logreport'] = 'Log pelanggaran perlindungan konten';
$string['logretention'] = 'Retensi log (hari)';
$string['logretention_desc'] = 'Log lebih lama dari ini dihapus oleh tugas harian. 0 = simpan selamanya.';
$string['movingwatermark'] = 'Watermark bergerak';
$string['movingwatermark_desc'] = 'Watermark berpindah posisi setiap beberapa detik agar sulit dihapus melalui Inspect Element.';
$string['nologs'] = 'Tidak ada pelanggaran tercatat.';
$string['pluginname'] = 'Perlindungan Konten';
$string['privacy:reason'] = 'Plugin ini mencatat percobaan pelanggaran proteksi konten (id pengguna, course, jenis peristiwa, IP, waktu) sebagai catatan audit/keamanan berdasarkan kepentingan yang sah; data ini tidak diekspor atau dihapus melalui API privasi.';

$string['protectadmins'] = 'Terapkan proteksi pada admin juga';
$string['protectadmins_desc'] = 'Memungkinkan admin mempratinjau proteksi dan watermark seperti yang dilihat pengguna, tanpa berganti akun. Default nonaktif.';
$string['protectedroles'] = 'Role yang diproteksi';
$string['protectedroles_desc'] = 'Proteksi hanya berlaku untuk pengguna dengan salah satu role terpilih pada konteks saat ini. Hilangkan centang agar role tersebut tidak diproteksi (mis. administrator, manager, teacher).';
$string['reportlink'] = 'Buka laporan log pelanggaran';
$string['sc_copy'] = 'Copy (Ctrl+C)';
$string['sc_cut'] = 'Cut (Ctrl+X)';
$string['sc_devtools'] = 'DevTools (Ctrl+Shift+I / J / C)';
$string['sc_f12'] = 'DevTools (F12)';
$string['sc_paste'] = 'Paste (Ctrl+V)';
$string['sc_print'] = 'Print (Ctrl+P)';
$string['sc_save'] = 'Save (Ctrl+S)';
$string['sc_selectall'] = 'Select all (Ctrl+A)';
$string['sc_viewsource'] = 'View source (Ctrl+U)';
$string['scope'] = 'Target seleksi teks';
$string['scope_all'] = 'Seluruh halaman';
$string['scope_course'] = 'Area konten course';
$string['scope_desc'] = 'Elemen halaman mana yang seleksi teksnya diblokir. Hanya berlaku jika "Nonaktifkan seleksi teks" diaktifkan.';
$string['scope_labelpage'] = 'Modul Label / Page';
$string['screenshotdetect'] = 'Peringatan screenshot (eksperimental)';
$string['screenshotdetect_desc'] = 'Best-effort: menampilkan peringatan berlapis saat tombol PrintScreen terdeteksi. Shortcut screenshot browser/OS tidak dapat dideteksi, sehingga ini hanya aktif pada tombol PrintScreen fisik.';
$string['setting_features'] = 'Fitur proteksi';
$string['setting_general'] = 'Umum';
$string['setting_logging'] = 'Pencatatan';
$string['setting_watermark'] = 'Watermark';
$string['setting_where'] = 'Lokasi penerapan proteksi';

$string['task_purge'] = 'Hapus log perlindungan konten lama';
$string['watermark'] = 'Watermark dinamis';

$string['watermark_interval'] = 'Interval reposisi (detik)';
$string['watermark_interval_desc'] = 'Seberapa sering watermark berpindah posisi. 0 = tidak bergerak.';
$string['watermark_showdatetime'] = 'Tampilkan tanggal/jam';
$string['watermark_showemail'] = 'Tampilkan email';
$string['watermark_showip'] = 'Tampilkan alamat IP';
$string['watermark_showname'] = 'Tampilkan nama';
