# Codebase & Model Map - MoneyNote (`keuangan`)

> **Instruksi untuk AI Agent:**
> File `maps.md` ini adalah **peta referensi utama (Single Source of Truth)** untuk proyek **MoneyNote** (`D:\My_Project\keuangan`).
> Gunakan peta baris (*line ranges*), skema database, kontrak parameter `GET`/`POST`, dan ID elemen DOM di dokumen ini untuk langsung menuju file dan baris target **tanpa perlu melakukan scan ulang ke seluruh repositori**.

---

## 1. Gambaran Umum Proyek & Stack

- **Nama Aplikasi**: MoneyNote (Dokumentasi Keuangan)
- **Arsitektur**: Native PHP (Prosedural + MySQLi) dengan HTML5, Vanilla CSS (Dark Theme), Vanilla JavaScript, FontAwesome 6, Google Fonts (`Open Sans`), dan Chart.js.
- **Database**: MySQL / MariaDB (`dbku` pada `100.10.10.100:3306` di [`koneksi.php`](./koneksi.php)).
- **Kustomisasi Agent (`.agents/skills/`)**:
  - [`antislop`](./.agents/skills/antislop/SKILL.md)
  - [`bahasa-indonesia`](./.agents/skills/bahasa-indonesia/SKILL.md)
  - [`focused-coding`](./.agents/skills/focused-coding/SKILL.md)
  - [`unslop`](./.agents/skills/unslop/SKILL.md)

---

## 2. Skema Model & Database (`dbku`)

### 2.1 Entity-Relationship Diagram (ERD)

Relasi antar-tabel bersifat logis (*application-level join/filter*) melalui kolom `user_id` yang mengacu ke `myuserv2.id`.

```mermaid
erDiagram
    MYUSERV2 ||--o{ KEUANGAN : "user_id"
    MYUSERV2 ||--o{ PINJAM : "user_id"

    MYUSERV2 {
        int id PK "AUTO_INCREMENT"
        char_10 user "Username unik (dicek via SELECT)"
        char_10 password "Plain-text (rename dari kolom pass)"
        varchar_20 role "NOT NULL DEFAULT 'user' ('admin' | 'user')"
    }

    KEUANGAN {
        int id PK "AUTO_INCREMENT"
        int user_id FK "NOT NULL -> myuserv2.id"
        date tanggal "NOT NULL (YYYY-MM-DD)"
        varchar_255 keterangan "NOT NULL"
        bigint uang_masuk "DEFAULT 0 (bernilai > 0 jika pemasukan)"
        bigint uang_keluar "DEFAULT 0 (bernilai > 0 jika pengeluaran)"
    }

    PINJAM {
        int id PK "AUTO_INCREMENT"
        int user_id FK "NOT NULL -> myuserv2.id"
        date tanggal "NOT NULL (YYYY-MM-DD)"
        varchar_255 keterangan "NULLABLE (required di HTML)"
        enum asal_pinjam "NOT NULL ('Orang','Bank Jago','Bank BCA','Bank SeaBank','Bank BRI','DANA','GoPay')"
        bigint jumlah "NULLABLE (divalidasi >= 1 di PHP & JS)"
    }
```

### 2.2 Rincian Struktur Tabel

#### A. Tabel `myuserv2` (Autentikasi & Manajemen User)
| Kolom | Tipe | Atribut | Catatan Teknis |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY AUTO_INCREMENT` | Disimpan ke `$_SESSION['user_id']` saat login. |
| `user` | `CHAR(10)` | - | Username login. Dicek duplikat di [`proses_daftar.php`](./proses_daftar.php) & [`proses_edit_user.php`](./proses_edit_user.php). |
| `password` | `CHAR(10)` | - | Password plain-text (di-rename dari `pass` pada [`sql-command-keuangan.sql`](./sql-command-keuangan.sql)). |
| `role` | `VARCHAR(20)` | `NOT NULL DEFAULT 'user'` | Nilai: `'admin'` atau `'user'`. |

#### B. Tabel `keuangan` (Transaksi Uang Masuk & Uang Keluar)
| Kolom | Tipe | Atribut | Catatan Teknis |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY AUTO_INCREMENT` | Dikirim sebagai `id_keuangan` saat edit. |
| `user_id` | `INT(20)` | `NOT NULL` | Filter wajib `WHERE user_id = '$user_id'` di semua halaman transaksi/laporan. |
| `tanggal` | `DATE` | `NOT NULL` | Format `YYYY-MM-DD`. |
| `keterangan` | `VARCHAR(255)` | `NOT NULL` | Deskripsi sumber pemasukan atau keperluan pengeluaran. |
| `uang_masuk` | `BIGINT` | `DEFAULT 0` | Diisi nominal `>= 1` dan `uang_keluar = 0` pada modul [`uang_masuk.php`](./uang_masuk.php). |
| `uang_keluar` | `BIGINT` | `DEFAULT 0` | Diisi nominal `>= 1` dan `uang_masuk = 0` pada modul [`uang_keluar.php`](./uang_keluar.php). |

