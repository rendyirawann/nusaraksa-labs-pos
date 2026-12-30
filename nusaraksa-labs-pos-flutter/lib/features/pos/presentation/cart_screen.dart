import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../../core/widgets/searchable_picker_sheet.dart';
import '../../auth/domain/user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/domain/catalog.dart';
import '../../dashboard/data/dashboard_repository.dart';
import '../../orders/data/order_repository.dart';
import '../../orders/presentation/orders_screen.dart';
import '../../shift/data/shift_repository.dart';
import '../../shift/presentation/shift_forms.dart';
import '../domain/cart.dart';
import 'cart_controller.dart';
import 'payment_sheet.dart';
import 'product_options_sheet.dart';

class CartScreen extends StatelessWidget {
  const CartScreen({super.key, this.cartKey = 0});

  final int cartKey;

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(cartKey == 0 ? 'Pesanan' : 'Item tambahan')),
      body: CartView(cartKey: cartKey),
    );
  }
}

/// Isi keranjang + detail pesanan + tombol bayar. Dipakai sebagai halaman
/// (ponsel) atau panel samping (tablet).
class CartView extends ConsumerStatefulWidget {
  const CartView({super.key, required this.cartKey, this.embedded = false});

  final int cartKey;
  final bool embedded;

  @override
  ConsumerState<CartView> createState() => _CartViewState();
}

class _CartViewState extends ConsumerState<CartView> {
  late final TextEditingController _customer;
  late final TextEditingController _promo;
  late final TextEditingController _notes;
  bool _busy = false;
  ApiException? _error;

  bool get _appending => widget.cartKey != 0;
  CartController get _cart => ref.read(cartProvider(widget.cartKey).notifier);

