# Checklist Skenario Pengujian Manual (Guru, Staff, Murid, Orangtua)

Dokumen ini berisi daftar skenario uji manual (*end-to-end*) untuk 4 aktor utama (**Guru**, **Staff**, **Murid**, dan **Orangtua**) berdasarkan implementasi aktual pada panel admin (`/admin`), kiosk gerbang (`/scan`), scanner kelas (`/scan/{code}`), dan API (`/api/v1`).

---

## Persiapan Data Awal (Seeder Default)

Berdasarkan [DatabaseSeeder.php](../database/seeders/DatabaseSeeder.php) dan [RolesAndPermissionsSeeder.php](../database/seeders/RolesAndPermissionsSeeder.php), data demo yang tersedia secara default adalah:

- **Sekolah:** `SMP Negeri 1 Surabaya` (`SMPN1SBY`), zona waktu `Asia/Jakarta`
- **Jadwal Reguler (Senin–Jumat):** masuk `06:00:00`, batas tepat waktu `07:00:00` (+ toleransi `5` menit pada seeder), pulang `14:00:00` (Jumat `11:30:00`)
- **Admin Sekolah:** `admin@school.sch.id` / `password123` (`school_admin`)
- **Guru / Wali Kelas (`homeroom_teacher`):** `guru@school.sch.id` / `password123` (`Dra. Endang Purwanti, M.Pd`, `NIP-198001012005012001`, wali kelas `7-A`)
- **Staff (`staff`):**
  - `tu@school.sch.id` / `password123` (Staf TU & Presensi)
  - `operator@school.sch.id` / `password123` (Operator Gerbang)
  - `staf@school.sch.id` / `password123` (`Hendra Setiawan, A.Md`, `PEG-202001001` — tertaut ke profil `Person`)
- **Murid (Kelas `7-A`):**
  - `Ahmad Fatih Pratama` (`NIS-2026001`, UID RFID: `A1B2C3D4`)
  - `Siti Aisyah Azzahra` (`NIS-2026002`, UID RFID: `E5F6A7B8`)
- **Orangtua / Wali (`guardian`):** `Bambang Pratama` (No. HP: `081234567890`, email: `bambang@example.com`, tertaut ke `Ahmad Fatih Pratama`)

> **Prasyarat Uji `/scan/{code}`:** `DatabaseSeeder` belum membuat data `Subject` dan `TimetableSession`. Login terlebih dahulu sebagai `admin@school.sch.id` ke `/admin/subjects` (buat mapel, mis. `unique_code`: `matematika-7a`) dan `/admin/timetable-sessions` (buat jadwal aktif kelas `7-A` untuk hari ini dengan guru `Dra. Endang Purwanti, M.Pd`).

---

## 1. Checklist Skenario: GURU (`homeroom_teacher` / `teacher`)

**Akun uji:** `guru@school.sch.id` / `password123`

### 1.1 Panel Admin (`/admin`) & Pembatasan Data Scope
- [x] **Login Panel Admin:** Buka `/admin/login`, masuk sebagai `guru@school.sch.id` → berhasil masuk ke Dashboard `/admin`.
- [x] **Verifikasi Menu yang Tampil:** Pastikan menu administratif sistem (`Users`, `Roles`, `SchoolSettings`, `Schools`, `IndexLoginAppearance`) tidak muncul.
- [x] **Verifikasi Data Scope Kelas & Siswa:** Buka `/admin/students` dan `/admin/class-groups` → hanya siswa dan kelas di mana guru tersebut menjadi wali kelas atau pengajar yang tampil.
- [x] **Kelola Jadwal & Roll Call di Panel (`/admin/timetable-sessions`):**
  - [x] Klik aksi **Buka Scan** (`open_scan`) pada salah satu baris jadwal → diarahkan ke `/scan/{unique_code}`.
  - [x] Coba aksi **Tandai Siswa** (`mark_student`) → status siswa tersimpan.
  - [x] Coba aksi **Sinkron dari Gerbang** (`sync_gate`) → menurunkan status `derived_gate` dari data gerbang hari itu tanpa menimpa baris `teacher_mark`.

