# 📚 Project D7 – Aplikasi Manajemen Data Siswa Berbasis Database

## 🎯 Tujuan Project
Membangun aplikasi manajemen data siswa berbasis web menggunakan PHP dan database MySQL. Aplikasi digunakan untuk mengelola data siswa secara terstruktur, aman, dan efisien.

---

## 🧠 Peran AI / Asisten Pengembang
AI bertindak sebagai asisten developer untuk:
- Mendesain struktur database
- Mengembangkan backend (CRUD)
- Membuat UI sederhana (dark theme, mobile-friendly)
- Menambahkan validasi data
- Merapikan struktur kode dan folder project

---

## 🛠️ Teknologi yang Digunakan
- Bahasa: PHP  
- Database: MySQL / MariaDB  
- Server: Apache / PHP Built-in Server (`php artisan serve` jika pakai Laravel/WinterCMS)  
- Frontend: HTML, CSS (dark theme)  
- Tools: phpMyAdmin, VS Code, Replit (opsional)

---

## 📌 Fitur Wajib (Scope Pekerjaan)
AI harus mengerjakan fitur berikut:

1. **Manajemen Data Siswa (CRUD)**
   - Tambah data siswa  
   - Lihat daftar siswa  
   - Edit data siswa  
   - Hapus data siswa  

2. **Validasi Data**
   - NISN atau kode siswa harus unik  
   - Tidak boleh ada data siswa dobel  

3. **Pencarian & Filter**
   - Pencarian berdasarkan nama atau NISN  

4. **Tampilan UI**
   - Dark theme  
   - Layout sederhana dan rapi  
   - Mobile-friendly (responsive)  

5. **Keamanan Dasar**
   - Validasi input form  
   - Mencegah duplikasi data  

---

## 🗂️ Struktur Folder (Contoh)
```bash
/project
  ├── config.php
  ├── index.php
  ├── tambah.php
  ├── edit.php
  ├── hapus.php
  ├── assets/
  │     └── css/
  │           └── style.css
  └── README.md