#### C. Tabel `pinjam` (Catatan Pinjaman)
| Kolom | Tipe | Atribut | Catatan Teknis |
| :--- | :--- | :--- | :--- |
| `id` | `INT` | `PRIMARY KEY AUTO_INCREMENT` | Dikirim sebagai `id_pinjam` saat edit. |
| `user_id` | `INT(20)` | `NOT NULL` | Filter wajib `WHERE user_id = '$user_id'`. |
| `tanggal` | `DATE` | `NOT NULL` | Format `YYYY-MM-DD`. |
| `keterangan` | `VARCHAR(255)` | `NULL` | Keperluan pinjaman. |
| `asal_pinjam` | `ENUM` | `NOT NULL` | Nilai valid: `'Orang'`, `'Bank Jago'`, `'Bank BCA'`, `'Bank SeaBank'`, `'Bank BRI'`, `'DANA'`, `'GoPay'`. |
| `jumlah` | `BIGINT` | `NULL` | Nominal pinjaman (`>= 1`). Tidak digabung ke perhitungan saldo tabel `keuangan`. |

### 2.3 DDL SQL Bersih (Konsolidasi)
```sql
CREATE TABLE myuserv2 (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user CHAR(10),
    password CHAR(10),
    role VARCHAR(20) NOT NULL DEFAULT 'user'
);

CREATE TABLE keuangan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT(20) NOT NULL,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255) NOT NULL,
    uang_masuk BIGINT DEFAULT 0,
    uang_keluar BIGINT DEFAULT 0
);

CREATE TABLE pinjam (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT(20) NOT NULL,
    tanggal DATE NOT NULL,
    keterangan VARCHAR(255),
    asal_pinjam ENUM('Orang', 'Bank Jago', 'Bank BCA', 'Bank SeaBank', 'Bank BRI', 'DANA', 'GoPay') NOT NULL,
    jumlah BIGINT
);
```

---

## 3. Model Logika Bisnis & Rumus Agregasi

1. **Aturan Input Nominal (`uang_masuk`, `uang_keluar`, `pinjam`)**:
   - Validasi Backend (PHP): `$jumlah = floatval($jumlah_raw);` wajib `$jumlah >= 1` dan `strpos(strval($jumlah_raw), '-') === false`. Jika gagal, redirect dengan `?status=invalid_value`.
   - Validasi Frontend (JS): Blokir tombol `-`, `e`, `E` pada `keydown` serta validasi `submit` form.
2. **Rumus Saldo Terakhir / Sisa Uang Kumulatif**:
   - Digunakan di [`dashboard.php`](./dashboard.php), [`riwayat.php`](./riwayat.php), [`export_excel.php`](./export_excel.php), dan [`export_pdf.php`](./export_pdf.php).
   - Query:
     ```sql
     SELECT (SUM(uang_masuk) - SUM(uang_keluar)) AS saldo_terakhir
     FROM keuangan
     WHERE user_id = '$user_id' AND tanggal <= '$tanggalAkhir'
     ```
   - Bersifat **kumulatif dari awal waktu hingga akhir periode terpilih** (`$tanggalAkhirBulan` atau `$tanggalAkhir`), bukan hanya selisih bulan berjalan.
