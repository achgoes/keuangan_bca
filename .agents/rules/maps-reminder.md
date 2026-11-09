---
trigger: always_on
description: Pengingat otomatis bagi AI untuk selalu merujuk ke maps.md agar tidak melakukan scan ulang file proyek.
---

# Pengingat Konteks Proyek (MoneyNote)

1. **Gunakan `maps.md` Sebagai Peta Utama**:
   - Sebelum memeriksa kode atau skema database, rujuk ke [`maps.md`](../../maps.md) di root proyek.
   - `maps.md` memuat skema lengkap database `dbku` (`myuserv2`, `keuangan`, `pinjam`), aturan session/cookie (`session_helper.php`), kontrak parameter `GET`/`POST`, serta **peta rentang baris (Line Map)** untuk seluruh file PHP.
2. **Hindari Scan Berulang (Strict Scope)**:
   - Gunakan nomor baris pada bagian **Peta File & Rentang Baris (Line Map)** di `maps.md` untuk membaca (`read_file`) langsung pada baris target (blok PHP/SQL, CSS, HTML Tabel/Modal, atau JS) tanpa memindai ulang file lain yang tidak relevan.
3. **Sinkronisasi Peta**:
   - Jika melakukan perubahan besar yang menambah/menghapus kolom database atau menggeser struktur utama file, perbarui informasi terkait di `maps.md`.