### 1.2 Presensi Kelas `/scan/{code}` sebagai Guru Pengampu Resmi
- [x] **Buka Halaman Mapel:** Akses `/scan/{unique_code}` saat login sebagai `guru@school.sch.id`.
- [x] **Pilih Sesi Jadwal:** Cek dropdown sesi memilih jadwal hari ini (atau pilih lewat `?session_id=...`). Pastikan lencana menampilkan **Guru Pengampu** dan status **TERKUNCI**.
- [x] **Buka Sesi:** Klik **Buka Presensi Kelas (Sebagai Guru Pengampu)** → status berubah menjadi **SESI AKTIF**, form input kartu dan daftar roster siswa tampil.
- [x] **Tap RFID / Ketik NIS (Hadir Tepat Waktu):** Sebelum `start_time` jadwal, masukkan UID `A1B2C3D4` atau ketik `NIS-2026001` → kartu hasil menampilkan **Hadir**, statistik *Hadir* bertambah, dan progress bar meningkat.
- [ ] **Tap RFID / Ketik NIS (Terlambat):** Pada sesi yang `start_time`-nya sudah lewat, masukkan `E5F6A7B8` atau `NIS-2026002` → kartu hasil menampilkan **Terlambat**, statistik *Terlambat* bertambah.
- [ ] **Tandai Manual (Aksi Cepat):** Pada tabel roster siswa, klik tombol **Sakit**, **Izin**, **Alpa**, dan **Hadir** → status baris, kartu hasil, dan statistik langsung berubah.
- [ ] **Cari & Filter Roster:** Ketik nama/NIS di kotak pencarian dan klik filter (`Semua`, `Belum Tap`, `Hadir`, `Terlambat`, `S/I/A`) → daftar terfilter sesuai pilihan.
- [ ] **Audio Mute & Pengalih Bahasa:** Uji tombol bisukan suara dan pengalih bahasa `ID`/`EN`, lalu refresh halaman untuk memastikan status tetap tersimpan.
- [ ] **Tutup Sesi:** Klik **Tutup Sesi** dan konfirmasi → status kembali **TERKUNCI** dan form scan tertutup.

### 1.3 Presensi Kelas `/scan/{code}` sebagai Guru Pengganti
- [ ] **Siapkan Sesi Guru Lain:** Buat satu jadwal untuk mapel yang sama dengan pengampu resmi guru lain (atau belum ditugaskan).
- [ ] **Cek Indikator Pengganti:** Buka `/scan/{unique_code}?session_id={id}` dengan akun `guru@school.sch.id` → tampil lencana **Bukan Pengampu** dan kotak **Otorisasi Guru Pengganti**.
- [ ] **Buka sebagai Pengganti:** Klik **Buka Presensi sebagai Guru Pengganti** dan konfirmasi → lakukan tap atau tandai manual satu siswa → pastikan muncul catatan **Pengganti: Dra. Endang Purwanti, M.Pd** pada baris siswa.

### 1.4 Presensi Pribadi Guru & API Guru
- [ ] **Tap Pribadi di Gerbang (`/scan`):** Setelah guru memiliki kartu RFID aktif, tap kartu guru di `/scan` untuk cek hadir, terlambat, pulang, dan **Pulang Lebih Awal** (alasan khusus guru/staf, mis. *Dinas Luar / Rapat Eksternal*).
- [ ] **API Guru (`/api/v1/teacher/*`):**
  - [ ] `GET /api/v1/teacher/sessions` → menampilkan daftar sesi mengajar guru pada tanggal terkait.
  - [ ] `GET /api/v1/teacher/sessions/{id}/roster` → menampilkan roster siswa sesi tersebut.
  - [ ] `POST /api/v1/teacher/sessions/{id}/roll-call` → berhasil menyimpan status (`present`/`late`/`sick`/`excused`/`absent`) + `remarks`.

### 1.5 Negative Test Guru
- [ ] **Akses URL Terlarang:** Akses langsung `/admin/users`, `/admin/school-settings`, dan `/admin/schools` → ditolak (`403 Forbidden`).
- [ ] **Tap Siswa Kelas Lain di `/scan/{code}`:** Masukkan UID/NIS siswa kelas selain kelas sesi aktif → ditolak dengan status **Gagal** (`wrong_class`, HTTP `422`).
- [ ] **Akses tanpa Login:** Buka `/scan/{code}` di jendela incognito → dialihkan ke `/admin/login`.

