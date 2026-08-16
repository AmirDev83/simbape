import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
    ],
    server: {
        // Diakses jg dari IP LAN (mis. 192.168.1.6:8002), bukan cuma
        // localhost -- default Vite cuma bind ke loopback & CORS ketat,
        // jadi browser di alamat LAN diblok total (2026-08-09, ditemukan
        // user: confirmHapus is not defined krn app.js gak kebaca).
        // `origin` WAJIB diisi alamat yg BISA di-fetch browser -- kalau
        // cuma `host: '0.0.0.0'` tanpa ini, Laravel nulis "0.0.0.0" apa
        // adanya ke public/hot, yg bukan alamat valid utk browser connect.
        host: '0.0.0.0',
        cors: true,
        origin: 'http://192.168.1.6:5173',
    },
});
