# purAIkerto

Portal berita dan informasi lokal **Banyumas & Purwokerto** ([puraikerto.my.id](https://puraikerto.my.id/)) dengan tampilan bertema Vice City / GTA VI, dibangun dengan halaman utama statis dan rendering PHP 8.5 SSR untuk halaman kanal serta artikel permanen.

## 4 Kanal Utama

- **01 · RADAR** (`/radar/`) — Koran & media berita lokal Banyumas (`koran banyumas`)
- **02 · SIGNAL** (`/signal/`) — Informasi kampus Purwokerto & sekolah (`kampus & sekolah`)
- **03 · PULSE** (`/pulse/`) — Pembaruan Pemkab Banyumas, wisata, dan kuliner (`pemkab banyumas`)
- **04 · TRACKER** (`/tracker/`) — Pantauan aduan warga & harga komoditas pasar (`aduan & harga pasar`)

## Arsitektur Ringkas

- **Home (`index.html`)**: Halaman depan statis dengan 4 panel kanal, daftar berita utama, quick reader modal, dan pencarian cepat (`assets/main.js`, `assets/style.css`).
- **Halaman Kanal (`/{kanal}/`)**: Wrapper tipis `{radar,signal,pulse,tracker}/index.php` yang memanggil `channel.php` untuk merender daftar artikel per kanal secara dinamis dari `data/posts.json`.
- **Artikel Permanen (`/{kanal}/{slug}/`)**: Ditangani oleh `post.php` via rewrite Nginx, lengkap dengan canonical URL, Open Graph/Twitter meta, breadcrumb, isi artikel, tag, dan artikel terkait.
- **Data Terpusat (`data/posts.json`)**: Disimpan di direktori privat `/data/` yang hanya dibaca PHP di sisi server dan diblokir (`404`) dari akses HTTP langsung oleh Nginx.

## Struktur Proyek

```text
.
├── index.html          # Halaman utama portal
├── 404.html            # Halaman not found
├── channel.php         # Template SSR halaman kanal
├── post.php            # Template SSR halaman artikel permanen
├── assets/
│   ├── favicon.svg
│   ├── main.js
│   └── style.css
├── data/
│   └── posts.json      # Sumber data artikel (privat, diblokir Nginx)
├── radar/index.php     # Entry point kanal 01 · RADAR
├── signal/index.php    # Entry point kanal 02 · SIGNAL
├── pulse/index.php     # Entry point kanal 03 · PULSE
└── tracker/index.php   # Entry point kanal 04 · TRACKER
```

## Contoh Konfigurasi Nginx

```nginx
# Blokir akses publik ke direktori data JSON
location ^~ /data/ {
    deny all;
    return 404;
}

# Routing artikel permanen: /{kanal}/{slug}/ -> post.php
location ~ ^/(radar|signal|pulse|tracker)/([a-z0-9-]+)/?$ {
    rewrite ^/(radar|signal|pulse|tracker)/([a-z0-9-]+)/?$ /post.php?channel=$1&slug=$2 last;
}
```

## Lisensi

Proyek ini menggunakan lisensi MIT — lihat [LICENSE](LICENSE).