  @override
  void initState() {
    super.initState();
    final s = ref.read(cartProvider(widget.cartKey));
    _customer = TextEditingController(text: s.customerName);
    _promo = TextEditingController(text: s.promoCode ?? '');
    _notes = TextEditingController(text: s.notes);
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (!mounted) return;
      final st = ref.read(cartProvider(widget.cartKey));
      if (!st.isEmpty && st.preview == null && !st.previewLoading) _cart.refreshPreview();
    });
  }

  @override
  void dispose() {
    _customer.dispose();
    _promo.dispose();
    _notes.dispose();
    super.dispose();
  }

  /// Kasir wajib punya shift terbuka. Mengembalikan false bila batal.
  Future<bool> _ensureShift() async {
    if (!ref.read(requiresShiftProvider)) return true;
    try {
      final current = await ref.read(currentShiftProvider.future);
      if (current != null) return true;
    } catch (_) {
      // Biarkan server yang memutuskan bila status shift gagal dimuat.
      return true;
    }
    if (!mounted) return false;
    return showOpenShiftSheet(context, reason: 'Shift belum dibuka. Catat kas awal dulu, lalu lanjutkan pesanan.');
  }

  Future<void> _payLater() async {
    if (!await _ensureShift()) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final order = await _cart.submit(payNow: false);
      _afterCreate();
      if (mounted) context.go('/struk', extra: order);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _payNow(int total) async {
    if (!await _ensureShift()) return;
    if (!mounted) return;
    setState(() => _error = null);
    final methods = metaList(ref.read(metaProvider), 'payment_methods', fallbackPaymentMethods);
    final order = await showPaymentSheet(
      context,
      total: total,
      methods: methods,
      onSubmit: (method, paid) async {
        try {
          return await _cart.submit(payNow: true, method: method, paidAmount: paid);
        } on ApiException catch (e) {
          // Galat yang menyangkut isi pesanan juga ditampilkan di keranjang.
          if (mounted && e.fieldErrors.keys.any((k) => k != 'paid_amount' && k != 'payment_method')) {
            setState(() => _error = e);
          }
          rethrow;
        }
      },
    );
    if (order == null || !mounted) return;
    _afterCreate();
    context.go('/struk', extra: order);
  }

  Future<void> _append() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final order = await _cart.submitAppend();
      ref.invalidate(orderDetailProvider(order.id));
      ref.invalidate(ordersListProvider);
      if (!mounted) return;
      showSnack(context, 'Item ditambahkan ke pesanan.');
      context.go('/pesanan/${order.id}');
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  void _afterCreate() {
    _customer.clear();
    _promo.clear();
    _notes.clear();
    ref.invalidate(currentShiftProvider);
    ref.invalidate(productsProvider);
    ref.invalidate(ordersListProvider);
    ref.invalidate(dashboardProvider);
  }

  Future<void> _pickTable(CartState s) async {
    final result = await SearchablePickerSheet.show<DiningTable>(
      context,
      title: 'Pilih meja',
      loader: (q) async {
        final all = await ref.read(catalogRepositoryProvider).tables();
        return SearchablePickerSheet.filterItems(all, q, (t) => t.code, (t) => t.area);
      },
      labelOf: (t) => 'Meja ${t.code}',
      subtitleOf: (t) => [
        if (t.area != null) t.area!,
        if (t.capacity != null) '${t.capacity} kursi',
      ].join(' · '),
      trailingOf: (t) => t.isOccupied ? const StatusChip('Terisi') : null,
      selected: s.table,
      clearLabel: 'Tanpa meja',
      searchHint: 'Cari kode atau area meja',
      emptyText: 'Meja tidak ditemukan.',
    );
    if (result != null) _cart.setTable(result.value);
  }

  Future<void> _pickCustomer(CartState s) async {
    final user = ref.read(currentUserProvider);
    final repo = ref.read(catalogRepositoryProvider);
    final result = await SearchablePickerSheet.show<Customer>(
      context,
      title: 'Pilih pelanggan',
      loader: repo.customers,
      labelOf: (c) => c.name,
      subtitleOf: (c) => c.phone,
      selected: s.customer,
      clearLabel: s.customer == null ? null : 'Lepas pelanggan terdaftar',
      searchHint: 'Cari nama atau nomor HP',
      emptyText: 'Pelanggan tidak ditemukan.',
      createAction: user != null && user.can(Perm.customerManage)
          ? PickerCreateAction(
              label: 'Tambah pelanggan baru',
              icon: Icons.person_add_alt_rounded,
              onCreate: (context, query) => _createCustomer(context, query),
            )
          : null,
    );
    if (result == null) return;
    _cart.setCustomer(result.value);
    _customer.text = result.value?.name ?? '';
  }

  Future<Customer?> _createCustomer(BuildContext context, String query) {
    return showDialog<Customer>(
      context: context,
      builder: (_) => _NewCustomerDialog(initialName: query),
    );
  }

  @override
  Widget build(BuildContext context) {
    final s = ref.watch(cartProvider(widget.cartKey));
    final tenant = ref.watch(currentTenantProvider);
    final meta = ref.watch(metaProvider);
    final t = Theme.of(context).textTheme;

    // Kolom teks ikut dikosongkan saat keranjang direset.
    ref.listen(cartProvider(widget.cartKey).select((x) => x.isEmpty), (prev, empty) {
      if (empty && prev == false) {
        _promo.clear();
      }
    });

    if (s.isEmpty) {
      return EmptyState(
        icon: Icons.shopping_bag_outlined,
        title: 'Keranjang kosong',
        message: widget.embedded ? 'Ketuk produk untuk menambahkannya.' : 'Kembali ke kasir untuk memilih produk.',
        action: widget.embedded
            ? null
            : OutlinedButton(onPressed: () => context.pop(), child: const Text('Pilih produk')),
      );
    }

    final estimate = s.preview != null
        ? CartEstimate.fromPreview(s.preview!)
        : CartEstimate.compute(
            subtotal: s.subtotal,
            taxPercent: tenant?.taxPercent ?? 0,
            servicePercent: tenant?.servicePercent ?? 0,
          );
    final isEstimate = s.preview == null || s.previewLoading;
    final orderTypes = metaList(meta, 'order_types', fallbackOrderTypes);
    String typeLabel(OrderType type) =>
        orderTypes.where((e) => e.value == type.value).firstOrNull?.label ?? type.fallbackLabel;

    final generalError = _error != null && _error!.fieldErrors.isEmpty ? _error!.message : null;
    final itemErrors = _error?.fieldErrors.entries
            .where((e) => e.key.startsWith('items'))
            .map((e) => e.value)
            .toList() ??
        const <String>[];

    return Column(
      children: [
        Expanded(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.lg),
            children: [
              if (widget.embedded)
                Padding(
                  padding: const EdgeInsets.only(bottom: AppSpacing.sm),
                  child: Row(
                    children: [
                      Expanded(child: Text(_appending ? 'Item tambahan' : 'Pesanan', style: t.titleMedium)),
                      TextButton(onPressed: _cart.clear, child: const Text('Kosongkan')),
                    ],
                  ),
                ),
              SectionCard(
                padding: const EdgeInsets.symmetric(vertical: AppSpacing.xs),
                child: Column(
                  children: [
                    for (final (i, line) in s.lines.indexed) ...[
                      if (i > 0) const Divider(indent: AppSpacing.lg, endIndent: AppSpacing.lg),
                      _CartLineTile(line: line, cartKey: widget.cartKey),
                    ],
                  ],
                ),
              ),
              for (final msg in itemErrors)
                Padding(
                  padding: const EdgeInsets.only(top: AppSpacing.sm),
                  child: Text(msg, style: t.bodySmall?.copyWith(color: AppColors.danger)),
                ),
              if (!_appending) ...[
                const SizedBox(height: AppSpacing.lg),
                const SectionTitle('Jenis pesanan'),
                _OrderTypeSelector(
                  value: s.orderType,
                  labelOf: typeLabel,
                  onChanged: _cart.setOrderType,
                ),
                if (_error?.field('order_type') != null)
                  Padding(
                    padding: const EdgeInsets.only(top: AppSpacing.xs),
                    child: Text(_error!.field('order_type')!, style: t.bodySmall?.copyWith(color: AppColors.danger)),
                  ),
                if (s.orderType == OrderType.dineIn && (tenant?.useTables ?? false)) ...[
                  const SizedBox(height: AppSpacing.md),
                  PickerField(
                    label: 'Meja',
                    icon: Icons.table_restaurant_outlined,
                    valueText: s.table == null ? null : 'Meja ${s.table!.code}',
                    placeholder: 'Pilih meja',
                    errorText: _error?.field('dining_table_id'),
                    onTap: () => _pickTable(s),
                  ),
                ],
                const SizedBox(height: AppSpacing.md),
                TextField(
                  controller: _customer,
                  textCapitalization: TextCapitalization.words,
                  onChanged: _cart.setCustomerName,
                  decoration: InputDecoration(
                    labelText: 'Nama pelanggan (opsional)',
                    prefixIcon: Icon(s.customer != null ? Icons.verified_user_outlined : Icons.person_outline_rounded),
                    helperText: s.customer != null ? 'Pelanggan terdaftar' : null,
                    errorText: _error?.field('customer_name') ?? _error?.field('customer_id'),
                    suffixIcon: IconButton(
                      tooltip: 'Pilih pelanggan terdaftar',
                      icon: const Icon(Icons.contacts_outlined),
                      onPressed: () => _pickCustomer(s),
                    ),
                  ),
                ),
                const SizedBox(height: AppSpacing.md),
                _PromoField(
                  controller: _promo,
                  applied: s.promoCode,
                  appliedName: s.preview?.promoName,
                  error: s.promoError ?? _error?.field('promo_code'),
                  loading: s.previewLoading && s.promoCode != null,
                  onApply: () => _cart.applyPromo(_promo.text),
                  onRemove: () {
                    _promo.clear();
                    _cart.removePromo();
                  },
                ),
                const SizedBox(height: AppSpacing.md),
                TextField(
                  controller: _notes,
                  onChanged: _cart.setNotes,
                  textCapitalization: TextCapitalization.sentences,
                  maxLines: 2,
                  minLines: 1,
                  decoration: InputDecoration(
                    labelText: 'Catatan pesanan (opsional)',
                    errorText: _error?.field('notes'),
                  ),
                ),
                const SizedBox(height: AppSpacing.lg),
                SectionCard(
                  child: Column(
                    children: [
                      Row(
                        children: [
                          Expanded(child: Text('Rincian', style: t.titleSmall)),
                          if (s.previewLoading)
                            const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
                          else if (isEstimate)
                            Text('Perkiraan', style: t.labelMedium?.copyWith(color: AppColors.muted)),
                        ],
                      ),
                      const SizedBox(height: AppSpacing.sm),
                      KeyValueRow(label: 'Subtotal', money: estimate.subtotal),
                      if (estimate.discount > 0)
                        KeyValueRow(label: 'Diskon', money: -estimate.discount, valueColor: AppColors.primaryDark),
                      if (estimate.serviceCharge > 0) KeyValueRow(label: 'Biaya layanan', money: estimate.serviceCharge),
                      if (estimate.tax > 0 || (tenant?.taxPercent ?? 0) > 0) KeyValueRow(label: 'Pajak', money: estimate.tax),
                      const Padding(padding: EdgeInsets.symmetric(vertical: AppSpacing.sm), child: Divider()),
                      KeyValueRow(label: 'Total', money: estimate.total, emphasize: true),
                      if (s.previewError != null)
                        Padding(
                          padding: const EdgeInsets.only(top: AppSpacing.sm),
                          child: Row(
                            children: [
                              Expanded(
                                child: Text(s.previewError!, style: t.bodySmall?.copyWith(color: AppColors.danger)),
                              ),
                              TextButton(onPressed: _cart.refreshPreview, child: const Text('Hitung ulang')),
                            ],
                          ),
                        ),
                    ],
                  ),
                ),
              ],
              if (generalError != null) ...[
                const SizedBox(height: AppSpacing.md),
                NoticeBanner(icon: Icons.error_outline_rounded, title: generalError, tone: ChipTone.danger),
              ],
            ],
          ),
        ),
        _ActionBar(
          appending: _appending,
          busy: _busy,
          total: estimate.total,
          // Bayar menunggu angka resmi dari server.
          canPay: !s.previewLoading && s.preview != null,
          onPayLater: _payLater,
          onPay: () => _payNow(s.preview!.total),
          onAppend: _append,
        ),
      ],
    );
  }
}

