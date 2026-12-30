import 'package:flutter/material.dart';

import '../../../core/domain/enum_value.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/utils/quick_cash.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/money_field.dart';
import '../../orders/domain/order.dart';

typedef PaymentSubmit = Future<Order> Function(String method, int? paidAmount);

/// Lembar pembayaran. Mengirim lewat [onSubmit]; galat ditampilkan di
/// lembar ini sehingga kasir bisa langsung mencoba lagi.
Future<Order?> showPaymentSheet(
  BuildContext context, {
  required int total,
  required List<EnumValue> methods,
  required PaymentSubmit onSubmit,
  String title = 'Pembayaran',
}) {
  return showModalBottomSheet<Order>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    isDismissible: true,
    builder: (_) => _PaymentSheet(total: total, methods: methods, onSubmit: onSubmit, title: title),
  );
}

class _PaymentSheet extends StatefulWidget {
  const _PaymentSheet({required this.total, required this.methods, required this.onSubmit, required this.title});

  final int total;
  final List<EnumValue> methods;
  final PaymentSubmit onSubmit;
  final String title;

  @override
  State<_PaymentSheet> createState() => _PaymentSheetState();
}

class _PaymentSheetState extends State<_PaymentSheet> {
  final _cash = TextEditingController();
  String _method = 'cash';
  int _paid = 0;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _cash.dispose();
    super.dispose();
  }

  bool get _isCash => _method == 'cash';
  int get _change => changeFor(total: widget.total, paid: _paid);
  bool get _canSubmit => !_busy && (!_isCash || _paid >= widget.total);

  void _setPaid(int v) {
    setState(() {
      _paid = v;
      _cash.text = thousands(v);
      _cash.selection = TextSelection.collapsed(offset: _cash.text.length);
    });
  }

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final order = await widget.onSubmit(_method, _isCash ? _paid : widget.total);
      if (mounted) Navigator.pop(context, order);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _error = e;
          _busy = false;
        });
      }
    }
  }

  static IconData _iconFor(String method) => switch (method) {
        'cash' => Icons.payments_outlined,
        'qris' => Icons.qr_code_2_rounded,
        'transfer' => Icons.account_balance_outlined,
        'card' => Icons.credit_card_rounded,
        _ => Icons.payment_rounded,
      };

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final quick = quickCashAmounts(widget.total);
    final generalError = _error != null && _error!.fieldErrors.isEmpty ? _error!.message : null;
    final fieldError = _error?.field('paid_amount') ?? _error?.field('payment_method');
    final otherFieldErrors = _error?.fieldErrors.entries
            .where((e) => e.key != 'paid_amount' && e.key != 'payment_method')
            .map((e) => e.value)
            .toList() ??
        const <String>[];

    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(AppSpacing.xl, 0, AppSpacing.xl, AppSpacing.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(widget.title, style: t.titleLarge),
            const SizedBox(height: AppSpacing.md),
            Text('Total tagihan', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
            MoneyText(widget.total, size: 30, weight: FontWeight.w700),
            const SizedBox(height: AppSpacing.lg),
            Wrap(
              spacing: AppSpacing.sm,
              runSpacing: AppSpacing.sm,
              children: [
                for (final m in widget.methods)
                  ChoiceChip(
                    avatar: Icon(_iconFor(m.value), size: 18,
                        color: _method == m.value ? AppColors.primaryDark : AppColors.ink2),
                    label: Text(m.label),
                    selected: _method == m.value,
                    onSelected: _busy ? null : (_) => setState(() => _method = m.value),
                  ),
              ],
            ),
            const SizedBox(height: AppSpacing.lg),
            if (_isCash) ...[
              MoneyField(
                controller: _cash,
                label: 'Uang diterima',
                large: true,
                autofocus: false,
                errorText: fieldError,
                onChanged: (v) => setState(() => _paid = v),
              ),
              const SizedBox(height: AppSpacing.md),
              Wrap(
                spacing: AppSpacing.sm,
                runSpacing: AppSpacing.sm,
                children: [
                  for (final (i, amount) in quick.indexed)
                    ActionChip(
                      label: Text(i == 0 ? 'Uang pas' : rupiah(amount),
                          style: AppTheme.money(size: 14, weight: FontWeight.w500)),
                      onPressed: _busy ? null : () => _setPaid(amount),
                    ),
                ],
              ),
              const SizedBox(height: AppSpacing.lg),
              Container(
                padding: const EdgeInsets.all(AppSpacing.lg),
                decoration: BoxDecoration(
                  color: _paid >= widget.total ? AppColors.primarySoft : AppColors.surfaceAlt,
                  borderRadius: AppRadius.field,
                ),
                child: Row(
                  children: [
                    Expanded(
                      child: Text(
                        _paid >= widget.total ? 'Kembalian' : 'Kurang',
                        style: t.titleSmall,
                      ),
                    ),
                    MoneyText(_change.abs(), size: 22, weight: FontWeight.w700,
                        color: _paid >= widget.total ? AppColors.primaryDark : AppColors.ink2),
                  ],
                ),
              ),
            ] else
              Text(
                'Pastikan pembayaran sudah diterima sebelum menekan tombol di bawah.',
                style: t.bodyMedium?.copyWith(color: AppColors.ink2),
              ),
            if (!_isCash && fieldError != null) ...[
              const SizedBox(height: AppSpacing.sm),
              Text(fieldError, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
            ],
            for (final msg in [?generalError, ...otherFieldErrors]) ...[
              const SizedBox(height: AppSpacing.sm),
              Text(msg, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
            ],
            const SizedBox(height: AppSpacing.xl),
            LoadingButton(
              label: _isCash ? 'Terima ${rupiah(_paid)}' : 'Konfirmasi ${rupiah(widget.total)}',
              loading: _busy,
              onPressed: _canSubmit ? _submit : null,
            ),
          ],
        ),
      ),
    );
  }
}
