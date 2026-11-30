# MENTORA

**Scholarship Discovery, Recommendation & Application Management Platform**

![Laravel](https://img.shields.io/badge/Backend-Laravel-FF2D20?logo=laravel&logoColor=white)
![Vue.js](https://img.shields.io/badge/Frontend-Vue%203-4FC08D?logo=vuedotjs&logoColor=white)
![Inertia.js](https://img.shields.io/badge/Integration-Inertia.js-9553E9)
![TypeScript](https://img.shields.io/badge/Language-TypeScript-3178C6?logo=typescript&logoColor=white)
![Tailwind CSS](https://img.shields.io/badge/Styling-Tailwind%20CSS-06B6D4?logo=tailwindcss&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/Database-PostgreSQL-4169E1?logo=postgresql&logoColor=white)
![Status](https://img.shields.io/badge/Status-In%20Development-amber)

## Tentang MENTORA

MENTORA merupakan platform berbasis web yang dirancang untuk membantu pelajar dan mahasiswa menemukan peluang beasiswa, mempersiapkan persyaratan, memperoleh rekomendasi yang relevan, serta mengelola proses pendaftaran beasiswa secara terstruktur.

Platform ini juga dirancang untuk mendukung pendampingan pendidikan oleh orang tua atau wali melalui mekanisme persetujuan akses dari pengguna. Informasi beasiswa, artikel, panduan, serta event dan webinar dikelola melalui pembagian tanggung jawab antara Editor, Verifier, Admin, dan SuperAdmin.

MENTORA dikembangkan dengan pendekatan **Modular Monolith** untuk menjaga pemisahan tanggung jawab antarmodul, kemudahan pemeliharaan, keamanan akses, dan pengembangan fitur secara bertahap dalam satu aplikasi.

## Tujuan Pengembangan

- Mempermudah akses terhadap informasi beasiswa yang relevan dan terverifikasi.
- Membantu pengguna memahami kesesuaian profil dengan persyaratan beasiswa.
- Mendukung rekomendasi beasiswa berdasarkan profil, minat, dan preferensi pendidikan.
- Membantu pengelolaan tahapan pendaftaran, dokumen, dan tenggat beasiswa.
- Memfasilitasi pendampingan pendidikan dengan persetujuan dan kontrol akses.
- Mendukung pengelolaan konten yang terstruktur melalui pembagian peran dan tanggung jawab.

## Fitur dan Status Pengembangan

| Fitur | Deskripsi | Status |
| --- | --- | --- |
| Scholarship Discovery | Katalog, pencarian, filter, dan detail beasiswa publik. | Tersedia |
| Articles & Guides | Katalog dan detail artikel serta panduan pendidikan. | Tersedia |
| Events & Webinars | Informasi kegiatan dan webinar publik. | Tersedia |
| Authentication & RBAC | Autentikasi, verifikasi email, reset password, 2FA, dan pembatasan akses berdasarkan role dan permission. | Fondasi tersedia |
| Member Dashboard | Ringkasan akun dan informasi kelengkapan profil pendidikan. | Fondasi tersedia |
| Member Onboarding | Pengisian profil pendidikan, minat, tujuan, dan preferensi. | Tersedia |
| Guardian Linking | Kode pendampingan sekali pakai, permintaan, persetujuan, penolakan, dan pencabutan akses. | Tersedia |
| Guardian Dashboard | Ringkasan hubungan pendampingan dan profil pendidikan sesuai izin. | Fondasi tersedia |
| Staff Invitation | Undangan akun Editor, Verifier, dan Admin oleh SuperAdmin. | Tersedia; pengiriman email masih mode lokal |
| Editor Dashboard | Fondasi antarmuka pengelolaan konten. | Dalam pengembangan |
| Verifier, Admin & SuperAdmin Dashboard | Halaman berdasarkan role dan akses administratif yang sesuai. | Fondasi awal tersedia |
| Content Management Workflow | Pengelolaan draft, peninjauan, revisi, dan publikasi konten. | Direncanakan |
| Transactional Email | Pengiriman email aktivasi, verifikasi, reset password, dan notifikasi melalui layanan email terpusat. | Direncanakan |
| Eligibility Checker | Pemeriksaan kesesuaian profil dengan persyaratan beasiswa. | Direncanakan |
| Smart Recommendation | Rekomendasi dan pemeringkatan beasiswa berdasarkan profil. | Direncanakan |
| Saved Scholarships | Penyimpanan daftar beasiswa pilihan pengguna. | Direncanakan |
| Application Tracker | Pemantauan tahapan pendaftaran, dokumen, dan tenggat. | Direncanakan |
| Tryout | Latihan persiapan seleksi beasiswa. | Direncanakan |
| AI Essay Reviewer | Bantuan peninjauan esai beasiswa. | Direncanakan |
| Analytics & Reporting | Statistik dan pelaporan platform. | Direncanakan |

> MENTORA masih dalam tahap pengembangan. Fitur yang direncanakan belum dianggap tersedia hanya karena telah ditampilkan pada navigasi atau dashboard. Pengiriman email eksternal dan monitoring progres beasiswa belum aktif.

## User Roles

| Role | Fungsi dan tanggung jawab |
| --- | --- |
| **Guest** | Mengakses halaman publik, mencari informasi beasiswa, dan membaca artikel tanpa login. |
| **Member** | Mengelola profil pendidikan serta, setelah modul terkait tersedia, menyimpan beasiswa, memeriksa eligibility, memperoleh rekomendasi, dan mengelola pendaftaran. |
| **Guardian** | Mendampingi Member dan mengakses informasi yang telah diizinkan melalui mekanisme persetujuan. |
| **Editor** | Menyiapkan dan mengelola draft beasiswa, artikel, panduan, serta event sesuai kewenangan. |
| **Verifier** | Memeriksa keabsahan sumber, persyaratan, dan informasi konten sebelum publikasi. |
| **Admin** | Mengelola operasional platform, moderasi, dan publikasi sesuai alur yang ditetapkan. |
| **SuperAdmin** | Mengelola konfigurasi sistem, role, permission, serta undangan akun staf internal. |

Guest adalah pengunjung publik, bukan role internal yang disimpan dalam katalog RBAC. Hak akses operasional setiap role mengikuti modul yang telah diimplementasikan.

## Technology Stack

| Layer | Teknologi |
| --- | --- |
| Backend | PHP, Laravel |
| Frontend | Vue 3, TypeScript |
| Server-driven SPA | Inertia.js |
| UI & Styling | Tailwind CSS, Lucide Icons |
| Database | PostgreSQL |
| Build Tool | Vite |
| Authentication | Laravel Fortify |
| Authorization | Role-Based Access Control (RBAC) |
| Testing | Laravel Artisan Test |
| Version Control | Git & GitHub |
| Architecture | Modular Monolith |

## System Architecture

MENTORA terdiri atas delapan modul utama dalam satu aplikasi Laravel. Setiap modul memiliki tanggung jawab yang jelas; implementasi fitur dilakukan secara bertahap sesuai kebutuhan.

```mermaid
flowchart TD
    U[Guest / Authenticated Users] --> UI[Vue 3 + TypeScript + Inertia.js]
    UI --> L[Laravel Application]
    L --> I[Identity & Access Control]
    I --> S[Scholarship]
    I --> A[Article]
    I --> E[Event]
    I --> M[Matching]
    I --> T[Tracker]
    I --> G[Governance]
    I --> N[Analytics]
    S --> DB[(PostgreSQL)]
    A --> DB
    E --> DB
    M --> DB
    T --> DB
    G --> DB
    N --> DB
    I --> DB
```

Diagram tersebut menunjukkan rancangan konseptual sistem, termasuk modul yang masih direncanakan, bukan representasi seluruh dependensi kode aktual.

### Module Responsibilities

| Modul | Tanggung jawab |
| --- | --- |
| `Identity` | Autentikasi, RBAC, akun, profil pendidikan, onboarding, dan pendampingan Guardian. |
| `Scholarship` | Informasi, katalog, persyaratan, dan pengelolaan beasiswa. |
| `Matching` | Eligibility Checker dan Smart Recommendation. |
| `Tracker` | Beasiswa tersimpan, tahapan pendaftaran, dokumen, dan tenggat. |
| `Article` | Artikel dan panduan pendidikan. |
| `Event` | Event dan webinar. |
| `Governance` | Verifikasi, moderasi, dan pengawasan alur konten. |
| `Analytics` | Statistik, monitoring, dan pelaporan. |

### Project Structure

```text
MENTORA/
├── app/
│   ├── Modules/
│   │   ├── Analytics/
│   │   ├── Article/
│   │   ├── Event/
│   │   ├── Governance/
│   │   ├── Identity/
│   │   ├── Matching/
│   │   ├── Scholarship/
│   │   └── Tracker/
│   ├── Providers/
│   └── Shared/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── public/
├── resources/
│   ├── css/
│   └── js/
│       ├── components/
│       └── pages/
│           └── Mentora/
├── routes/
├── storage/
├── tests/
├── artisan
├── composer.json
└── package.json
```

Pemisahan lapisan pada modul, seperti `Identity`, mencakup `Domain`, `Application`, `Infrastructure`, dan `Presentation` untuk memisahkan aturan bisnis, use case, penyimpanan data, dan antarmuka HTTP.

## Local Development

### Prasyarat

- PHP dan Composer sesuai persyaratan `composer.json`.
- Node.js dan npm sesuai persyaratan proyek.
- PostgreSQL dengan database development khusus MENTORA.
- Git.

### Instalasi dari repository

```bash
git clone https://github.com/FathonyS073/Website-Mentora.git
cd Website-Mentora
composer install
npm ci
```

Gunakan `npm install` apabila lockfile npm belum tersedia. Untuk PowerShell, buat konfigurasi lokal hanya apabila `.env` belum ada:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
```

Atur koneksi PostgreSQL pada `.env` menggunakan database lokal yang telah dibuat. Contoh konfigurasi:

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=mentora
DB_USERNAME=YOUR_LOCAL_DB_USER
DB_PASSWORD=YOUR_LOCAL_DB_PASSWORD
MAIL_MAILER=log
```

Setelah memastikan koneksi database lokal benar, jalankan migration. Pada instalasi baru, katalog role dan permission dapat diinisialisasi melalui seeder RBAC yang tersedia:

```bash
php artisan migrate
php artisan db:seed --class=RbacPermissionSeeder
```

Seeder RBAC menyinkronkan grant role sesuai matriks permission. Jalankan pada database development yang tepat; seeder ini tidak memberikan role kepada akun pengguna. Untuk instalasi baru, ikuti prosedur bootstrap SuperAdmin yang tersedia di proyek apabila akun administratif diperlukan.

Jalankan backend dan frontend di terminal terpisah:

```bash
php artisan serve
```

```bash
npm run dev
```

Akses aplikasi di `http://127.0.0.1:8000` apabila menggunakan port default tersebut.

### Production build

```bash
npm run build
```

## Security & Privacy

- Pemeriksaan role dan permission dilakukan pada sisi server.
- SuperAdmin tidak secara otomatis melewati seluruh pembatasan role.
- Akses terhadap data Member memerlukan hubungan pendampingan yang disetujui dan cakupan izin yang sesuai.
- Kode pendampingan menggunakan nilai acak, disimpan dalam bentuk hash, berlaku terbatas, dan hanya dapat digunakan satu kali.
- Persetujuan dapat dicabut oleh Member; akses diperiksa kembali pada permintaan berikutnya.
- Token aktivasi, password, SMTP key, dan konfigurasi rahasia tidak boleh dimasukkan ke repository.

Pengujian yang telah dilakukan bukan pengganti audit keamanan production. Verifikasi legal wali dan kebijakan perlindungan pengguna di bawah umur masih perlu diselesaikan sebelum peluncuran.

## Testing

Jalankan pengujian dengan database testing yang terisolasi dari database development dan production:

```bash
php artisan test
```

Pengujian modul Identity secara terarah:

```bash
php artisan test --filter=MemberOnboardingTest
php artisan test --filter=GuardianLinkWorkflowTest
php artisan test --filter=GuardianDashboardIntegrationTest
php artisan test --filter=RoleDashboardRedirectTest
```

Checkpoint **S2-03E** (`26c8487`) mencatat **241 tests passed, 1,426 assertions**, dan tidak ada kegagalan dalam pengujian tersebut. Angka ini merupakan hasil pengujian pada checkpoint, bukan status CI yang diperbarui secara otomatis.

## Development Roadmap

| Sprint | Fokus | Status |
| --- | --- | --- |
| S0 | Project Foundation | Selesai tahap fondasi |
| S1 | Public Website | Selesai tahap fondasi |
| S2 | Identity & Role-Based Dashboards | Dalam pengembangan |
| S3 | Scholarship & Content Management | Direncanakan |
| S4 | Eligibility Checker | Direncanakan |
| S5 | Smart Recommendation | Direncanakan |
| S6 | Saved Scholarships & Application Tracker | Direncanakan |
| S7 | Advanced Features & Notifications | Direncanakan |
| S8 | Analytics & Reporting | Direncanakan |
| S9 | Final Testing & Deployment | Direncanakan |

Roadmap setelah Sprint 2 merupakan rencana pengembangan yang dapat disesuaikan dengan kebutuhan proyek.

## Project Status

MENTORA sedang dikembangkan sebagai proyek Rekayasa Perangkat Lunak (RPL) dengan pendekatan pengembangan modular dan bertahap. Pengembangan saat ini berfokus pada dashboard berbasis role dan persiapan layanan email transaksional terpusat.

**Repository:** [Website-Mentora](https://github.com/FathonyS073/Website-Mentora)

---

**MENTORA — Discover opportunities, prepare with confidence, and build your future.**
