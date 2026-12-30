import 'package:flutter/services.dart';
import 'package:intl/intl.dart';

final NumberFormat _thousands = NumberFormat.decimalPattern('id_ID');

/// `22000` menjadi `Rp22.000`; negatif `-Rp5.000`.
String rupiah(num value) {
  final v = value.round();
  final body = _thousands.format(v.abs());
  return v < 0 ? '-Rp$body' : 'Rp$body';
}

/// Angka saja dengan titik ribuan: `22000` menjadi `22.000`.
String thousands(num value) => _thousands.format(value.round());

/// Ambil digit dari teks berformat: "Rp 22.000" menjadi 22000.
int parseRupiah(String text) {
  final digits = text.replaceAll(RegExp(r'[^0-9]'), '');
  if (digits.isEmpty) return 0;
  return int.tryParse(digits) ?? 0;
}

String dateTimeShort(DateTime? d) =>
    d == null ? '-' : DateFormat('d MMM yyyy, HH.mm', 'id_ID').format(d);

String dateShort(DateTime? d) => d == null ? '-' : DateFormat('d MMM yyyy', 'id_ID').format(d);

String dateDayMonth(DateTime? d) => d == null ? '-' : DateFormat('d MMM', 'id_ID').format(d);

String timeShort(DateTime? d) => d == null ? '-' : DateFormat('HH.mm', 'id_ID').format(d);

String weekdayShort(DateTime? d) => d == null ? '-' : DateFormat('E', 'id_ID').format(d);

/// Format tanggal untuk query API: `2026-12-30`.
String apiDate(DateTime d) => DateFormat('yyyy-MM-dd').format(d);

/// Pemformat input uang: menyisipkan titik ribuan sambil mengetik.
class RupiahInputFormatter extends TextInputFormatter {
  @override
  TextEditingValue formatEditUpdate(TextEditingValue oldValue, TextEditingValue newValue) {
    final digits = newValue.text.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return const TextEditingValue();
    final trimmed = digits.length > 12 ? digits.substring(0, 12) : digits;
    final text = thousands(int.parse(trimmed));
    return TextEditingValue(
      text: text,
      selection: TextSelection.collapsed(offset: text.length),
    );
  }
}