---

## 2. Checklist Skenario: STAFF (`staff` — Staf TU / Admin Presensi / Operator Gerbang)

**Akun uji:** `tu@school.sch.id`, `operator@school.sch.id`, `staf@school.sch.id` (`password123`)

### 2.1 Operasional Terminal Kiosk (`/scan`)
- [ ] **Pairing Perangkat Kiosk:** Buka `/scan` di browser baru/incognito. Isi `PairingModal` dengan `operator@school.sch.id` / `password123`, nama & lokasi perangkat → klik **Pasangkan & Unduh Data Roster** → status menjadi **ONLINE** dan snapshot lokal tersimpan.
- [ ] **Pengalih Bahasa & Audio:** Uji ganti bahasa `ID`/`EN` dan tombol mute suara pada StatusBar.
- [ ] **Ganti Mode Terminal:** Uji mode **Otomatis**, **Masuk Saja**, dan **Pulang Saja**.
- [ ] **Presensi Manual (Tanpa Kartu) + PIN Operator:**
  - [ ] Klik **Presensi Manual** → cari `Ahmad Fatih Pratama` → klik **Tandai Hadir**.
  - [ ] Jika PIN belum pernah disetel, masukkan PIN baru 4–6 digit (mis. `1234`) → konfirmasi → presensi manual tercatat.
  - [ ] Ulangi presensi manual dan masukkan PIN salah → muncul pesan PIN salah. Masukkan PIN benar → berhasil.
- [ ] **Kunci Layar Terminal (Manual & Otomatis):**
  - [ ] Klik tombol **Kunci** → terminal terkunci dan input scan tidak diproses. Buka kembali menggunakan PIN `1234`.
  - [ ] Uji auto-lock setelah **5 menit** tanpa aktivitas (saat `operator_pin` sudah disetel).
- [ ] **Pulang Lebih Awal (`EarlyDepartureModal`):**
  - [ ] Pastikan siswa sudah check-in hari ini, pilih mode **Pulang Saja** sebelum `checkout_start` (`14:00`), lalu tap kartu siswa.
  - [ ] Uji klik **Batalkan Tap** → event tidak dicatat ke `Riwayat Tap Terakhir`.
  - [ ] Tap ulang, pilih *Keperluan Mendesak Lainnya* tanpa catatan → validasi menolak. Isi catatan lalu simpan → muncul **PRESENSI PULANG** + catatan alasan.
- [ ] **Pendaftaran Kartu Baru di Kiosk (Saat Online):**
  - [ ] Tap kartu dengan UID baru (mis. `DEADBEEF`) → tampil **KARTU TIDAK TERDAFTAR** dan tombol **Daftarkan Kartu Ini (Operator)**.
  - [ ] Klik tombol tersebut (atau **Daftarkan Kartu** di toolbar) → login operator dengan `operator@school.sch.id` → cari kandidat (min. 2 karakter) → pilih kandidat tanpa kartu aktif → konfirmasi → verifikasi kartu baru langsung bisa dipakai tap di `/scan`.
- [ ] **Rekap Kelas di Kiosk:** Klik **Rekap Kelas** → pastikan hitungan hadir/terlambat/persentase per kelas sesuai data lokal.
- [ ] **Mode Offline & Sinkronisasi:**
  - [ ] Matikan internet browser (DevTools → *Offline*) → status berubah **OFFLINE**.
  - [ ] Tap kartu `E5F6A7B8` → presensi tetap tercatat di layar dan muncul di **Riwayat Tap Terakhir** dengan badge **Lokal** (`pending`) serta jumlah **Antre** bertambah.
  - [ ] Klik **Daftarkan Kartu** saat offline → muncul peringatan **Perangkat Sedang Offline** dan form pendaftaran diblokir.
  - [ ] Aktifkan internet kembali → tunggu maks. 8 detik (atau klik **Sinkron**) → badge berubah **Sinkron** (`synced`) dan data masuk ke server.