class _CartLineTile extends ConsumerWidget {
  const _CartLineTile({required this.line, required this.cartKey});

  final CartLine line;
  final int cartKey;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final t = Theme.of(context).textTheme;
    final cart = ref.read(cartProvider(cartKey).notifier);
    final detail = [
      ...line.addons.map((a) => '+ ${a.name}'),
      if (line.notes != null) '"${line.notes}"',
    ];
    return Padding(
      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.md, AppSpacing.md, AppSpacing.md),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(line.product.name, style: t.titleSmall),
                if (detail.isNotEmpty)
                  Text(detail.join(' · '), style: t.bodySmall?.copyWith(color: AppColors.ink2)),
                const SizedBox(height: AppSpacing.xs),
                Text('${rupiah(line.unitPrice)} × ${line.quantity}',
                    style: AppTheme.money(size: 13, weight: FontWeight.w400, color: AppColors.ink2)),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.sm),
          Column(
            crossAxisAlignment: CrossAxisAlignment.end,
            children: [
              MoneyText(line.subtotal, size: 14),
              const SizedBox(height: AppSpacing.xs),
              QuantityStepper(
                compact: true,
                value: line.quantity,
                onChanged: (v) => cart.setQuantity(line.key, v),
              ),
            ],
          ),
        ],
      ),
    );
  }
}

