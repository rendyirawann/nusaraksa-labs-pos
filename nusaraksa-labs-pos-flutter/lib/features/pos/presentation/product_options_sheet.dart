import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../catalog/domain/catalog.dart';
import 'cart_controller.dart';

/// Pilih addon, jumlah, dan catatan sebelum masuk keranjang.
Future<bool> showProductOptionsSheet(BuildContext context, {required Product product, required int cartKey}) async {
  final added = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _ProductOptionsSheet(product: product, cartKey: cartKey),
  );
  return added ?? false;
}

class _ProductOptionsSheet extends ConsumerStatefulWidget {
  const _ProductOptionsSheet({required this.product, required this.cartKey});

  final Product product;
  final int cartKey;

  @override
  ConsumerState<_ProductOptionsSheet> createState() => _ProductOptionsSheetState();
}

class _ProductOptionsSheetState extends ConsumerState<_ProductOptionsSheet> {
  final Set<ProductAddon> _addons = {};
  final _notes = TextEditingController();
  int _qty = 1;

  @override
  void dispose() {
    _notes.dispose();
    super.dispose();
  }

  int get _unit => widget.product.price + _addons.fold(0, (s, a) => s + a.price);

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final p = widget.product;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: MediaQuery.of(context).size.height * 0.85),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Flexible(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.fromLTRB(AppSpacing.xl, 0, AppSpacing.xl, AppSpacing.md),
                children: [
                  Text(p.name, style: t.titleLarge),
                  const SizedBox(height: AppSpacing.xs),
                  MoneyText(p.price, color: AppColors.ink2, weight: FontWeight.w500),
                  if (p.description != null) ...[
                    const SizedBox(height: AppSpacing.sm),
                    Text(p.description!, style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
                  ],
                  if (p.addons.isNotEmpty) ...[
                    const SizedBox(height: AppSpacing.lg),
                    const SectionTitle('Tambahan'),
                    for (final a in p.addons)
                      CheckboxListTile(
                        contentPadding: EdgeInsets.zero,
                        controlAffinity: ListTileControlAffinity.leading,
                        value: _addons.contains(a),
                        onChanged: (v) => setState(() => v == true ? _addons.add(a) : _addons.remove(a)),
                        title: Text(a.name),
                        secondary: Text('+${rupiah(a.price)}', style: AppTheme.money(size: 14, weight: FontWeight.w500)),
                      ),
                  ],
                  const SizedBox(height: AppSpacing.lg),
                  Row(
                    children: [
                      Expanded(child: Text('Jumlah', style: t.titleSmall)),
                      QuantityStepper(
                        value: _qty,
                        min: 1,
                        onChanged: (v) => setState(() => _qty = v),
                      ),
                    ],
                  ),
                  const SizedBox(height: AppSpacing.lg),
                  TextField(
                    controller: _notes,
                    textCapitalization: TextCapitalization.sentences,
                    decoration: const InputDecoration(
                      labelText: 'Catatan (opsional)',
                      hintText: 'Mis. tanpa gula, es sedikit',
                    ),
                  ),
                ],
              ),
            ),
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(AppSpacing.xl, AppSpacing.sm, AppSpacing.xl, AppSpacing.lg),
                child: FilledButton(
                  onPressed: () {
                    ref.read(cartProvider(widget.cartKey).notifier).add(
                          p,
                          addons: _addons.toList(),
                          quantity: _qty,
                          notes: _notes.text,
                        );
                    Navigator.pop(context, true);
                  },
                  child: Text('Tambah · ${rupiah(_unit * _qty)}'),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Tombol − angka + dengan target sentuh 44 px.
class QuantityStepper extends StatelessWidget {
  const QuantityStepper({
    super.key,
    required this.value,
    required this.onChanged,
    this.min = 0,
    this.max = 999,
    this.compact = false,
  });

  final int value;
  final ValueChanged<int> onChanged;
  final int min;
  final int max;
  final bool compact;

  @override
  Widget build(BuildContext context) {
    final size = compact ? 40.0 : 44.0;
    Widget btn(IconData icon, String label, VoidCallback? onTap) => SizedBox(
          width: size,
          height: size,
          child: IconButton(
            tooltip: label,
            onPressed: onTap,
            padding: EdgeInsets.zero,
            style: IconButton.styleFrom(
              minimumSize: Size(size, size),
              backgroundColor: AppColors.surfaceAlt,
              shape: const RoundedRectangleBorder(borderRadius: AppRadius.small),
            ),
            icon: Icon(icon, size: 20, color: onTap == null ? AppColors.muted : AppColors.ink),
          ),
        );
    return Row(
      mainAxisSize: MainAxisSize.min,
      children: [
        btn(value <= 1 && min == 0 ? Icons.delete_outline_rounded : Icons.remove_rounded,
            value <= 1 && min == 0 ? 'Hapus' : 'Kurangi', value > min ? () => onChanged(value - 1) : null),
        SizedBox(
          width: 40,
          child: Text(
            '$value',
            textAlign: TextAlign.center,
            style: AppTheme.money(size: 16),
            semanticsLabel: 'Jumlah $value',
          ),
        ),
        btn(Icons.add_rounded, 'Tambah', value < max ? () => onChanged(value + 1) : null),
      ],
    );
  }
}