3. **Rumus Pengelompokan Grafik di [`dashboard.php`](./dashboard.php)**:
   - **Grafik Tahunan (`keuanganChart` - Line)**: `GROUP BY MONTH(tanggal)` untuk `YEAR(tanggal) = '$tahun'`, indeks array `1..12`.
   - **Grafik Mingguan (`weeklyChart` - Bar)**: `GROUP BY DAY(tanggal)` untuk bulan/tahun terpilih (`periode_minggu`), dipetakan ke Minggu `1..5` dengan rumus:
     `$week = min(5, ceil($row['hari'] / 7));`
     *(Tgl 1-7 = M1, 8-14 = M2, 15-21 = M3, 22-28 = M4, 29-31 = M5)*.
   - **Grafik Harian (`dailyChart` - Line)**: `GROUP BY DAY(tanggal)` untuk bulan/tahun `periode_minggu`, indeks array `1..$jumlahHari` (`date('t')`).

---

## 4. Model State Sesi, Cookie, & Otorisasi (RBAC)

Dikelola terpusat di [`session_helper.php`](./session_helper.php) dengan durasi timeout **600 detik (10 menit)**:

- **Variabel `$_SESSION`**:
  - `$_SESSION['login']` (`bool`): `true` jika terautentikasi.
  - `$_SESSION['user_id']` (`int`): ID dari `myuserv2.id`.
  - `$_SESSION['username']` (`string`): Username dari `myuserv2.user`.
  - `$_SESSION['role']` (`string`): `'admin'` atau `'user'`.
  - `$_SESSION['last_activity']` (`int`): Timestamp aktivitas terakhir; jika `time() - last_activity > 600`, sesi dihancurkan dan redirect ke `index.php?error=expired`.
- **Variabel `$_COOKIE` (Auto-Save Session 10 Menit)**:
  - `remember_user_id`, `remember_username`, `remember_role`, `remember_login_time`.
  - Merestorasi `$_SESSION` secara otomatis jika sesi PHP habis tetapi umur cookie `<= 600` detik.
- **Otorisasi Role (`admin` vs `user`)**:
  - Menu **Users** (`users.php`) di sidebar hanya dirender jika `strtolower($_SESSION['role']) === 'admin'`.
  - Halaman [`users.php`](./users.php), [`proses_edit_user.php`](./proses_edit_user.php), dan [`hapus_user.php`](./hapus_user.php) memvalidasi role `admin` di awal script; jika bukan `admin`, langsung redirect ke `dashboard.php`.
  - Proteksi *Self-Delete*: Admin tidak bisa menghapus akunnya sendiri yang sedang login (`$id == $_SESSION['user_id']` di [`hapus_user.php`](./hapus_user.php)).

---

## 5. Peta File & Rentang Baris (Line Map)

Gunakan tabel di bawah ini untuk langsung membaca (`read_file`) baris yang relevan tanpa membaca keseluruhan file:

### 5.1 File Konfigurasi, Auth, & Manajemen User

