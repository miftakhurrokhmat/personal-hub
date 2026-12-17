# Personal Hub

Sistem manajemen terpadu (*All-in-One Personal Workspace*) berbasis web yang dibangun dengan **Laravel** dan **Filament v3** untuk menyeimbangkan ritme hidup (*work-life balance*), mengelola jadwal & ide rencana, memantau portofolio klien & proyek, mengendalikan arus kas & mutasi rekening, mencetak dokumen operasional resmi (PDF), hingga menyimpan kredensial teknis terenkripsi dengan sistem **isolasi peran dinamis (*One-Account Role Switching*)** dalam satu akun.

---

## Teknologi yang Digunakan

- **Backend Framework**: [Laravel](https://laravel.com/) (`^13.17`, PHP `^8.3`)
- **Admin Panel & UI**: [Filament v3](https://filamentphp.com/) (`^3.2`) dengan Livewire, Alpine.js, Tailwind CSS v4, dan Vite
- **Database**: MySQL / MariaDB, SQLite, atau PostgreSQL
- **PDF Generator**: [`barryvdh/laravel-dompdf`](https://github.com/barryvdh/laravel-dompdf) (format A4 Portrait & A5 Landscape)
- **Peta Interaktif**: Leaflet + OpenStreetMap
- **Kalender Jawa & Hijriah**: `IslamicJavaneseCalendarService` (perhitungan Pasaran & Weton Jawa otomatis + penanggalan Hijriah via AlAdhan API dengan *cache* 24 jam dan *fallback* offline)

---

## Fitur Utama

### 1. Sistem Multi-Role Dinamis (*One-Account Role Switching*)
Pengguna dapat berganti peran kerja secara instan melalui dropdown **Mode** di bilah navigasi atas (`/switch-role/{role}`) tanpa keluar (*logout*). Visibilitas menu sidebar dan widget dashboard otomatis menyesuaikan mode berbasis session (`active_role`):

- **👑 Semua Fitur (Master)** (`all`): Membuka seluruh menu navigasi dan menampilkan tab ganda interaktif di dashboard (**Agenda & Ritme Hidup** serta **Finansial & Arus Kas**).
- **🌾 Warga / Individu** (`warga`): Fokus pada ritme hidup dan kegiatan personal/sosial. Sidebar hanya menampilkan **Jadwal & Agenda** dan **Konsep & Ide Rencana**; widget keuangan disembunyikan.
- **💻 Pengembang & Teknis** (`developer`): Fokus pada pengelolaan kredensial teknis di modul **Brankas Akun (Vault)** dengan dashboard kalender & ritme kerja.
- **👔 Manajer & Bisnis** (`manajer`): Fokus pada manajemen klien, proyek, notulensi rapat, dokumen & legal, master wilayah, serta seluruh modul keuangan & kas. Dashboard otomatis terkunci pada tab **Finansial & Arus Kas**.

---

### 2. Dashboard Adaptif & Kalender Multi-Tampilan

#### Tab Agenda & Ritme Hidup
- **Kalender Interaktif (`MonthCalendarWidget`)**:
  - Mendukung 4 mode tampilan: **Hari**, **Pekan**, **Bulan**, dan **Tahun**.
  - **Layer Kalender Lokal**: *Toggle* tampilan **Pasaran & Weton Jawa** (Legi, Pahing, Pon, Wage, Kliwon) serta **Kalender Hijriah**.
  - **Filter Kategori & Status**: Memfilter kategori agenda (`pekerjaan`, `desa`, `keluarga`, `pribadi`) beserta status pelaksanaan (`rencana`, `terlaksana`, `batal`).
  - **Quick Create Agenda & Jadwal BP**: Tambah jadwal cepat langsung dari modal kalender maupun pembuatan jadwal rentang tanggal **BP**.
- **Barometer Ritme Hidup (`WorkLifeOverview`)**:
  - Tersinkronisasi otomatis dengan periode kalender yang sedang dipilih (harian, pekanan, bulanan, atau tahunan).
  - Memantau realisasi jam agenda berstatus `terlaksana` untuk **Jam Kerja** (dibandingkan dengan batas jam kerja mingguan dari *Target Bulanan*, default 40 jam/pekan), **Sosial Warga Desa**, dan **Keluarga & Istirahat**.

#### Tab Finansial & Arus Kas
- **Ringkasan Kesehatan Finansial (`FinancialHealthOverview`)**:
  - **Pemasukan Bulan Ini**: Realisasi pemasukan berstatus `paid` terhadap target bulanan.
  - **Rem Pengeluaran**: Realisasi belanja bulanan terhadap batas maksimal anggaran (`max_expense_limit`) dengan indikator peringatan pada 80% dan status batas terlampaui.
  - **Tagihan Belum Cair**: Akumulasi invoice berstatus `billed` ditambah piutang perorangan yang belum lunas.
  - *(Transaksi berkategori/bersumber `transfer` otomatis dikecualikan agar perpindahan dana antar-rekening tidak mendistorsi laporan arus kas.)*
- **Tren Arus Kas (`CashflowChartWidget`)**: Grafik garis (*line chart*) komparasi pemasukan cair vs pengeluaran selama 6 bulan terakhir.
- **Daftar Tagihan Menunggu Pembayaran (`PendingInvoicesWidget`)**: Tabel tagihan berstatus `draft` dan `billed` dilengkapi *badge* hitung mundur jatuh tempo serta aksi cepat **Tandai Lunas**.

---

### 3. Manajemen Aktivitas, Jadwal & Rapat
- **Jadwal & Agenda (`ScheduleResource`)**:
  - Dilengkapi tab periode cepat: **Hari Ini**, **Pekan Ini**, **Pekan Depan**, **Bulan Depan**, **Upcoming**, dan **History**.
  - Kalkulasi otomatis `duration_hours` dari selisih waktu mulai dan selesai.
  - **Sinkronisasi Pertemuan Berulang**: Saat mengedit jam, durasi, atau lokasi pada jadwal hasil generator pertemuan proyek, perubahan dapat langsung diterapkan ke seluruh pertemuan lain pada proyek/kelas yang sama tanpa mengubah tanggal masing-masing sesi.
- **Konsep & Ide Rencana (`ConceptPlanResource`)**:
  - Pencatatan draf ide (`draft`, `review`, `terealisasi`, `dibatalkan`) lengkap dengan aksi satu klik **"Jadikan Jadwal"** untuk mengonversi ide menjadi entri kalender resmi.
- **Notulensi Rapat (`MeetingMinuteResource`)**:
  - Dokumentasi agenda rapat, daftar hadir, catatan diskusi, dan *action plans*, dengan *dependent dropdown* dinamis (memilih Proyek otomatis memfilter daftar Tugas/Task terkait).

---

### 4. Relasi Klien & Portofolio Proyek
- **Master Klien (`ClientResource` & `ClientsMapWidget`)**:
  - Pengelolaan profil mitra/instansi (Kampus, LSP, Mitra Training, Klien IT, Pemerintah Desa, dll.), PIC, kontak, website, tautan media sosial, kota/kabupaten, dan koordinat lokasi.
  - **Peta Sebaran Client Indonesia**: Visualisasi interaktif lokasi seluruh klien yang memiliki koordinat `latitude` & `longitude` menggunakan **OpenStreetMap + Leaflet**, dilengkapi tombol *fit all markers* dan fokus wilayah Indonesia.
- **Proyek & Penugasan (`ProjectResource`, `TasksRelationManager`)**:
  - Manajemen proyek berdasarkan konteks peran (`dosen_kampus`, `asesor`, `trainer`, `it_sysadmin`, `web_dev`), nilai kontrak, status (`prospek`, `aktif`, `on_hold`, `selesai`), serta tanggal mulai dan tenggat.
  - **Generator Sesi Mingguan**: Saat membuat proyek baru, tersedia opsi otomatis untuk membuat *N* tahapan `Task` mingguan sekaligus menyinkronkannya ke `Schedule` (misal untuk 16 pertemuan perkuliahan atau pelatihan berkala).
  - **Analitik Portofolio (`ProjectRevenueStats` & `ProjectClientPieChart`)**: Halaman daftar proyek dilengkapi filter tahun serta grafik batang pendapatan per tipe pekerjaan dan diagram lingkaran (*pie chart*) porsi nilai kontrak per klien.
  - **Tahapan & Daftar Tugas (`TasksRelationManager`)**: Pelacakan milestone berurutan (`todo`, `in_progress`, `review`, `done`) dengan opsi menambahkannya langsung ke kalender `Schedule`.

---

### 5. Keuangan, Kas & Mutasi Rekening
- **Rekening & Wallet (`BankAccountResource` & `BalancesRelationManager`)**:
  - Pengelolaan rekening Bank Konvensional, Bank Digital, E-Wallet, dan Kas Tunai.
  - Aksi cepat **Update Saldo** di tabel dan pencatatan riwayat saldo otomatis ke `bank_account_balances` setiap kali akun dibuat atau nominal saldonya diperbarui.
- **Pemasukan & Tagihan (`IncomeResource`)**:
  - Pencatatan pemasukan dan penagihan dengan alur status `draft` → `billed` → `paid`, keterkaitan ke proyek/klien/rekening tujuan, serta filter status dan periode.
- **Pengeluaran (`ExpenseResource`)**:
  - Pencatatan pengeluaran per kategori dan proyek, filter **Tahun - Bulan** serta **Sumber Dana**, dan aksi cepat **Terbitkan Kwitansi** / cetak langsung dari tabel pengeluaran.
- **Mutasi Rekening & Saldo Akhir (`BankStatement`)**:
  - Halaman khusus untuk melihat buku mutasi bulanan per rekening: menghitung saldo awal (*carry forward* dari catatan saldo jangkar terakhir + mutasi sebelumnya), daftar transaksi kredit/debet berurutan, *running balance*, total kredit/debet, dan saldo akhir.
- **Utang & Piutang (`DebtResource`)**:
  - Pelacakan kewajiban bayar (`utang_saya`) dan hak tagih (`piutang_orang`), nominal terbayar, jatuh tempo, dan status pelunasan (`unpaid`, `partially_paid`, `settled`).
- **Target & Batasan Anggaran (`MonthlyTargetResource`)**:
  - Pengaturan target bulanan (`YYYY-MM`) untuk target pemasukan, batas maksimal pengeluaran (*rem*), dan batas jam kerja mingguan.

---

### 6. Administrasi Dokumen Resmi & Cetak PDF
Seluruh dokumen dicetak langsung melalui `DocumentPrintController` (berbasis `barryvdh/laravel-dompdf`) pada rute terautentikasi `/admin/print/...`:

- **Surat Penugasan Tim (`AssignmentLetterResource`)**: Penomoran otomatis (`ST/YYYY/MM/XXX`), relasi proyek, daftar personel & rincian tugas, cetak PDF format **A4 Portrait**.
- **Surat Kontrak Kerja (`WorkContractResource`)**: Penomoran otomatis (`KTR/YYYY/MM/XXX`), relasi klien & proyek, ruang lingkup kerja, jangka waktu, nilai kontrak, cetak PDF format **A4 Portrait**.
- **Kwitansi Pengeluaran (`ExpenseReceiptResource`)**: Penomoran otomatis (`KW/YYYY/MM/XXX`), terhubung dengan data `Expense` dengan pengisian otomatis nominal & keterangan (*autofill*), cetak PDF format **A5 Landscape**.

---

### 7. Keamanan Kredensial & Master Wilayah
- **Brankas Akun / Vault (`AppAccountResource`)**:
  - Penyimpanan kredensial akses untuk SSH, Web (HTTP/HTTPS), Database, Control Panel, dan API Token/Key yang dapat ditautkan ke Klien/Proyek.
  - Kolom sensitif (`password` dan `secret_key_or_token`) otomatis disimpan dalam bentuk terenkripsi (`encrypted` cast) di database.
- **Master Wilayah (`ProvinceResource`, `CityResource`, `RegionSeeder`)**:
  - Basis data hierarkis Provinsi dan Kabupaten/Kota dilengkapi *seeder* dataset wilayah Indonesia (`38` Provinsi & `514` Kabupaten/Kota pada `database/seeders/indonesia_regions.json`).

---

## Panduan Instalasi Lokal

### Prasyarat
- PHP `^8.3`
- Composer
- Node.js & npm
- Database (MySQL/MariaDB, PostgreSQL, atau SQLite)

### Langkah Instalasi

1. **Clone repositori dan masuk ke direktori proyek**:
   ```bash
   git clone <repository-url>
   cd personal-hub
   ```

2. **Pasang dependensi PHP dan frontend**:
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Konfigurasi environment**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   *(Di Windows PowerShell dapat menggunakan `copy .env.example .env`. Sesuaikan `DB_CONNECTION`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di berkas `.env`.)*

4. **Jalankan migrasi dan seeder wilayah Indonesia**:
   ```bash
   php artisan migrate
   php artisan db:seed
   ```
   *(Seeder akan mengisi data master 38 Provinsi dan 514 Kabupaten/Kota.)*

5. **Buat akun administrator Filament**:
   ```bash
   php artisan make:filament-user
   ```

6. **Jalankan server pengembangan**:
   ```bash
   php artisan serve
   ```
   Atau gunakan skrip `composer dev` untuk menjalankan server Laravel beserta proses pendukung secara bersamaan.
   Akses panel admin melalui browser di: `http://localhost:8000/admin`.

---

## Struktur Direktori Utama

```text
app/
├── Filament/
│   ├── Pages/
│   │   ├── BankStatement.php             # Halaman Mutasi Rekening & Saldo Akhir
│   │   └── Dashboard.php                 # Isolasi tab & widget dashboard per role
│   ├── Resources/
│   │   ├── AppAccountResource.php        # Brankas Akun (Vault) terenkripsi
│   │   ├── AssignmentLetterResource.php  # Surat Penugasan Tim + cetak PDF
│   │   ├── BankAccountResource.php       # Rekening, Wallet & Update Saldo
│   │   ├── CityResource.php              # Master Kota/Kabupaten
│   │   ├── ClientResource.php            # Master Klien, kontak & koordinat peta
│   │   ├── ConceptPlanResource.php       # Konsep Rencana & aksi Jadikan Jadwal
│   │   ├── DebtResource.php              # Utang & Piutang
│   │   ├── ExpenseReceiptResource.php    # Kwitansi Pengeluaran + cetak PDF
│   │   ├── ExpenseResource.php           # Pengeluaran & penerbitan kwitansi cepat
│   │   ├── IncomeResource.php            # Pemasukan & penagihan
│   │   ├── MeetingMinuteResource.php     # Notulensi Rapat & dropdown task dinamis
│   │   ├── MonthlyTargetResource.php     # Target pemasukan, rem belanja & jam kerja
│   │   ├── ProjectResource.php           # Proyek, tugas & generator sesi mingguan
│   │   ├── ProvinceResource.php          # Master Provinsi
│   │   ├── ScheduleResource.php          # Jadwal, tab waktu & sinkronisasi sesi
│   │   └── WorkContractResource.php      # Surat Kontrak + cetak PDF
│   └── Widgets/                          # Kalender, WorkLife, Finansial, Arus Kas, Peta & Grafik Proyek
├── Http/Controllers/
│   └── DocumentPrintController.php       # Generator PDF DomPDF (A4 Portrait & A5 Landscape)
├── Models/                               # Model Eloquent & relasi
└── Services/
    └── IslamicJavaneseCalendarService.php # Layanan Pasaran Jawa, Weton & Kalender Hijriah
database/
├── migrations/                           # Skema tabel sistem
└── seeders/
    ├── DatabaseSeeder.php
    ├── RegionSeeder.php                  # Seeder 38 Provinsi & 514 Kabupaten/Kota
    └── indonesia_regions.json
resources/
└── views/
    ├── filament/                         # Custom view dashboard, kalender, peta, mutasi & role switcher
    └── prints/                           # Template Blade PDF (Surat Tugas, Kontrak, Kwitansi)
routes/
└── web.php                               # Rute cetak dokumen PDF & switch-role
```

---

## Lisensi

Aplikasi ini menggunakan kerangka kerja [Laravel](https://laravel.com/) yang berlisensi [MIT](LICENSE).