/// Pilihan jenis pesanan bergaya segmen; teks boleh dua baris agar muat
/// di layar 360 px.
class _OrderTypeSelector extends StatelessWidget {
  const _OrderTypeSelector({required this.value, required this.labelOf, required this.onChanged});

  final OrderType value;
  final String Function(OrderType) labelOf;
  final ValueChanged<OrderType> onChanged;

  static const _icons = {
    OrderType.dineIn: Icons.restaurant_rounded,
    OrderType.takeAway: Icons.shopping_bag_outlined,
    OrderType.delivery: Icons.delivery_dining_outlined,
  };

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Row(
      children: [
        for (final (i, type) in OrderType.values.indexed) ...[
          if (i > 0) const SizedBox(width: AppSpacing.sm),
          Expanded(
            child: Semantics(
              selected: value == type,
              button: true,
              child: Material(
                color: value == type ? AppColors.primarySoft : AppColors.surface,
                shape: RoundedRectangleBorder(
                  borderRadius: AppRadius.field,
                  side: BorderSide(color: value == type ? AppColors.primary : AppColors.line),
                ),
                child: InkWell(
                  borderRadius: AppRadius.field,
                  onTap: () => onChanged(type),
                  child: Container(
                    constraints: const BoxConstraints(minHeight: 64),
                    padding: const EdgeInsets.symmetric(horizontal: AppSpacing.xs, vertical: AppSpacing.sm),
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Icon(_icons[type], size: 20, color: value == type ? AppColors.primaryDark : AppColors.ink2),
                        const SizedBox(height: 2),
                        Text(
                          labelOf(type),
                          textAlign: TextAlign.center,
                          maxLines: 2,
                          style: t.labelMedium?.copyWith(
                            color: value == type ? AppColors.primaryDark : AppColors.ink2,
                            fontWeight: value == type ? FontWeight.w600 : FontWeight.w500,
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ],
    );
  }
}

class _PromoField extends StatelessWidget {
  const _PromoField({
    required this.controller,
    required this.applied,
    required this.appliedName,
    required this.error,
    required this.loading,
    required this.onApply,
    required this.onRemove,
  });

  final TextEditingController controller;
  final String? applied;
  final String? appliedName;
  final String? error;
  final bool loading;
  final VoidCallback onApply;
  final VoidCallback onRemove;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    if (applied != null && !loading && appliedName != null) {
      return Container(
        padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.xs, AppSpacing.sm),
        decoration: BoxDecoration(
          color: AppColors.primarySoft,
          borderRadius: AppRadius.field,
          border: Border.all(color: AppColors.line),
        ),
        child: Row(
          children: [
            const Icon(Icons.sell_outlined, color: AppColors.primaryDark, size: 20),
            const SizedBox(width: AppSpacing.md),
            Expanded(
              child: Text('Promo $applied dipakai · $appliedName',
                  style: t.bodyMedium?.copyWith(color: AppColors.primaryDark)),
            ),
            TextButton(onPressed: onRemove, child: const Text('Hapus')),
          ],
        ),
      );
    }
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Expanded(
          child: TextField(
            controller: controller,
            textCapitalization: TextCapitalization.characters,
            textInputAction: TextInputAction.done,
            onSubmitted: (_) => onApply(),
            decoration: InputDecoration(
              labelText: 'Kode promo',
              prefixIcon: const Icon(Icons.sell_outlined),
              errorText: error,
            ),
          ),
        ),
        const SizedBox(width: AppSpacing.sm),
        SizedBox(
          height: 52,
          child: OutlinedButton(
            onPressed: loading ? null : onApply,
            child: loading
                ? const SizedBox(width: 18, height: 18, child: CircularProgressIndicator(strokeWidth: 2))
                : const Text('Pakai'),
          ),
        ),
      ],
    );
  }
}

class _ActionBar extends StatelessWidget {
  const _ActionBar({
    required this.appending,
    required this.busy,
    required this.total,
    required this.canPay,
    required this.onPayLater,
    required this.onPay,
    required this.onAppend,
  });

  final bool appending;
  final bool busy;
  final int total;
  final bool canPay;
  final VoidCallback onPayLater;
  final VoidCallback onPay;
  final VoidCallback onAppend;

  @override
  Widget build(BuildContext context) {
    return Container(
      decoration: const BoxDecoration(
        color: AppColors.surface,
        border: Border(top: BorderSide(color: AppColors.line)),
      ),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.md, AppSpacing.lg, AppSpacing.md),
          child: appending
              ? LoadingButton(label: 'Tambahkan ke pesanan', icon: Icons.add_rounded, loading: busy, onPressed: onAppend)
              : Row(
                  children: [
                    Expanded(
                      flex: 2,
                      child: LoadingButton(
                        label: 'Bayar nanti',
                        outlined: true,
                        loading: busy,
                        onPressed: canPay ? onPayLater : null,
                      ),
                    ),
                    const SizedBox(width: AppSpacing.sm),
                    Expanded(
                      flex: 3,
                      child: FilledButton(
                        onPressed: canPay && !busy ? onPay : null,
                        child: FittedBox(
                          fit: BoxFit.scaleDown,
                          child: Text('Bayar ${rupiah(total)}',
                              style: AppTheme.money(size: 15, color: Colors.white).copyWith(
                                  color: canPay && !busy ? Colors.white : AppColors.muted)),
                        ),
                      ),
                    ),
                  ],
                ),
        ),
      ),
    );
  }
}

