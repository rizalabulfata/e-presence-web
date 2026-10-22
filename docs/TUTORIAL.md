# Panduan Lengkap Penggunaan Aplikasi SchoolAbsen (E-Presence)
## Tutorial End-to-End: Administrasi, Presensi RFID, Guru, dan Aplikasi Orang Tua

Dokumen ini merupakan panduan operasional terpadu sistem absensi sekolah digital berbasis kartu RFID, aplikasi guru, dan aplikasi mobile wali murid. Panduan ini mencakup seluruh siklus penggunaan mulai dari pengaturan sekolah, input data guru & siswa, siklus registrasi kartu RFID, absensi gerbang (kiosk), hingga fitur wali murid.

---

## Daftar Isi
1. [Gambaran Umum & Hak Akses](#1-gambaran-umum--hak-akses)
2. [Langkah 1: Konfigurasi Awal Sekolah](#2-langkah-1-konfigurasi-awal-sekolah)
3. [Langkah 2: Manajemen Guru, Siswa, dan Wali Murid](#3-langkah-2-manajemen-guru-siswa-dan-wali-murid)
4. [Langkah 3: Registrasi dan Pengelolaan Kartu RFID](#4-langkah-3-registrasi-dan-pengelolaan-kartu-rfid)
5. [Langkah 4: Operasional Terminal Scanner Gerbang (Kiosk)](#5-langkah-4-operasional-terminal-scanner-gerbang-kiosk)
6. [Langkah 5: Panduan Kerja Guru & Staf](#6-langkah-5-panduan-kerja-guru--staf)
7. [Langkah 6: Panduan Aplikasi Orang Tua / Wali Murid](#7-langkah-6-panduan-aplikasi-orang-tua--wali-murid)
8. [Langkah 7: Laporan, Ekspor Data, dan Notifikasi Sistem](#8-langkah-7-laporan-ekspor-data-dan-notifikasi-sistem)
9. [Troubleshooting & Tanya Jawab (FAQ)](#9-troubleshooting--tanya-jawab-faq)

---

## 1. Gambaran Umum & Hak Akses

Sistem menggunakan kontrol akses berbasis peran (RBAC) dengan pemisahan wewenang multi-sekolah (*multi-tenant*):

| Peran (*Role*) | Ruang Lingkup & Wewenang Utama |
|---|---|
| **Super Admin** | Akses penuh platform lintas sekolah, pendaftaran tenant sekolah baru, pemeliharaan teknis. |
| **School Admin** | Pengelola utama sekolah: konfigurasi sistem, data roster, penerbitan kartu, hak akses akun. |
| **Operator Presensi** | Petugas gerbang: monitoring scanner gerbang, pencatatan presensi manual, pendaftaran kartu di kiosk. |
| **Wali Kelas / Guru** | Absensi mengajar (*session roll-call*), pemantauan kehadiran rombel, verifikasi izin siswa. |
| **Wali Murid** | Aplikasi mobile: notifikasi *real-time* kehadiran anak, pengajuan izin/sakit, lapor kartu hilang. |

> [!IMPORTANT]
> **Prinsip Keamanan RFID (Zero Raw-UID Storage):**
> Sistem tidak pernah menyimpan UID kartu fisik dalam bentuk teks biasa (*plain text*). Semua UID dienkripsi menjadi hash kriptografis (*salted SHA-256*) di sisi server untuk melindungi privasi dan mencegah kloning kartu.

---

## 2. Langkah 1: Konfigurasi Awal Sekolah

Sebelum memulai kegiatan operasional harian, Administrator Sekolah mengatur preferensi sekolah pada Panel Admin:

1. Buka browser dan masuk ke **Panel Admin** (`/admin`).
2. Pada menu navigasi sebelah kiri, pilih **Pengaturan** &rarr; **Pengaturan Sekolah**.
3. Sesuaikan parameter utama:
   - **Nama Sekolah & Zona Waktu:** Pilih zona waktu yang tepat (misal: `Asia/Jakarta`, `Asia/Makassar`, atau `Asia/Jayapura`).
   - **Bahasa Baku Sistem (*Default Locale*):** `id` (Bahasa Indonesia) atau `en` (English).
   - **Gaya Bahasa Notifikasi (*Tone*):**
     - *Santai:* Gaya bahasa bersahabat dan hangat untuk notifikasi orang tua (contoh: *"Alhamdulillah, ananda Budi sudah sampai di sekolah..."*).
     - *Resmi:* Gaya bahasa formal institusional tanpa emoji.
   - **Emoji Notifikasi Kedatangan:** Centang untuk menyertakan ikon visual ramah keluarga pada pesan notifikasi push.
   - **Notifikasi Status Kartu ke Wali:** Aktifkan agar sistem otomatis mengirim notifikasi ke aplikasi orang tua saat kartu anak diganti, ditangguhkan, atau diaktifkan kembali.
   - **Ambang Batas Kartu Tak Dikenal:** Tentukan toleransi jumlah scan kartu tidak terdaftar (contoh: 5 scan per hari) sebelum sistem memicu peringatan ke petugas piket/admin.
4. Klik tombol **Simpan Perubahan**.

---

## 3. Langkah 2: Manajemen Guru, Siswa, dan Wali Murid

### A. Menambahkan Staf / Guru
1. Masuk ke menu **Roster / Personil** &rarr; **Guru**.
2. Klik tombol **Buat Guru Baru**.
3. Isi informasi data pendidik:
   - **Nama Lengkap:** Nama resmi beserta gelar.
   - **Nama Panggilan (*Nickname*):** Nama sapaan akrab (contoh: *Pak Hadi*, *Bu Sri*) untuk keperluan salam dan notifikasi.
   - **NIP / Kode Guru:** Nomor Induk Pegawai.
   - **Email & Nomor WhatsApp:** Digunakan untuk pengiriman akun login dan notifikasi dinas.
   - **Mata Pelajaran & Penugasan Mengajar:** Pilih rumpun mata pelajaran yang diampu.
4. Centang opsi **Buat Akun Login Pengguna** jika guru memerlukan akses ke panel absensi mengajar. Pilih peran **Guru Mata Pelajaran** atau **Wali Kelas**.
5. Klik **Simpan**.

### B. Menambahkan Siswa & Memetakan Rombel (Kelas)
1. Buka menu **Roster / Personil** &rarr; **Siswa**.
2. Klik **Buat Siswa Baru**.
3. Lengkapi formulir:
   - **Nama Lengkap:** Nama sesuai akta lahir.
   - **Nama Panggilan (*Nickname*):** Nama sapaan anak (digunakan pada sapaan kiosk gerbang dan pesan push ke orang tua).
   - **Nomor Induk Siswa (NIS/NISN):** Nomor unik siswa di sekolah.
   - **Kelas / Rombel:** Pilih rombongan belajar aktif (contoh: *X MIPA 1*).
   - **Jenis Kelamin & Status:** Pastikan berstatus *Aktif*.
4. Klik **Simpan**.

### C. Menghubungkan Wali Murid ke Siswa
1. Masuk ke menu **Roster / Personil** &rarr; **Wali Murid**.
2. Klik **Tambah Wali Murid** atau edit data wali yang sudah ada.
3. Tentukan preferensi sapaan keluarga pada kolom **Panggilan Sapaan (*Address Preference*)**:
   - `Ayah` / `Bunda` / `Bapak` / `Ibu` / `Ayah/Bunda`.
4. Pada tab **Anak Asuh / Hubungan Siswa**, pilih nama siswa yang diasuh dan jenis hubungan (*Ayah Kandung*, *Ibu Kandung*, atau *Wali*).
5. Buat atau perbarui kredensial akun mobile (Email / Nomor HP dan Kata Sandi) untuk login aplikasi orang tua.
6. Klik **Simpan**.

---

## 4. Langkah 3: Registrasi dan Pengelolaan Kartu RFID

Sistem menyediakan 4 pilihan metode registrasi kartu sesuai situasi lapangan:

### Metode 1: Pendaftaran Cepat Massal (*Rapid Enrolment*)
*Sangat disarankan saat awal tahun ajaran baru atau pembagian kartu serentak.*
1. Buka menu **Roster / Personil** &rarr; **Pendaftaran Cepat Kartu**.
2. Pasang alat USB RFID Reader pada komputer admin/petugas.
3. Pilih sasaran pendaftaran: **Siswa Belum Punya Kartu** atau **Guru Belum Punya Kartu**.
4. Sistem akan otomatis menampilkan nama personil berikutnya dalam antrean.
5. Tempelkan kartu RFID baru ke alat pembaca (reader USB).
6. Input nomor fisik kartu (tersedia fitur auto-increment nomor cetak kartu).
7. Tekan tombol **Tugaskan & Lanjut Berikutnya** (atau tekan `Enter`). Kartu langsung aktif dalam hitungan detik.

### Metode 2: Impor Massal Melalui File CSV (*Card Import*)
*Digunakan jika kartu dicetak oleh pihak vendor dengan daftar serial UID yang sudah diekspor ke file spreadsheet.*
1. Masuk ke menu **Roster / Personil** &rarr; **Impor Kartu**.
2. Unduh templat file CSV yang disediakan pada halaman.
3. Isi kolom: `person_identifier` (NIS atau NIP), `card_number`, dan `raw_uid`.
4. Unggah file CSV dan klik **Mulai Impor**.
5. Sistem melakukan verifikasi, hashing UID secara aman, dan langsung memetakan kepemilikan kartu.

### Metode 3: Pendaftaran Langsung di Kiosk Gerbang (*On-the-spot Kiosk*)
*Digunakan ketika ada siswa baru atau penggantian darurat langsung di depan terminal absensi.*
1. Pada layar Scanner Kiosk (`/scan`), tempelkan kartu RFID yang belum terdaftar.
2. Terminal akan menampilkan kartu berwarna merah dengan status **"Kartu Belum Terdaftar"** beserta tombol **Daftarkan Kartu**.
3. Petugas piket/operator menekan tombol **Daftarkan Kartu**.
4. Masukkan **Email & Kata Sandi Operator** untuk otentikasi keamanan.
5. Ketik nama atau NIS siswa pada kolom pencarian.
6. Pilih siswa dari daftar hasil pencarian, periksa kembali kecocokan data, dan klik **Tugaskan Kartu Sekarang**.
7. Kartu langsung aktif dan terminal langsung menyinkronkan data terbaru.

### Metode 4: Antrean Kartu Belum Terdaftar (*Unassigned Cards Queue*)
*Jika saat jam sibuk pagi hari siswa menempelkan kartu yang belum diinput datanya.*
1. Siswa tetap menempelkan kartu di gerbang; scanner mencatat jejak scan tersebut secara aman.
2. Operator/Admin membuka menu **Roster** &rarr; **Antrean Kartu Belum Terdaftar** di Panel Admin.
3. Halaman menampilkan daftar seluruh kartu tak dikenal yang baru saja ditap di gerbang.
4. Klik tombol **Tugaskan Pemilik** pada baris kartu yang bersangkutan.
5. Pilih siswa pemilik kartu pada jendela modal dan klik **Simpan Penugasan**.

---

### Tindakan Siklus Hidup Kartu (*Card Lifecycle Actions*)

Setiap saat pengelola dapat mengelola kartu dari menu detail Siswa/Guru melalui tab **Daftar Kartu RFID**:

- **Ganti Kartu (*Replace Card*):** Digunakan saat kartu lama rusak atau hilang dan siswa mendapatkan kartu pengganti baru. Kartu lama otomatis beralih status menjadi *Replaced*, dan kartu baru langsung aktif tanpa menghapus riwayat kehadiran lama.
- **Tangguhkan (*Suspend*):** Digunakan saat kartu tertinggal di rumah. Kartu dinonaktifkan sementara dan dapat diaktifkan kembali sewaktu-waktu (*Reinstate*).
- **Blokir Permanen (*Block*):** Digunakan jika kartu dicuri atau hilang permanen. Kartu ini tidak akan pernah dapat digunakan lagi di scanner mana pun.
- **Pensiun (*Retire*):** Digunakan otomatis saat siswa lulus atau mutasi sekolah.

---

## 5. Langkah 4: Operasional Terminal Scanner Gerbang (Kiosk)

Terminal scanner gerbang dapat dioperasikan menggunakan tablet Android, PC layar sentuh, atau Raspberry Pi dengan USB RFID Reader / Web NFC.

### A. Pemasangan & Pairing Terminal Kiosk
1. Buka browser (disarankan Google Chrome atau Microsoft Edge) pada perangkat terminal dan akses alamat:
   ```
   https://domain-sekolah.sch.id/scan
   ```
2. Jika perangkat belum terhubung, layar akan menampilkan modal **Hubungkan Perangkat (*Pairing*)**.
3. Administrator memasukkan **Token Pairing Scanner** yang tertera pada Panel Admin (**Perangkat & Scanner** &rarr; **Daftar Perangkat**).
4. Klik **Hubungkan**. Terminal akan mengunduh snapshot data lokal (nama, rombel, dan hash kartu) ke database browser (*IndexedDB*).

### B. Alur Penempelan Kartu Saat Kedatangan / Kepulangan
Saat kartu RFID didekatkan pada alat pembaca:
- **Layar Hijau & Suara Sukses (*Success Chime*):**
  Menampilkan salam, nama panggilan siswa, kelas, waktu absensi, dan foto siswa. Notifikasi instan langsung dikirim ke HP orang tua.
- **Layar Kuning (*Unassigned Card*):**
  Kartu belum dipetakan ke siswa mana pun. Jejak kartu disimpan di server untuk ditugaskan melalui antrean admin.
- **Layar Merah (*Blocked / Suspended*):**
  Peringatan bahwa kartu telah diblokir/ditangguhkan. Terdapat panduan bagi petugas untuk melakukan verifikasi manual agar siswa tetap dapat masuk sekolah.

### C. Keandalan Mode Offline (*Offline-First Resilience*)
Jika koneksi internet sekolah terputus:
- Terminal tetap berfungsi 100% normal menggunakan cache lokal.
- Setiap aktivitas scan disimpan dalam antrean aman lokal (*IndexedDB Outbox*).
- Begitu koneksi internet kembali pulih, terminal secara otomatis melakukan sinkronisasi latar belakang (*background sync*) ke server tanpa duplikasi data (*idempotency guaranteed*).

---

## 6. Langkah 5: Panduan Kerja Guru & Staf

### A. Presensi Sesi Jam Mengajar (*Roll Call*)
Guru mata pelajaran melakukan absensi harian di dalam kelas:
1. Masuk ke **Panel Guru** atau menu **Akademik** &rarr; **Sesi Jadwal Pelajaran**.
2. Pilih jadwal mengajar aktif pada hari dan jam tersebut.
3. Sistem menampilkan daftar siswa di kelas tersebut beserta status absensi gerbang paginya.
4. Guru menandai kehadiran siswa yang hadir, izin, sakit, atau alpa.
5. Klik **Simpan Presensi Mengajar**.

### B. Verifikasi Kehadiran oleh Wali Kelas
1. Wali Kelas membuka menu **Kehadiran** &rarr; **Rekapitulasi Kelas**.
2. Wali kelas dapat melihat ringkasan siswa yang belum hadir atau siswa yang memiliki anomali kehadiran (misal: scan gerbang masuk tanpa scan kelas).
3. Wali kelas dapat menyetujui permohonan izin dari orang tua siswa binaannya.

---

## 7. Langkah 6: Panduan Aplikasi Orang Tua / Wali Murid

Aplikasi mobile orang tua dirancang agar ramah pengguna, ringan, dan komunikatif.

### A. Masuk Akun & Personalisasi Panggilan
1. Orang tua membuka aplikasi **SchoolAbsen Mobile**.
2. Masukkan email/nomor ponsel dan kata sandi yang telah didaftarkan sekolah.
3. Pada saat pertama kali masuk, aplikasi menyapa wali murid dan memberikan pilihan sapaan akrab:
   - Pilih: **Ayah**, **Bunda**, **Bapak**, atau **Ibu**.
4. Pilihan ini memastikan seluruh notifikasi push memanggil orang tua dengan sebutan yang hangat dan tepat.

### B. Pemantauan Kehadiran & Notifikasi Push Real-time
- Setiap kali anak menempelkan kartu di gerbang sekolah, orang tua menerima notifikasi instan:
  > *"Bunda, ananda Rizky sudah sampai di sekolah dengan selamat pada pukul 06.45 WIB. Selamat belajar! 🎒"*
- Menu **Riwayat Presensi** menampilkan kalender kehadiran bulanan lengkap dengan jam masuk, jam pulang, dan status keterlambatan.

### C. Pemantauan Kartu & Lapor Kartu Hilang
Jika anak mengabarkan bahwa kartu pelajarnya hilang di perjalanan atau di sekolah:
1. Buka menu **Profil Anak** &rarr; **Kartu Pelajar**.
2. Aplikasi menampilkan informasi status kartu: **Aktif**. (Nomor UID dirahasiakan demi keamanan).
3. Klik tombol merah **Lapor Kartu Hilang**.
4. Konfirmasi pelaporan dengan menekan **Ya, Bekukan Kartu Sekarang**.
5. **Hasil Instan:**
   - Kartu langsung berubah status menjadi *Ditangguhkan (Suspended)* secara *real-time*.
   - Kartu tidak dapat disalahgunakan oleh pihak lain.
   - Pihak sekolah (Admin & Operator Piket) langsung menerima notifikasi peringatan di panel sekolah bahwa kartu siswa tersebut hilang.
   - Aplikasi menyajikan panduan bahwa anak tetap dapat hadir ke sekolah melalui pencatatan manual oleh petugas piket hingga kartu pengganti dicetak.

### D. Pengajuan Surat Izin / Sakit
1. Buka menu **Izin & Sakit** &rarr; **Ajukan Permohonan Izin**.
2. Pilih nama anak (jika memiliki lebih dari satu anak di sekolah yang sama).
3. Pilih jenis permohonan: **Sakit** atau **Izin Keperluan Keluarga**.
4. Tentukan tanggal mulai dan tanggal selesai izin.
5. Tuliskan keterangan singkat dan lampirkan foto surat dokter atau surat izin tertulis.
6. Klik **Kirim Permohonan**. Status verifikasi oleh wali kelas dapat dipantau langsung dari aplikasi.

---

## 8. Langkah 7: Laporan, Ekspor Data, dan Notifikasi Sistem

### A. Laporan & Audit Kartu RFID (`/admin/cards-report`)
Untuk transparansi dan tata kelola sarana prasarana sekolah, Administrator dapat membuka menu **Laporan Kartu RFID**:
- **Tab 1: Siswa Tanpa Kartu:** Mendata siswa aktif yang belum memiliki kartu fisik aktif.
- **Tab 2: Kartu Diterbitkan (Periode):** Menampilkan histori pencetakan dan penugasan kartu dalam rentang tanggal tertentu beserta nama petugas penerbit.
- **Tab 3: Riwayat Penggantian Kartu:** Mengidentifikasi siswa yang sering melakukan penggantian kartu (misal akibat sering hilang/rusak).
- **Tab 4: Scan Tak Dikenal:** Merekam histori scan kartu asing di seluruh scanner gerbang.
- **Tab 5: Percobaan Kartu Diblokir:** Memantau upaya penempelan kartu yang sudah berstatus diblokir permanen atau ditangguhkan.

### B. Ekspor Data Laporan (Pilihan Bahasa Indonesia / Inggris)
1. Pada halaman **Laporan Kartu RFID**, pilih tab yang ingin diekspor.
2. Tentukan bahasa laporan pada pilihan di sebelah tombol ekspor:
   - `ID (Indonesia)`: Judul kolom, peran, dan status kartu menggunakan terminologi Bahasa Indonesia.
   - `EN (English)`: Judul kolom dan keterangan disajikan dalam Bahasa Inggris internasional.
3. Klik tombol **Ekspor CSV (Tab Ini)**. Berkas `.csv` akan langsung terunduh rapi dan siap dibuka di Microsoft Excel atau Google Sheets.

### C. Pusat Notifikasi Panel (*Database Notifications*)
Ikon lonceng di pojok kanan atas Panel Admin menampilkan notifikasi aktif:
- Pemberitahuan kartu hilang yang dilaporkan oleh orang tua murid.
- Peringatan lonjakan kartu tak dikenal (*Unknown Card Threshold Alert*) jika terdeteksi aktivitas scan mencurigakan di gerbang.

---

## 9. Troubleshooting & Tanya Jawab (FAQ)

#### Q1: Siswa lupa membawa kartu RFID, bagaimana cara mencatat kehadirannya?
> **Jawaban:** Petugas di gerbang cukup membuka menu pencarian manual pada kiosk scanner atau melalui Panel Admin menu **Kehadiran** &rarr; **Input Presensi Manual**. Cari nama siswa, dan tandai kehadirannya. Sistem tetap mencatat kehadiran tepat waktu dan orang tua tetap menerima notifikasi kedatangan.

#### Q2: Kartu siswa dilaporkan hilang oleh orang tua di aplikasi, namun kemudian ditemukan di dalam tas. Bagaimana cara mengaktifkannya kembali?
> **Jawaban:** Demi menjaga integritas audit, wali murid tidak dapat mengaktifkan kembali kartu yang telah dilaporkan hilang secara mandiri. Administrator atau petugas piket membuka menu **Siswa** &rarr; **Daftar Kartu RFID**, lalu klik tombol **Aktifkan Kembali (*Reinstate*)** pada kartu tersebut.

#### Q3: Bagaimana jika jam di komputer gerbang tidak sinkron dengan waktu server?
> **Jawaban:** Kiosk dilengkapi fitur mitigasi *clock drift*. Setiap paket scan yang dikirim menyertakan informasi selisih detik (*drift seconds*). Jika selisih melebihi ambang batas toleransi (misal 5 menit), sistem tetap menerima absensi namun menandai catatan tersebut sebagai anomali waktu (*Drift Anomaly*) untuk diverifikasi teknisi sekolah.

---

*Dokumen ini dibuat dan diverifikasi untuk implementasi sistem SchoolAbsen versi produksi.*
