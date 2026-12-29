# SvelteKit SPA dan auth localStorage

Frontend FlipPlay memakai JWT yang disimpan di localStorage, sementara SSR default SvelteKit tidak bisa membaca localStorage saat render server. Karena itu SvelteKit dijalankan sebagai SPA murni (`ssr = false`, `@sveltejs/adapter-static` dengan `fallback: 'index.html'`) sehingga route guard dan seluruh fetch berjalan di client. Pendekatan SSR + cookie ditolak karena mengubah kontrak autentikasi berbasis Bearer token yang sudah ada di API.