### 2.2 Operasional Kartu, Anomali & Laporan di Panel Admin (`/admin`)
Login ke `/admin` sebagai `tu@school.sch.id`:
- [ ] **Stok Kartu (`/admin/card-batches`):** Jalankan aksi `intake_batch` untuk mendaftarkan UID kartu kosong ke stok `unassigned`.
- [ ] **Rapid Enrolment (`/admin/rapid-enrolment`):** Pilih kelas `7-A` atau daftar staf tanpa kartu, lakukan scan berurutan untuk assign kartu.
- [ ] **Antrean Kartu Tak Dikenal (`/admin/unassigned-cards-queue`):** Setelah tap kartu tak dikenal di `/scan` tersinkron, uji aksi **Assign** ke person tertentu atau **Ignore**.
- [ ] **Laporan Kartu Hilang (`/admin/card-reports`):** Setelah orangtua melapor kehilangan, verifikasi laporan tampil berstatus `open`, lalu uji aksi **Reinstate** (aktifkan kembali) dan **Resolve**.
- [ ] **Cek Pemilik Kartu (`/admin/card-owner-lookup`):** Masukkan UID `A1B2C3D4` → identitas pemilik tampil (dan uji pembatasan 20/menit jika diuji beruntun).
- [ ] **Anomali (`/admin/anomalies`):** Tinjau anomali (`unknown_credential`, `rapid_duplicate`, `clock_drift`) dan uji aksi `resolve` / `dismiss`.
- [ ] **Laporan & Ekspor CSV:** Buka `/admin/student-attendance-report`, `/admin/staff-attendance-report`, dan `/admin/cards-report` → uji filter tanggal/kelas dan klik ekspor CSV.

### 2.3 Presensi Mandiri Staff & API Staff
- [ ] **Presensi Mandiri di `/scan`:** Berikan kartu RFID kepada `Hendra Setiawan, A.Md` (`staf@school.sch.id` / `PEG-202001001`) lalu tap masuk & pulang di `/scan`.
- [ ] **API Kehadiran Staff:** Panggil `GET /api/v1/staff/attendance` dengan token `staf@school.sch.id` → mengembalikan data hari ini dan riwayat (hingga 30 baris). Jika dipanggil oleh user `tu@school.sch.id` (yang tidak tertaut `Person`), mengembalikan `403`.

### 2.4 Negative Test Staff
- [ ] **Akses Pengaturan Platform:** Buka `/admin/schools` atau `/admin/index-login-appearance` sebagai `tu@school.sch.id` → ditolak (`403 Forbidden`).
- [ ] **Tap Kartu Diblokir/Ditangguhkan:** Setelah kartu siswa diblokir atau ditangguhkan di admin, tap di `/scan` → tetap ditolak (**KARTU DIBLOKIR** / **KARTU DITANGGUHKAN**).

---

## 3. Checklist Skenario: MURID (`student`)

> **Catatan Arsitektur:** Murid (`Person` bertipe `student`) **tidak memiliki akun login** di `/admin` maupun aplikasi mobile. Interaksi langsung murid terjadi pada terminal scanner (`/scan` dan `/scan/{code}`), sedangkan pemantauan dilakukan melalui akun Orangtua.

