# Nusaraksa POS (Android)

Aplikasi kasir Android untuk **Nusaraksa Labs POS**. Backend-nya adalah proyek
Laravel di folder induk (`../`), dengan kontrak API di `../docs/API.md`.

Fitur menurut peran:

| Peran | Menu bawah |
|---|---|
| Pemilik / admin | Beranda, Kasir, Pesanan, Lainnya |
| Kasir | Kasir, Pesanan, Shift, Lainnya (Beranda bila punya izin `view_dashboard`) |
| Dapur | Dapur, Lainnya |
| Superadmin | Diminta memakai panel web |

Menu Lainnya berisi Pengeluaran, Laporan, Profil, Ganti kata sandi, Alamat server,
Tentang aplikasi, dan Keluar (sesuai izin).

## Kebutuhan

- Flutter 3.44 (Dart 3.12) — `flutter --version`
- Android SDK dengan platform **android-37** (dibutuhkan `flutter_secure_storage` 11)
- **JDK 17 atau lebih baru** untuk Gradle. Java 1.8 di PATH tidak cukup; pakai JDK
  bawaan Android Studio, mis.:
  ```bash
  flutter config --jdk-dir "D:\Android\Android Studio\jbr"
  ```
- Server Laravel berjalan (lokal: `http://127.0.0.1:8881`)

## Menyiapkan

```bash
flutter pub get
```

## Menjalankan

Alamat API bawaan:

| Platform | Bawaan |
|---|---|
| Emulator Android | `http://10.0.2.2:8881/api/v1` |
| Web | `http://127.0.0.1:8881/api/v1` |

Ubah saat kompilasi dengan `--dart-define`:

```bash
# Emulator Android
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8881/api/v1

# Web (port 5174 karena 5173 dipakai Vite)
flutter run -d web-server --web-hostname 127.0.0.1 --web-port 5174
```

Untuk **ponsel fisik** di jaringan toko atau server produksi, ketuk
**Alamat server** di layar masuk (atau Lainnya → Alamat server), isi mis.
`http://192.168.1.10:8881` lalu **Uji koneksi** dan **Simpan**. Akhiran `/api/v1`
ditambahkan otomatis dan alamat disimpan di perangkat.

Catatan: HTTP biasa diizinkan (`usesCleartextTraffic`) agar server LAN bisa dipakai.
Untuk produksi gunakan HTTPS.

## Akun uji (seeder Laravel)

Semua kata sandi `admin123`:

- `owner@gmail.com` — pemilik
- `admin@gmail.com` — admin
- `kasir@gmail.com` — kasir
- `kitchen@gmail.com` — dapur
- `superadmin@gmail.com` — superadmin (diarahkan ke panel web)

## Uji & analisis

```bash
flutter analyze
flutter test
```

## Membuat APK universal

Satu APK yang bisa dipasang di semua perangkat Android (armeabi-v7a, arm64-v8a, x86_64):

```bash
flutter build apk --release --dart-define=API_BASE_URL=https://domain-anda/api/v1
```

Jangan pakai `--split-per-abi`. Hasilnya di `build/app/outputs/flutter-apk/app-release.apk`.

APK rilis saat ini ditandatangani dengan **kunci debug**. Untuk kunci rilis sungguhan,
buat keystore lalu tulis `android/key.properties` (jangan di-commit):

```properties
storePassword=...
keyPassword=...
keyAlias=upload
storeFile=C:/path/ke/upload-keystore.jks
```

Bila berkas itu ada, `android/app/build.gradle.kts` otomatis memakainya.

Jika build gagal karena lisensi Android SDK:

```bash
flutter doctor --android-licenses
```

## Ikon & splash

Aset merek ada di `assets/brand/`. Setelah menggantinya:

```bash
dart run flutter_launcher_icons
dart run flutter_native_splash:create
```

Ikon adaptif Android memakai latar `#0E6B66` + `app_icon_foreground.png`.

## Struktur

```
lib/
  main.dart
  routing/                 # go_router + splash
  core/
    config/                # alamat API (dart-define / tersimpan)
    network/               # Dio, envelope {status,message,data,meta}, ApiException
    storage/               # flutter_secure_storage (token, alamat server)
    theme/                 # warna merek, tipografi Plus Jakarta Sans
    utils/                 # format rupiah, nominal cepat tunai, pembaca JSON
    widgets/               # kartu, SearchablePickerSheet, kolom uang, grafik, skeleton
    domain/                # EnumValue, pengendali daftar berhalaman
  features/
    auth/ shell/ dashboard/ catalog/ pos/ orders/ kitchen/
    shift/ expenses/ reports/ more/
      data/ domain/ presentation/
```

Aturan desain singkat: tanpa gradasi atau glow, huruf kalimat (bukan kapital
semua), ikon Material (bukan emoji), angka uang dengan digit tabular, aksen
kunyit hanya untuk penanda "menunggu uang" (jumlah keranjang dan titik
belum bayar), dan animasi ringan yang mengikuti pengaturan "kurangi animasi".
