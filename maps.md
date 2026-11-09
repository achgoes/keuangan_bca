# Codebase & Model Map - MoneyNote (`keuangan`)

> **Instruksi untuk AI Agent:**
> File `maps.md` ini adalah **peta referensi utama (Single Source of Truth)** untuk proyek **MoneyNote** (`D:\My_Project\keuangan`).
> Gunakan peta baris (*line ranges*), skema database, kontrak parameter `GET`/`POST`, dan ID elemen DOM di dokumen ini untuk langsung menuju file dan baris target **tanpa perlu melakukan scan ulang ke seluruh repositori**.

---

## 1. Gambaran Umum Proyek & Stack

- **Nama Aplikasi**: MoneyNote (Dokumentasi Keuangan)
- **Arsitektur**: Native PHP (Prosedural + MySQLi) dengan HTML5, sistem desain CSS terpisah di [`assets/css/moneynote.css`](./assets/css/moneynote.css) & [`assets/css/print.css`](./assets/css/print.css) (kompatibel dengan `/assets/bootstrap/bootstrap.min.css` dan `/assets/tailwind/tailwind.css`), Vanilla JavaScript modular di [`assets/js/moneynote.js`](./assets/js/moneynote.js) & [`assets/js/dashboard.js`](./assets/js/dashboard.js), komponen parsial di `partials/`, FontAwesome 6, Google Fonts (`Geist` & `Geist Mono`), dan Chart.js.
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
| [`index.php`](./index.php) | 75 | **L1-8**: Redirect ke `dashboard.php` jika sudah login.<br>**L10-20**: Include `partials/head.php` & mapping pesan `$_GET['error']` (`username`, `password`, `expired`).<br>**L22-71**: Layout split-screen `.mn-auth`, tombol tema `[data-mn-theme]`, kartu berbingkai `.mn-auth-card` dengan lencana brand, form login berikon (`POST` ke `login.php`), tautan ke `daftar.php`.<br>**L73-74**: Include `partials/auth_preview.php` & `partials/foot.php`. |
| [`login.php`](./login.php) | 41 | **L1-14**: Prepared statement `SELECT * FROM myuserv2 WHERE user=?`.<br>**L15-37**: Cek password, set `$_SESSION` & `$_COOKIE` (600 dtk), redirect `dashboard.php`.<br>**L38-41**: Redirect gagal ke `index.php?error=...`. |
| [`logout.php`](./logout.php) | 23 | **L1-23**: Hapus `$_SESSION`, session cookie, `remember_*` cookies, redirect `index.php`. |
| [`daftar.php`](./daftar.php) | 76 | **L1-11**: Include `partials/head.php` & mapping pesan `$_GET['status']` (`ada`, `berhasil`, `gagal`).<br>**L13-69**: Layout `.mn-auth`, kartu `.mn-auth-card`, form registrasi berikon (`POST` ke `proses_daftar.php`), tautan ke `index.php`.<br>**L71-72**: Include `partials/auth_preview.php` & `partials/foot.php`. |
| [`proses_daftar.php`](./proses_daftar.php) | 53 | **L5-15**: Baca `user`, `password`, `role`, `from` (`daftar` atau `users`).<br>**L19-32**: Cek username unik (`SELECT id FROM myuserv2 WHERE user = ?`).<br>**L36-51**: `INSERT INTO myuserv2 (user, password, role) VALUES (?, ?, ?)`. |
| [`users.php`](./users.php) | 250 | **L1-19**: Cek login & role `admin`, query `SELECT id, user, role FROM myuserv2 ORDER BY id ASC`.<br>**L21-40**: Include `partials/head.php` & mapping status toast (`berhasil`, `edited`, `deleted`, `self_delete_error`, `ada`, `gagal`).<br>**L42-104**: Toast, sidebar, header, dan 3 kartu ringkasan `.mn-strip` (total akun, admin, user).<br>**L106-166**: Tabel daftar pengguna dengan avatar inisial `.mn-avatar`.<br>**L170-245**: `#modalTambah`, `#modalEdit`, dan `#modalHapus` (konfirmasi hapus pengguna). |
| [`proses_edit_user.php`](./proses_edit_user.php) | 56 | **L5-20**: Cek role `admin` & validasi input `id`, `user`, `role`.<br>**L21-30**: Cek duplikat username (`WHERE user = ? AND id != ?`).<br>**L32-42**: `UPDATE myuserv2` (dengan atau tanpa kolom `password`).<br>**L44-55**: Sinkronisasi session jika admin mengedit dirinya sendiri, redirect `users.php?status=edited`. |
| [`hapus_user.php`](./hapus_user.php) | 35 | **L5-22**: Cek role `admin`, validasi `$_GET['id']`, cegah hapus diri sendiri (`self_delete_error`).<br>**L24-34**: `DELETE FROM myuserv2 WHERE id = ?`, redirect `users.php?status=deleted`. |