### 3.1 Skenario Murid di Kiosk Gerbang (`/scan`)
Gunakan kartu siswa aktif (`A1B2C3D4` untuk `Ahmad Fatih Pratama`, `E5F6A7B8` untuk `Siti Aisyah Azzahra`):
- [ ] **Masuk Tepat Waktu:** Tap sebelum batas `checkin_cutoff` (`07:00` + toleransi) → status **HADIR TEPAT WAKTU** (`present`), suara sukses.
- [ ] **Masuk Terlambat:** Tap melewati `checkin_cutoff` + `late_grace_period_minutes` → status **TERLAMBAT (X Menit)** (`late`), suara terlambat.
- [ ] **Tap Ganda Terlalu Cepat (Debounce):** Tap kartu yang sama kembali dalam < 5 menit (atau < 2 detik) → status **TAP GANDA DIABAIKAN** (`duplicate_ignored`).
- [ ] **Tap Masuk Ganda di Hari yang Sama:** Dalam mode *Masuk Saja*, tap ulang kartu siswa yang sudah check-in hari ini → **TAP GANDA DIABAIKAN**.
- [ ] **Pulang Sesuai Jadwal:** Tap setelah `checkout_start` (`14:00`, Jumat `11:30`) pada mode *Otomatis* atau *Pulang Saja* → status **PRESENSI PULANG** (`checkout`).
- [ ] **Pulang Lebih Awal:** Tap sebelum `checkout_start` saat mode *Pulang Saja* (atau sudah check-in & melewati `checkin_end`) → tertahan modal alasan pulang lebih awal (mis. *Sakit / Pulang via UKS*).
- [ ] **Tap Pulang Ganda di Hari yang Sama:** Tap ulang kartu yang sudah check-out hari ini → **TAP GANDA DIABAIKAN**.
- [ ] **Kartu Ditangguhkan:** Tap kartu setelah dilaporkan hilang oleh orangtua → status **KARTU DITANGGUHKAN** (`card_suspended`).
- [ ] **Kartu Diblokir:** Tap kartu yang sudah diblokir permanen di admin → status **KARTU DIBLOKIR** (`card_blocked`).
- [ ] **Kartu Belum Terdaftar:** Tap kartu dengan UID belum terdaftar (mis. `99887766`) → status **KARTU TIDAK TERDAFTAR** (`unknown_identifier`).
- [ ] **Hari Libur:** Set tanggal hari ini sebagai hari libur (`is_school_day = false`) pada kalender sekolah lalu bootstrap ulang `/scan` → saat murid tap, muncul status **HARI LIBUR** (`holiday_ignored`).

### 3.2 Skenario Murid di Scanner Kelas / Mapel (`/scan/{code}`)
Saat sesi kelas `7-A` dibuka oleh Guru:
- [ ] **Hadir di Kelas:** Murid `7-A` tap kartu (`A1B2C3D4`) atau input `NIS-2026001` sebelum `start_time` → status **Hadir**.
- [ ] **Terlambat di Kelas:** Murid `7-A` tap kartu setelah `start_time` → status **Terlambat**.
- [ ] **Salah Kelas:** Murid kelas lain (mis. `7-B`) tap kartu di sesi `7-A` → ditolak (`wrong_class`, HTTP `422`).
- [ ] **Kartu Non-Aktif / Asing:** Tap kartu berstatus `suspended`/`blocked` atau UID tak terdaftar → ditolak (`unknown_card`, HTTP `404`).

### 3.3 Negative Test Murid
- [ ] **Tidak Memiliki Akses Login:** Pastikan murid tidak dapat masuk ke `/admin/login` maupun `/api/v1/auth/login` menggunakan data NIS/kartu.

---

## 4. Checklist Skenario: ORANGTUA / WALI (`guardian`)

> **Catatan Arsitektur:** Orangtua tidak dapat mengakses `/admin` atau `/scan/{code}`. Pengujian dilakukan melalui aplikasi mobile **SchoolAbsen Parent** atau langsung ke endpoint `/api/v1/auth/*` dan `/api/v1/parent/*`.

**Data uji seeder:** `Bambang Pratama` (No. HP: `081234567890`, email: `bambang@example.com`, anak tertaut: `Ahmad Fatih Pratama`).

### 4.1 Autentikasi & Preferensi Profil
- [ ] **Login Langsung:** Login melalui `POST /api/v1/auth/login` (atau mobile app) menggunakan `phone: "081234567890"` → menerima token Sanctum dan auto-menautkan `Guardian` ke `User`.
- [ ] **Login via OTP:**
  - [ ] Panggil `POST /api/v1/auth/otp/request` dengan `phone: "081234567890"` → cek kode OTP 6 digit di `storage/logs/laravel.log`.
  - [ ] Verifikasi dengan `POST /api/v1/auth/otp/verify` → berhasil mendapatkan token.
  - [ ] Uji OTP salah (> 3 kali) atau kedaluwarsa (> 300 detik) → ditolak HTTP `422`.
- [ ] **Ubah Preferensi (`PUT /api/v1/me/preferences`):** Ubah `locale` (`id`/`en`) dan `address_preference` (`Ayah`/`Bunda`/`Bapak`/`Ibu`) → verifikasi perubahan pada `GET /api/v1/me`.

