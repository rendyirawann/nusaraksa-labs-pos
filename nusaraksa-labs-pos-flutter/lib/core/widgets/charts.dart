import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';

class BarDatum {
  const BarDatum({required this.label, required this.value, this.highlight = false});

  final String label;
  final int value;
  final bool highlight;
}

/// Grafik batang sederhana: tanpa sumbu ramai, nilai teratas di atas batang.
class SimpleBarChart extends StatelessWidget {
  const SimpleBarChart({super.key, required this.data, this.height = 150});

  final List<BarDatum> data;
  final double height;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    if (data.isEmpty) return SizedBox(height: height);
    final max = data.map((d) => d.value).fold(0, (a, b) => a > b ? a : b);
    return Semantics(
      label: data.map((d) => '${d.label} ${rupiah(d.value)}').join(', '),
      excludeSemantics: true,
      child: SizedBox(
        height: height,
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            for (final d in data)
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.symmetric(horizontal: 4),
                  child: Column(
                    mainAxisAlignment: MainAxisAlignment.end,
                    children: [
                      if (d.highlight)
                        FittedBox(
                          child: Text(_compact(d.value),
                              style: AppTheme.money(size: 11, color: AppColors.primaryDark)),
                        ),
                      const SizedBox(height: 4),
                      Flexible(
                        child: FractionallySizedBox(
                          heightFactor: max == 0 ? 0.02 : (d.value / max).clamp(0.02, 1.0),
                          child: Container(
                            decoration: BoxDecoration(
                              color: d.highlight ? AppColors.primary : AppColors.primarySoft,
                              borderRadius: const BorderRadius.vertical(top: Radius.circular(6)),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(height: 6),
                      Text(d.label, maxLines: 1, style: t.labelSmall?.copyWith(color: AppColors.ink2)),
                    ],
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }

  /// 1250000 menjadi "1,25 jt"; 980000 menjadi "980 rb".
  static String _compact(int v) {
    if (v >= 1000000) {
      final s = (v / 1000000).toStringAsFixed(v % 1000000 == 0 ? 0 : 2).replaceAll('.', ',');
      return '$s jt';
    }
    if (v >= 1000) return '${(v / 1000).round()} rb';
    return '$v';
  }
}

/// Batang bertumpuk horizontal untuk proporsi (mis. metode bayar).
class ShareBar extends StatelessWidget {
  const ShareBar({super.key, required this.values, required this.colors});

  final List<int> values;
  final List<Color> colors;

  @override
  Widget build(BuildContext context) {
    final total = values.fold(0, (a, b) => a + b);
    if (total == 0) {
      return Container(height: 10, decoration: const BoxDecoration(color: AppColors.surfaceAlt, borderRadius: AppRadius.pill));
    }
    return ClipRRect(
      borderRadius: AppRadius.pill,
      child: SizedBox(
        height: 10,
        child: Row(
          children: [
            for (final (i, v) in values.indexed)
              if (v > 0)
                Expanded(
                  flex: (v * 1000 ~/ total).clamp(1, 1000),
                  child: Container(
                    margin: EdgeInsets.only(right: i == values.length - 1 ? 0 : 2),
                    color: colors[i % colors.length],
                  ),
                ),
          ],
        ),
      ),
    );
  }
}