| File | Total Baris | Peta Bagian & Rentang Baris |
| :--- | :---: | :--- |
| [`koneksi.php`](./koneksi.php) | 16 | **L1-16**: Koneksi `$conn = new mysqli("100.10.10.100:3306", "root", "ramayana", "dbku")`. |
| [`session_helper.php`](./session_helper.php) | 64 | **L1-15**: Konfigurasi cookie & `session_start` (`600` dtk).<br>**L16-31**: Restorasi sesi dari `$_COOKIE`.<br>**L33-63**: Cek idle timeout 600 dtk & redirect `index.php?error=expired`. |
| [`index.php`](./index.php) | 425 | **L1-8**: Redirect ke `dashboard.php` jika sudah login.<br>**L38-311**: CSS halaman login.<br>**L317-391**: Box form login (`POST` ke `login.php`) & alert `$_GET['error']` (`username`, `password`, `expired`).<br>**L393-421**: JS `togglePassword()`. |
| [`login.php`](./login.php) | 41 | **L1-14**: Prepared statement `SELECT * FROM myuserv2 WHERE user=?`.<br>**L15-37**: Cek password, set `$_SESSION` & `$_COOKIE` (600 dtk), redirect `dashboard.php`.<br>**L38-41**: Redirect gagal ke `index.php?error=...`. |
| [`logout.php`](./logout.php) | 23 | **L1-23**: Hapus `$_SESSION`, session cookie, `remember_*` cookies, redirect `index.php`. |
| [`daftar.php`](./daftar.php) | 332 | **L20-216**: CSS form registrasi.<br>**L222-312**: Form registrasi (`POST` ke `proses_daftar.php`) & alert `$_GET['status']` (`ada`, `berhasil`, `gagal`).<br>**L314-329**: JS `togglePassword()`. |
| [`proses_daftar.php`](./proses_daftar.php) | 53 | **L5-15**: Baca `user`, `password`, `role`, `from` (`daftar` atau `users`).<br>**L19-32**: Cek username unik (`SELECT id FROM myuserv2 WHERE user = ?`).<br>**L36-51**: `INSERT INTO myuserv2 (user, password, role) VALUES (?, ?, ?)`. |
| [`users.php`](./users.php) | 877 | **L1-19**: Cek login & role `admin`, query `SELECT id, user, role FROM myuserv2 ORDER BY id ASC`.<br>**L35-575**: CSS layout, tabel, badge role, modal, toast, responsive.<br>**L579-613**: Toast notifikasi `$_GET['status']` (`berhasil`, `edited`, `deleted`, `self_delete_error`, `ada`).<br>**L617-648**: Sidebar navigasi.<br>**L650-714**: Tabel daftar user.<br>**L716-753**: `#modalTambah` (form `POST` ke `proses_daftar.php` dengan `from=users`).<br>**L755-791**: `#modalEdit` (form `POST` ke `proses_edit_user.php`).<br>**L793-874**: JS sidebar toggle, modal tambah/edit, toggle password. |
| [`proses_edit_user.php`](./proses_edit_user.php) | 56 | **L5-20**: Cek role `admin` & validasi input `id`, `user`, `role`.<br>**L21-30**: Cek duplikat username (`WHERE user = ? AND id != ?`).<br>**L32-42**: `UPDATE myuserv2` (dengan atau tanpa kolom `password`).<br>**L44-55**: Sinkronisasi session jika admin mengedit dirinya sendiri, redirect `users.php?status=edited`. |
| [`hapus_user.php`](./hapus_user.php) | 35 | **L5-22**: Cek role `admin`, validasi `$_GET['id']`, cegah hapus diri sendiri (`self_delete_error`).<br>**L24-34**: `DELETE FROM myuserv2 WHERE id = ?`, redirect `users.php?status=deleted`. |

### 5.2 File Modul Utama (Dashboard, Transaksi, Riwayat, Export)