### 4.2 Pemantauan Kehadiran Anak
- [ ] **Daftar Anak (`GET /api/v1/parent/children`):** Pastikan hanya `Ahmad Fatih Pratama` (kelas `7-A`) yang tampil.
- [ ] **Kehadiran Hari Ini (`GET /api/v1/parent/children/{id}/today`):** Cek status sebelum anak tap, setelah tap masuk (`present`/`late` + `in_time`), dan setelah tap pulang (`out_time`).
- [ ] **Riwayat & Ringkasan (`GET /api/v1/parent/children/{id}/attendance?from=...&to=...`):** Pastikan `summary` dan daftar `records` sesuai hasil presensi.
- [ ] **Feed Pembaruan (`GET /api/v1/parent/updates`):** Verifikasi presensi terbaru dan status izin muncul di feed.

### 4.3 Pengajuan Izin Anak (`LeaveRequest`)
- [ ] **Ajukan Izin (`POST /api/v1/parent/leave-requests`):** Kirim pengajuan (`type`: `sick`/`excused`/`permit`, `start_date`, `end_date`, `reason`, + opsional file lampiran `jpg`/`png`/`pdf` ≤ 4 MB) → berhasil dibuat dengan status `pending`.
- [ ] **Lihat Daftar Izin (`GET /api/v1/parent/leave-requests`):** Pastikan pengajuan tampil.
- [ ] **Batalkan Izin (`DELETE /api/v1/parent/leave-requests/{id}`):** Batalkan pengajuan berstatus `pending` → berhasil dihapus/dibatalkan. *(Catatan codebase: belum tersedia halaman UI approval `LeaveRequest` di panel admin Filament.)*

### 4.4 Pengumuman & Persetujuan Biometrik
- [ ] **Pengumuman (`GET /api/v1/parent/announcements`):** Pastikan pengumuman yang sudah dikirim (`sent`) untuk target `all` muncul, lalu tandai terbaca (`POST /api/v1/parent/announcements/{id}/read`).
- [ ] **Persetujuan Biometrik (`GET/POST/DELETE /api/v1/parent/consents`):**
  - [ ] Beri persetujuan (`POST /api/v1/parent/consents/{child_id}`) → `status = granted`.
  - [ ] Cabut persetujuan (`DELETE /api/v1/parent/consents/{child_id}`) → `status = revoked` dan tercermin di `/admin/biometric-consents`.

### 4.5 Manajemen Kartu RFID Anak
- [ ] **Cek Status Kartu (`GET /api/v1/parent/children/{id}/cards`):** Pastikan kartu anak (`****C3D4`) berstatus `active`.
- [ ] **Laporkan Kartu Hilang (`POST /api/v1/parent/children/{id}/cards/report-lost`):**
  - [ ] Kirim laporan dengan `client_request_id` dan `reason` → status kartu berubah menjadi `suspended`.
  - [ ] Verifikasi laporan muncul di `/admin/card-reports` berstatus `open`.
  - [ ] Verifikasi di `/scan` (setelah sync): tap kartu anak menghasilkan **KARTU DITANGGUHKAN**.

### 4.6 Negative Test Orangtua
- [ ] **Tolak Aktivasi Ulang Kartu Mandiri:** Panggil `POST /api/v1/parent/children/{id}/cards/reinstate` → harus ditolak HTTP **403** (`forbidden`).
- [ ] **Isolasi Data Anak Wali Lain:** Panggil `GET /api/v1/parent/children/{id_anak_lain}/today` (misal milik `Siti Aisyah Azzahra`) → ditolak (`403`/`404`).
- [ ] **Tolak Akses Web Admin & Scanner Kelas:**
  - [ ] Coba login akun wali ke `/admin/login` → tidak berhak masuk panel.
  - [ ] Coba akses `/scan/{code}` saat login sebagai wali → ditolak **403**.
- [ ] **Rate Limit OTP:** Panggil `POST /api/v1/auth/otp/request` lebih dari 3 kali dalam 1 menit → terkena HTTP **429 Too Many Attempts**.