### 5.2 File Modul Utama (Dashboard, Transaksi, Riwayat, Export)

| File | Total Baris | Peta Bagian & Rentang Baris |
| :--- | :---: | :--- |
| [`dashboard.php`](./dashboard.php) | 314 | **L1-36**: Auth check, filter `periode` (`YYYY-MM`), query 4 kartu metrik (`saldoTerakhir`, `totalMasuk`, `totalKeluar`, `totalPinjam`).<br>**L37-61**: Query & JSON grafik tahunan (`$jsonMasuk`, `$jsonKeluar`, `$jsonPinjam`).<br>**L63-101**: Query & JSON grafik mingguan (`periode_minggu`, `$jsonMingguMasuk`, dll.).<br>**L103-150**: Query & JSON grafik harian (`$jsonHarianLabels`, `$jsonHarianMasuk`, dll.).<br>**L152-254**: Include `partials/head.php`, `partials/sidebar.php`, header filter periode, kartu utama `Saldo terakhir` (`.mn-balance` dengan ornamen SVG `.mn-ornament-svg` & bar `<progress>`) + 3 kartu metrik (`.mn-stat` dengan lencana ikon `.mn-ic-box` & bar proporsi).<br>**L260-304**: Grid grafik utama 2:1 (`#keuanganChart`, `#weeklyChart`) dan grafik harian (`#dailyChart`).<br>**L309-311**: Payload JSON `#mnChartData`, `partials/foot.php`, dan `assets/js/dashboard.js`. |
| [`uang_masuk.php`](./uang_masuk.php) | 302 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-43**: Handler `POST['simpan_masuk']` (`INSERT INTO keuangan`).<br>**L47-68**: Handler `POST['edit_masuk']` (`UPDATE keuangan`).<br>**L72-89**: Query daftar pemasukan (`uang_masuk > 0`) & `$totalMasuk`.<br>**L91-174**: Include `partials/head.php`, `partials/toast.php`, `partials/sidebar.php`, header filter & pencarian, serta 3 kartu ringkasan `.mn-strip` (total, jumlah catatan, rata-rata).<br>**L176-245**: Tabel `#tabelMasuk` dengan `.mn-tablebar`, ikon baris `.mn-row-ic`, `data-mn-search`, dan footer `[data-total="amount"]`.<br>**L250-297**: `#modalTambah` & `#modalEdit`. |
| [`uang_keluar.php`](./uang_keluar.php) | 304 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-44**: Handler `POST['simpan_keluar']` (`INSERT INTO keuangan`).<br>**L48-69**: Handler `POST['edit_keluar']` (`UPDATE keuangan`).<br>**L73-91**: Query daftar pengeluaran (`uang_keluar > 0`) & `$totalKeluar`.<br>**L93-176**: Include `partials/head.php`, `partials/toast.php`, `partials/sidebar.php`, header filter & pencarian, serta 3 kartu ringkasan `.mn-strip`.<br>**L178-247**: Tabel `#tabelKeluar` dengan `.mn-tablebar`, ikon baris `.mn-row-ic`, `data-mn-search`, dan footer `[data-total="amount"]`.<br>**L252-299**: `#modalTambah` & `#modalEdit`. |
| [`pinjam.php`](./pinjam.php) | 328 | **L1-19**: Auth check, ambil `periode` (`YYYY-MM`) & `keyword`.<br>**L23-45**: Handler `POST['simpan_pinjam']` (`INSERT INTO pinjam`).<br>**L49-71**: Handler `POST['edit_pinjam']` (`UPDATE pinjam`).<br>**L75-93**: Query daftar pinjaman & `$totalPinjam`.<br>**L95-180**: Include `partials/head.php`, opsi `$asalOptions`, toast, sidebar, header filter & pencarian, serta 3 kartu ringkasan `.mn-strip`.<br>**L182-255**: Tabel `#tabelPinjam` dengan `.mn-tablebar`, lencana sumber pinjaman, `data-mn-search`, dan footer `[data-total="amount"]`.<br>**L259-323**: `#modalTambah` & `#modalEdit` (pilihan `<select name="asal_pinjam">`). |
| [`riwayat.php`](./riwayat.php) | 232 | **L1-53**: Auth check, ambil `tanggal_mulai` (default `Y-m-01`), `tanggal_akhir` (default `Y-m-t`), `keyword`, query transaksi `BETWEEN`, `$totalMasuk`, `$totalKeluar`, `$sisaUang` kumulatif.<br>**L55-134**: Include `partials/head.php`, `partials/sidebar.php`, header pencarian (`#tabelRiwayat`), filter rentang tanggal, tombol `#btnExport`, serta 3 kartu ringkasan `.mn-strip`.<br>**L136-206**: Tabel `#tabelRiwayat` dengan `.mn-tablebar`, ikon baris masuk/keluar, `data-masuk` & `data-keluar`, dan footer kumulatif.<br>**L211-227**: `#exportModal` (pilihan ekspor ke `export_excel.php` dan `export_pdf.php`). |
| [`export_excel.php`](./export_excel.php) | 137 | **L1-45**: Auth check, ambil `tanggal_mulai` & `tanggal_akhir`, query data `keuangan`, `$totalMasuk`, `$totalKeluar`, `$sisaUang`.<br>**L46-55**: Header HTTP download `.xls` (`application/vnd.ms-excel`) + UTF-8 BOM.<br>**L57-137**: Tabel HTML laporan untuk Excel. |
| [`export_pdf.php`](./export_pdf.php) | 147 | **L1-44**: Auth check, ambil `tanggal_mulai` & `tanggal_akhir`, query data `keuangan`, `$totalMasuk`, `$totalKeluar`, `$sisaUang`.<br>**L46-61**: `<head>` dengan `bootstrap.min.css`, `tailwind.css`, dan [`assets/css/print.css`](./assets/css/print.css).<br>**L63-143**: Dokumen cetak `.mn-print` (`data-mn-autoprint`), tombol cetak `[data-mn-print]`, tabel transaksi, ringkasan 3 kartu, dan `partials/foot.php`. |

