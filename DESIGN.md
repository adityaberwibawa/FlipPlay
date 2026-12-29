# FlipPlay Design Direction

Design Read: **katalog media publik + Creator Studio** untuk pengguna web Indonesia, bahasa visual **galeri sinema gelap editorial** (dark cinema gallery), dial **ENERGY 2 / RHYTHM 2 / MOTION 1**.

## Identitas

FlipPlay adalah rak filmografi digital: cover dan judul media adalah bintangnya, antarmuka hanya bingkai gelap yang tenang di sekelilingnya. Motif identitas: **judul serif editorial + aksen kuning marquee bioskop** yang dipakai hemat hanya di titik fokus.

- **Theme gelap**: dipilih karena konten utama adalah cover media berwarna; kanvas gelap netral membuat cover terbaca tanpa bersaing (keputusan produk + arahan pengguna saat perencanaan).
- **Tanpa gradient, glow, glassmorphism, dan radial orb**: semua efek dekoratif dihapus agar warna cover tetap menjadi satu-satunya warna besar di layar.

## Palette (2 core netral + 1 aksen)

| Token | Nilai | Alasan satu baris |
| --- | --- | --- |
| `--bg` (Ink) | `#0b0e13` | Kanvas gelap netral agar cover media menonjol. |
| `--surface` | `#141922` | Pemisah kartu/panel dari kanvas tanpa bayangan atau blur. |
| `--surface-2` | `#1b222d` | Elevasi satu tingkat untuk hover, input, dan panel sekunder. |
| `--line` | `rgba(255,255,255,0.1)` | Garis batas dekoratif tipis untuk kartu. |
| `--line-strong` | `#5d6a7e` | Batas kontrol form/tombol sekunder dengan kontras non-teks >= 3:1. |
| `--text` (Paper) | `#f2ede3` | Teks utama hangat seperti kertas program film, kontras tinggi di semua permukaan. |
| `--muted` | `#a6adba` | Metadata dan teks sekunder, kontras >= 7:1 di `--bg` dan `--surface`. |
| `--accent` (Marquee Gold) | `#e9b44c` | Satu-satunya aksen, merujuk lampu marquee bioskop; dipakai hanya untuk tombol utama, link, penanda nav aktif, dan focus ring. |
| `--accent-ink` | `#1a1408` | Teks gelap di atas aksen untuk kontras >= 9:1. |
| `--danger` / `--danger-text` | `#b3262f` / `#ffc2c5` | Hanya untuk aksi destruktif dan pesan error (status fungsional). |
| `--success-text` | `#a7e3c3` | Hanya untuk notifikasi sukses (status fungsional). |

Tidak ada warna dekoratif lain: label tipe dan akses memakai tag netral, badge premium tidak memakai aksen.

## Typography

- **Display (h1, h2, h3, nama media)**: `Georgia, 'Times New Roman', serif`. Alasan: karakter editorial program film/bioskop, membedakan FlipPlay dari UI sans default, nol dependensi webfont.
- **Body & kontrol**: system sans stack. Alasan: keterbacaan form dan label di semua OS tanpa unduhan font.
- Tanpa uppercase ber-tracking lebar dan tanpa monospace dekoratif.

## Radius, Elevation, Motion

- Radius: `4px` tag/badge, `8px` kontrol (tombol, input, nav), `12px` kartu/panel/modal. Alasan: hierarki bentuk yang jelas, bukan pill seragam.
- Elevation: semua permukaan datar dengan garis batas; bayangan hanya pada dialog modal (lapisan di atas konten). Tidak ada glow.
- Motion: hanya hover/focus/active transition (MOTION 1); hormati `prefers-reduced-motion`. Tidak ada animasi loop atau parallax.

## Keputusan Layout (R-31)

- **Hero kiri-rata**: headline serif + form pencarian sebagai satu-satunya fokus; tanpa badge eyebrow dan tanpa orb latar.
- **Grid kartu media seragam**: semua Media adalah item katalog yang setara dan dibandingkan seperti filmografi, bukan feature card marketing; tidak ada fitur unggulan.
- **Creator Studio memakai grid kartu yang sama** dengan aksi Ubah/Hapus; pengelolaan terjadi di route terpisah, bukan dashboard sidebar+statistik.
- **Auth satu panel**: register/login adalah tugas tunggal, tanpa layout marketing.
- **Footer satu baris**: hanya identitas proyek dan stack, tanpa kolom tautan template.
- **State**: loading menyebut apa yang dimuat, empty state menyebut sebab + aksi, error state menampilkan pesan + tombol "Muat ulang".
- **Logo**: wordmark teks "FlipPlay" + favicon huruf "F" dalam serif sebagai placeholder jujur (R-23), bukan ikon hasil asumsi.
