/**
 * Bundel JS dashboard pelanggan.
 * Dimuat oleh resources/views/layouts/dashboard.blade.php
 *
 * Tidak meng-import ./bootstrap (axios): semua permintaan memakai fetch() di dashboard/komponen.js.
 */
import './dashboard/komponen'; // harus di-import SEBELUM Alpine.start() supaya Alpine.data() terdaftar

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();