| File | Total Baris | Peta Bagian & Rentang Baris |
| :--- | :---: | :--- |
| [`dashboard.php`](./dashboard.php) | 931 | **L1-36**: Auth check, filter `periode` (`YYYY-MM`), query 4 kartu metrik (`saldoTerakhir`, `totalMasuk`, `totalKeluar`, `totalPinjam`).<br>**L37-61**: Query & JSON grafik tahunan (`$jsonMasuk`, `$jsonKeluar`, `$jsonPinjam`).<br>**L63-101**: Query & JSON grafik mingguan (`periode_minggu`, `$jsonMingguMasuk`, dll.).<br>**L103-143**: Query & JSON grafik harian (`$jsonHarianLabels`, `$jsonHarianMasuk`, dll.).<br>**L167-615**: CSS dashboard, kartu metrik, grid chart, responsive.<br>**L621-652**: Sidebar.<br>**L654-734**: Header filter bulan, 4 kartu ringkasan, 3 canvas chart (`#keuanganChart`, `#weeklyChart`, `#dailyChart`).<br>**L737-759**: JS sidebar responsive.<br>**L762-927**: Inisialisasi 3 objek `Chart` (Chart.js). |
| [`uang_masuk.php`](./uang_masuk.php) | 1135 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-43**: Handler `POST['simpan_masuk']` (`INSERT INTO keuangan`).<br>**L47-68**: Handler `POST['edit_masuk']` (`UPDATE keuangan`).<br>**L72-89**: Query daftar pemasukan (`uang_masuk > 0`) & `$totalMasuk`.<br>**L105-731**: CSS halaman, tabel, modal, search box, toast.<br>**L735-778**: Toast notifikasi (`success`, `updated`, `invalid_value`).<br>**L781-814**: Sidebar.<br>**L816-890**: Header pencarian, filter bulan, tabel data uang masuk.<br>**L895-954**: `#modalTambah` & `#modalEdit`.<br>**L958-1017**: JS modal & validasi anti-minus.<br>**L1018-1043**: JS sidebar toggle.<br>**L1044-1131**: JS `filterTable()` real-time search & kalkulasi ulang total footer. |
| [`uang_keluar.php`](./uang_keluar.php) | 1135 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-44**: Handler `POST['simpan_keluar']` (`INSERT INTO keuangan`).<br>**L48-69**: Handler `POST['edit_keluar']` (`UPDATE keuangan`).<br>**L73-90**: Query daftar pengeluaran (`uang_keluar > 0`) & `$totalKeluar`.<br>**L107-732**: CSS halaman, tabel, modal, search box, toast.<br>**L736-779**: Toast notifikasi (`success`, `updated`, `invalid_value`).<br>**L782-815**: Sidebar.<br>**L817-890**: Header pencarian, filter bulan, tabel data uang keluar.<br>**L896-955**: `#modalTambah` & `#modalEdit`.<br>**L959-1018**: JS modal & validasi anti-minus.<br>**L1019-1044**: JS sidebar toggle.<br>**L1045-1132**: JS `filterTable()` real-time search & kalkulasi ulang total footer. |
| [`pinjam.php`](./pinjam.php) | 1150 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-45**: Handler `POST['simpan_pinjam']` (`INSERT INTO pinjam`).<br>**L49-71**: Handler `POST['edit_pinjam']` (`UPDATE pinjam`).<br>**L75-92**: Query daftar pinjaman & `$totalPinjam`.<br>**L111-728**: CSS halaman, tabel, modal, search box, toast.<br>**L732-769**: Toast notifikasi (`success`, `updated`, `invalid_value`).<br>**L773-806**: Sidebar.<br>**L808-877**: Header pencarian, filter bulan, tabel data pinjaman.<br>**L883-970**: `#modalTambah` & `#modalEdit` (pilihan `<select name="asal_pinjam">`).<br>**L974-1058**: JS sidebar toggle, modal tambah/edit, validasi anti-minus.<br>**L1059-1147**: JS `filterTable()` real-time search & kalkulasi ulang total footer. |
| [`riwayat.php`](./riwayat.php) | 1098 | **L1-53**: Auth check, ambil `tanggal_mulai` (default `Y-m-01`), `tanggal_akhir` (default `Y-m-t`), `keyword`, query transaksi `BETWEEN`, `$totalMasuk`, `$totalKeluar`, `$sisaUang` kumulatif.<br>**L69-750**: CSS halaman, filter tanggal, tabel, modal export (`#exportModal`).<br>**L756-789**: Sidebar.<br>**L791-891**: Header (form cari, form rentang tanggal, tombol `#btnExportModal`), tabel riwayat & footer kumulatif.<br>**L893-1001**: JS sidebar toggle & `filterTable()` real-time search (menghitung ulang total masuk & keluar).<br>**L1004-1095**: HTML & JS `#exportModal` (mengarahkan ke `export_excel.php` dan `export_pdf.php` sesuai input tanggal). |
| [`export_excel.php`](./export_excel.php) | 137 | **L1-45**: Auth check, ambil `tanggal_mulai` & `tanggal_akhir`, query data `keuangan`, `$totalMasuk`, `$totalKeluar`, `$sisaUang`.<br>**L46-55**: Header HTTP download `.xls` (`application/vnd.ms-excel`) + UTF-8 BOM.<br>**L57-137**: Tabel HTML laporan untuk Excel. |
| [`export_pdf.php`](./export_pdf.php) | 362 | **L1-44**: Auth check, ambil `tanggal_mulai` & `tanggal_akhir`, query data `keuangan`, `$totalMasuk`, `$totalKeluar`, `$sisaUang`.<br>**L57-259**: CSS halaman cetak & `@media print`.<br>**L263-351**: Dokumen laporan siap cetak.<br>**L353-360**: JS auto-trigger `window.print()` saat halaman selesai dimuat. |

---

## 6. Kontrak Parameter Request (`GET` & `POST`)

