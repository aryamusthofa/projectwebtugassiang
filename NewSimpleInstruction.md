# Rekap Instruksi

Proyek ini dilengkapi dengan fungsionalitas pengalih tema (theme switcher) yang memungkinkan pengguna untuk memilih dari enam tema yang tersedia:

1.  **Minimalist** (default): Tampilan bersih dengan warna putih/abu-abu dan font Inter.
2.  **Cyberpunk**: Latar belakang gelap dengan aksen neon pink/biru dan font Courier.
3.  **Dark**: Tema gelap dengan teks putih lembut untuk kenyamanan mata.
4.  **Light**: Kontras tinggi dengan latar putih dan teks hitam.
5.  **RGB**: Tema gaming dengan border dan gradien animasi.
6.  **Vintage**: Tampilan retro dengan latar belakang sepia/beige dan font serif.

## Implementasi Teknis

- **Kontrol Tema**: Tema dikontrol melalui **Variabel CSS** dan atribut `data-theme` pada tag `<body>`.
- **File CSS**: Seluruh kode CSS untuk tema-tema ini berada dalam satu file: `assets/css/style.css`.
- **Pengaktifan**: Tema diaktifkan dengan mengubah nilai atribut `data-theme` pada `<body>`, contohnya: `<body data-theme="cyberpunk">`.