class _NewCustomerDialog extends ConsumerStatefulWidget {
  const _NewCustomerDialog({required this.initialName});

  final String initialName;

  @override
  ConsumerState<_NewCustomerDialog> createState() => _NewCustomerDialogState();
}

class _NewCustomerDialogState extends ConsumerState<_NewCustomerDialog> {
  late final _name = TextEditingController(text: widget.initialName);
  final _phone = TextEditingController();
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _name.dispose();
    _phone.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final c = await ref.read(catalogRepositoryProvider).createCustomer(
            name: _name.text.trim(),
            phone: _phone.text.trim().isEmpty ? null : _phone.text.trim(),
          );
      if (mounted) Navigator.pop(context, c);
    } on ApiException catch (e) {
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    return AlertDialog(
      title: const Text('Pelanggan baru'),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          TextField(
            controller: _name,
            autofocus: true,
            textCapitalization: TextCapitalization.words,
            decoration: InputDecoration(labelText: 'Nama', errorText: _error?.field('name')),
          ),
          const SizedBox(height: AppSpacing.md),
          TextField(
            controller: _phone,
            keyboardType: TextInputType.phone,
            decoration: InputDecoration(labelText: 'Nomor HP (opsional)', errorText: _error?.field('phone')),
          ),
          if (_error != null && _error!.fieldErrors.isEmpty) ...[
            const SizedBox(height: AppSpacing.md),
            Text(_error!.message, style: const TextStyle(color: AppColors.danger)),
          ],
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: const Text('Batal')),
        FilledButton(
          style: FilledButton.styleFrom(minimumSize: const Size(64, 44)),
          onPressed: _busy ? null : _save,
          child: const Text('Simpan'),
        ),
      ],
    );
  }
}