| Endpoint | Method | Parameter Input | Aksi & Redirect |
| :--- | :---: | :--- | :--- |
| `login.php` | `POST` | `username`, `password` | Sukses: `dashboard.php`<br>Gagal: `index.php?error=username` atau `index.php?error=password` |
| `proses_daftar.php` | `POST` | `user`, `password`, `role`, `from` (`daftar`\|`users`) | Redirect ke `daftar.php` atau `users.php` dengan `?status=berhasil`, `?status=ada`, atau `?status=gagal` |
| `proses_edit_user.php` | `POST` | `id`, `user`, `password` (opsional), `role` | Redirect ke `users.php` dengan `?status=edited`, `?status=ada`, atau `?status=gagal` |
| `hapus_user.php` | `GET` | `id` | Redirect ke `users.php` dengan `?status=deleted`, `?status=self_delete_error`, atau `?status=gagal` |
| `dashboard.php` | `GET` | `periode` (`YYYY-MM`), `periode_minggu` (`YYYY-MM`) | Render kartu metrik (`periode`) serta grafik mingguan & harian (`periode_minggu`) |
| `uang_masuk.php` | `GET` | `periode` (`YYYY-MM`), `keyword` | Filter daftar uang masuk |
| `uang_masuk.php` | `POST` | `simpan_masuk`, `tanggal`, `keterangan`, `jumlah` | Redirect `uang_masuk.php?periode=...&status=success` (atau `invalid_value`) |
| `uang_masuk.php` | `POST` | `edit_masuk`, `id_keuangan`, `tanggal`, `keterangan`, `jumlah` | Redirect `uang_masuk.php?periode=...&status=updated` (atau `invalid_value`) |
| `uang_keluar.php` | `GET` | `periode` (`YYYY-MM`), `keyword` | Filter daftar uang keluar |
| `uang_keluar.php` | `POST` | `simpan_keluar`, `tanggal`, `keterangan`, `jumlah` | Redirect `uang_keluar.php?periode=...&status=success` (atau `invalid_value`) |
| `uang_keluar.php` | `POST` | `edit_keluar`, `id_keuangan`, `tanggal`, `keterangan`, `jumlah` | Redirect `uang_keluar.php?periode=...&status=updated` (atau `invalid_value`) |
| `pinjam.php` | `GET` | `periode` (`YYYY-MM`), `keyword` | Filter daftar pinjaman |
| `pinjam.php` | `POST` | `simpan_pinjam`, `tanggal`, `keterangan`, `asal_pinjam`, `jumlah` | Redirect `pinjam.php?periode=...&status=success` (atau `invalid_value`) |
| `pinjam.php` | `POST` | `edit_pinjam`, `id_pinjam`, `tanggal`, `keterangan`, `asal_pinjam`, `jumlah` | Redirect `pinjam.php?periode=...&status=updated` (atau `invalid_value`) |
| `riwayat.php` | `GET` | `tanggal_mulai` (`YYYY-MM-DD`), `tanggal_akhir` (`YYYY-MM-DD`), `keyword` | Filter riwayat gabungan uang masuk & keluar beserta akumulasi sisa uang |
| `export_excel.php` | `GET` | `tanggal_mulai`, `tanggal_akhir` | Unduh file `.xls` (`Laporan_Keuangan_<mulai>_sd_<akhir>.xls`) |
| `export_pdf.php` | `GET` | `tanggal_mulai`, `tanggal_akhir` | Buka halaman cetak PDF & panggil `window.print()` |

---

## 7. Standar Desain UI & Konvensi Kode

- **CSS Variables (`:root`) pada Halaman Utama**:
  - `--bg-main: #0b0f19`
  - `--bg-sidebar: #111827`
  - `--bg-card: #111827`
  - `--bg-hover: #1f2937`
  - `--border-color: #1f2937`
  - `--text-main: #ffffff`
  - `--text-muted: #9ca3af`
  - `--accent-blue: #3b82f6`
  - `--color-masuk: #10b981` (Hijau Emerald)
  - `--color-keluar: #ef4444` (Merah)
  - `--color-pinjam: #f59e0b` (Kuning Amber)
- **Tipografi**: `'Open Sans', sans-serif` (dimuat dari Google Fonts).
- **Pola Sidebar & Responsivitas**:
  - Lebar sidebar desktop: `250px`. Tombol `#menuToggle` melakukan toggle class `.collapsed` (`margin-left: -250px`) pada layar `> 768px`.
  - Pada layar `<= 768px` (Mobile/Tablet), `#menuToggle` melakukan toggle class `.active` pada `.sidebar` (`left: 0`) dan `#sidebarOverlay`.
- **Pola Pencarian Tabel (`uang_masuk.php`, `uang_keluar.php`, `pinjam.php`, `riwayat.php`)**:
  - Mendukung pencarian ganda: filter SQL via `GET['keyword']` di server dan filter instan via fungsi JS `filterTable()` pada `#searchInput` yang otomatis menghitung ulang angka total pada `<tfoot>` tabel.
