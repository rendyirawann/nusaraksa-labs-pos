import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';

/// Kolom nominal rupiah: titik ribuan otomatis, keyboard angka.
class MoneyField extends StatelessWidget {
  const MoneyField({
    super.key,
    required this.controller,
    required this.label,
    this.errorText,
    this.onChanged,
    this.autofocus = false,
    this.helperText,
    this.textInputAction,
    this.onSubmitted,
    this.large = false,
  });

  final TextEditingController controller;
  final String label;
  final String? errorText;
  final String? helperText;
  final ValueChanged<int>? onChanged;
  final bool autofocus;
  final TextInputAction? textInputAction;
  final ValueChanged<String>? onSubmitted;
  final bool large;

  @override
  Widget build(BuildContext context) {
    final style = AppTheme.money(size: large ? 22 : 16, weight: FontWeight.w600);
    return TextField(
      controller: controller,
      autofocus: autofocus,
      keyboardType: TextInputType.number,
      textInputAction: textInputAction,
      onSubmitted: onSubmitted,
      inputFormatters: [FilteringTextInputFormatter.digitsOnly, RupiahInputFormatter()],
      style: style,
      onChanged: (v) => onChanged?.call(parseRupiah(v)),
      decoration: InputDecoration(
        labelText: label,
        errorText: errorText,
        helperText: helperText,
        prefixText: 'Rp ',
        prefixStyle: style.copyWith(color: AppColors.muted),
      ),
    );
  }
}
