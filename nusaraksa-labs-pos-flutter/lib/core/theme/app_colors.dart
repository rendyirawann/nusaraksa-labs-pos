import 'package:flutter/material.dart';

/// Palet merek — sama dengan produk web.
class AppColors {
  const AppColors._();

  /// "Laut": warna utama.
  static const Color primary = Color(0xFF0E6B66);
  static const Color primaryDark = Color(0xFF0A4F4B);
  static const Color primarySoft = Color(0xFFE3F0EE);

  /// "Kunyit": aksen tunggal. Hanya untuk penanda kecil "menunggu uang"
  /// (lencana jumlah keranjang, titik belum bayar). Teks di atasnya selalu ink.
  static const Color accent = Color(0xFFE3A72F);
  static const Color accentSoft = Color(0xFFFBF1DC);

  static const Color paper = Color(0xFFF7F5F1);
  static const Color surface = Color(0xFFFFFFFF);
  static const Color surfaceAlt = Color(0xFFF2EFE9);

  static const Color ink = Color(0xFF1C1B19);
  static const Color ink2 = Color(0xFF57534E);
  static const Color muted = Color(0xFF8A857D);
  static const Color line = Color(0xFFE7E3DC);

  static const Color danger = Color(0xFFB42318);
  static const Color dangerSoft = Color(0xFFFBEAE8);
  static const Color success = primary;
}