### 5.3 File Parsial (`partials/`) & Aset Statis (`assets/`)

| File | Total Baris | Peta Bagian & Rentang Baris |
| :--- | :---: | :--- |
| [`partials/head.php`](./partials/head.php) | 45 | **L1-14**: Default `$pageTitle` & helper `mn_bulan_label($periode)`.<br>**L24-34**: Script anti-FOUC untuk menerapkan `data-theme` (`dark`/`light`) & status sidebar dari `localStorage`.<br>**L36-45**: Link font `Geist` + `Geist Mono`, FontAwesome 6.4.0, `/assets/bootstrap/bootstrap.min.css`, `/assets/tailwind/tailwind.css`, dan `assets/css/moneynote.css`. |
| [`partials/sidebar.php`](./partials/sidebar.php) | 64 | **L1-22**: Susunan grup navigasi (`Ringkasan`, `Transaksi`, `Admin` khusus role `admin`).<br>**L23-64**: Skip link, overlay mobile, `.mn-side` dengan lencana `Buku kas`, indikator halaman aktif berpita koral, profil pengguna, tombol ganti tema `[data-mn-theme]`, dan tombol keluar. |
| [`partials/toast.php`](./partials/toast.php) | 8 | **L1-8**: Komponen notifikasi `[data-mn-toast]` untuk pesan status `ok` atau `err`. |
| [`partials/auth_preview.php`](./partials/auth_preview.php) | 60 | **L1-60**: Panel pratinjau berlapis untuk `index.php` & `daftar.php` dengan ornamen cincin geometris SVG (`.mn-preview-rings`), kartu apung `.mn-float-card`, grafik area SVG bergradien (`#mnPrevGrad`), dan baris contoh transaksi berikon. |
| [`partials/foot.php`](./partials/foot.php) | 2 | **L1-2**: Memuat `/assets/bootstrap/bootstrap.bundle.min.js` dan `assets/js/moneynote.js`. |
| [`assets/css/moneynote.css`](./assets/css/moneynote.css) | 516 | **L7-105**: Token warna `:root` (gelap) dan `[data-theme="light"]` (terang), termasuk warna lembut duotone (`--mn-*-soft`, `--mn-*-border`) & tekstur dot-grid.<br>**L107-196**: Tekstur latar atmosferik (`radial-gradient` + dot matrix), tipografi, `.mn-fig`, titik `.mn-dot`, dan lencana ikon duotone `.mn-ic-box`.<br>**L198-235**: Keyframes animasi (`mn-rise`, `mn-fade`, `mn-pop`, `mn-slide`, `mn-spin`, `mn-draw`, `mn-shimmer`, `mn-float`), kelas delay `.mn-d1`..`.mn-d6`, dan `prefers-reduced-motion`.<br>**L237-363**: Sidebar (`.mn-side`), kepala halaman beraksen gradien (`.mn-head::after`), form berikon (`.mn-input-wrap`), dan tombol (`.mn-btn`).<br>**L365-456**: Kartu berlapis specular, kartu hero `.mn-balance` dengan ornamen SVG `.mn-ornament-svg`, kartu metrik `.mn-stat` & `.mn-kpi` bertepi gradien, bar `<progress class="mn-progress">`, dan tabel `.mn-table` dengan `.mn-tablebar` & `.mn-row-ic`.<br>**L458-560**: Modal beraksen pita atas, toast, halaman auth berbingkai `.mn-auth-card` dengan pita buku koral, dan panggung pratinjau `.mn-preview-stage` dengan `.mn-float-card`.<br>**L562-591**: Breakpoint responsif (`1180px`, `992px`, `640px`). |
| [`assets/css/print.css`](./assets/css/print.css) | 239 | **L1-239**: Stylesheet khusus halaman cetak `export_pdf.php` dengan prefix `.mn-print` dan aturan `@media print`. |
| [`assets/js/moneynote.js`](./assets/js/moneynote.js) | 292 | **L17-42**: Toggle tema (`mn-theme` + event `mn:theme`) dan toggle sidebar desktop/mobile (`mn-side`).<br>**L43-107**: Pengendali modal (`[data-mn-open]`, `[data-mn-close]`, pengisian form otomatis via JSON `data-values`, focus trap `Tab`, dan tombol `Escape`).<br>**L108-121**: Auto-dismiss toast & pembersihan query `?status=` via `history.replaceState`.<br>**L122-166**: Pencarian tabel instan `[data-mn-search]` dengan kalkulasi ulang total `[data-total]` di `<tfoot>`.<br>**L168-216**: Validasi inline `input[name="jumlah"]` (blokir minus/`e`) dan status loading tombol submit.<br>**L218-250**: Toggle visibilitas password `[data-mn-eye]` dan animasi angka `[data-mn-count]`.<br>**L252-291**: Handler modal hapus pengguna (`users.php`), sinkronisasi tanggal modal ekspor (`riwayat.php`), dan pemicu cetak (`export_pdf.php`). |
| [`assets/js/dashboard.js`](./assets/js/dashboard.js) | 191 | **L1-191**: Pengendali grafik Chart.js untuk `dashboard.php` (membaca `#mnChartData`, membuat gradien area vertikal `areaFill()`, merender `#keuanganChart`, `#weeklyChart`, `#dailyChart`, dan merender ulang saat event `mn:theme`). |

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

