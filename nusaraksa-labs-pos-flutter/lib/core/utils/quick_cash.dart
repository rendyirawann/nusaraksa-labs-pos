/// Pilihan nominal cepat untuk pembayaran tunai.
///
/// Urutan: uang pas, lalu pembulatan ke atas ke kelipatan 5 rb, 10 rb,
/// 20 rb, 50 rb, dan 100 rb. Nilai kembar dibuang.
List<int> quickCashAmounts(int total, {int max = 5}) {
  if (total <= 0) return const [];
  final out = <int>[total];
  for (final step in const [5000, 10000, 20000, 50000, 100000]) {
    final rounded = ((total + step - 1) ~/ step) * step;
    if (!out.contains(rounded)) out.add(rounded);
  }
  out.sort();
  return out.take(max).toList(growable: false);
}

/// Kembalian; negatif berarti uang kurang.
int changeFor({required int total, required int paid}) => paid - total;