- **Pemisahan File CSS, JS, dan PHP**:
  - Seluruh aturan CSS ditempatkan secara terpisah di [`assets/css/moneynote.css`](./assets/css/moneynote.css) (aplikasi utama & halaman auth) dan [`assets/css/print.css`](./assets/css/print.css) (halaman cetak `export_pdf.php`). Tidak ada blok `<style>` maupun atribut `style=""` di dalam file PHP.
  - Seluruh logika interaksi UI ditempatkan di [`assets/js/moneynote.js`](./assets/js/moneynote.js) dan [`assets/js/dashboard.js`](./assets/js/dashboard.js).
  - Komponen tampilan berulang dipisahkan ke dalam folder `partials/` (`head.php`, `sidebar.php`, `toast.php`, `auth_preview.php`, `foot.php`).
- **Kompatibilitas Bootstrap & Tailwind CSS**:
  - Setiap halaman memuat `/assets/bootstrap/bootstrap.min.css` dan `/assets/tailwind/tailwind.css` di `<head>`, serta `/assets/bootstrap/bootstrap.bundle.min.js` sebelum `assets/js/moneynote.js`.
  - Seluruh class kustom menggunakan namespace `mn-` (`.mn-card`, `.mn-modal`, `.mn-table`, `.mn-input`, `.mn-btn`) agar bebas bentrok dengan class Bootstrap maupun preflight Tailwind.
- **Token Warna (`assets/css/moneynote.css`)**:
  - **Tema Gelap (`:root`, bawaan)**: `--mn-bg: #141415`, `--mn-side: #0f0f10`, `--mn-card: #19191b`, `--mn-raised: #232325`, `--mn-text: #ededed`, `--mn-text-2: #a1a1a6`, `--mn-text-3: #8d8d93`, `--mn-accent: #33a1fd`, `--mn-in: #4cc38a`, `--mn-out: #f0686c`, `--mn-loan: #e9a640`, `--mn-mark: #ff6670`.
  - **Tema Terang (`[data-theme="light"]`)**: `--mn-bg: #fafafa`, `--mn-side: #f4f4f5`, `--mn-card: #ffffff`, `--mn-raised: #f4f4f5`, `--mn-text: #171717`, `--mn-text-2: #525252`, `--mn-text-3: #6b6b6b`, `--mn-in: #15803d`, `--mn-out: #dc2626`, `--mn-loan: #b45309`.
- **Tipografi**:
  - Teks antarmuka: `'Geist', system-ui, sans-serif` (`--mn-font`).
  - Nominal uang, tanggal, dan nomor urut: `'Geist Mono', ui-monospace, monospace` (`--mn-mono`) dengan `font-variant-numeric: tabular-nums`.
- **Pola Interaksi & Data Attributes**:
  - `[data-mn-theme]`: Mengganti tema gelap/terang, menyimpan ke `localStorage('mn-theme')`, dan memicu event `mn:theme`.
  - `[data-mn-menu]`: Melipat sidebar di desktop (`is-side-collapsed` pada `<html>`) atau membuka drawer di layar `<= 992px` (`is-side-open`).
  - `[data-mn-open="#idModal"]`: Membuka modal dan otomatis mengisi field form bila tombol memiliki atribut JSON `data-values`.
  - `[data-mn-search="#idTabel"]`: Menyaring baris `tr[data-row]` secara instan dan menghitung ulang nilai pada sel `tfoot [data-total]`.
