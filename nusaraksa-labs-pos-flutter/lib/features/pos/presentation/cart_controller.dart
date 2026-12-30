import 'dart:async';

import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:uuid/uuid.dart';

import '../../../core/network/api_exception.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../catalog/domain/catalog.dart';
import '../../orders/data/order_repository.dart';
import '../../orders/domain/order.dart';
import '../domain/cart.dart';

/// Keranjang per konteks: `0` untuk pesanan baru, id pesanan untuk
/// "Tambah item" ke pesanan yang belum dibayar.
final cartProvider = StateNotifierProvider.family<CartController, CartState, int>((ref, orderId) {
  ref.watch(sessionKeyProvider);
  return CartController(ref, appendToOrderId: orderId == 0 ? null : orderId);
});

class CartController extends StateNotifier<CartState> {
  CartController(this._ref, {this.appendToOrderId}) : super(const CartState());

  final Ref _ref;
  final int? appendToOrderId;
  Timer? _debounce;
  int _previewSeq = 0;
  int _lineSeq = 0;
  static const _uuid = Uuid();

  OrderRepository get _repo => _ref.read(orderRepositoryProvider);

  @override
  void dispose() {
    _debounce?.cancel();
    super.dispose();
  }

  // ------------------------------------------------------------ isi keranjang

  void add(Product product, {List<ProductAddon> addons = const [], int quantity = 1, String? notes}) {
    if (quantity <= 0) return;
    final cleanNotes = (notes ?? '').trim().isEmpty ? null : notes!.trim();
    final lines = [...state.lines];
    final i = lines.indexWhere((l) => l.sameAs(product, addons, cleanNotes));
    if (i >= 0) {
      lines[i] = lines[i].copyWith(quantity: lines[i].quantity + quantity);
    } else {
      lines.add(CartLine(
        key: 'l${++_lineSeq}',
        product: product,
        quantity: quantity,
        addons: addons,
        notes: cleanNotes,
      ));
    }
    _changed(lines);
  }

  void setQuantity(String key, int quantity) {
    final lines = quantity <= 0
        ? state.lines.where((l) => l.key != key).toList()
        : state.lines.map((l) => l.key == key ? l.copyWith(quantity: quantity) : l).toList();
    _changed(lines);
  }

  void remove(String key) => setQuantity(key, 0);

  void clear() {
    _debounce?.cancel();
    _previewSeq++;
    state = CartState(orderType: state.orderType);
  }

  /// Isi keranjang berubah: angka preview lama tidak berlaku lagi, dan ini
  /// dianggap percobaan checkout baru (client_txn_id baru).
  void _changed(List<CartLine> lines) {
    state = state.copyWith(lines: lines, clearTxn: true, clearPreviewError: true);
    schedulePreview();
  }

  // ----------------------------------------------------------- detail pesanan

  void setOrderType(OrderType type) =>
      state = state.copyWith(orderType: type, clearTable: type != OrderType.dineIn, clearTxn: true);

  void setTable(DiningTable? table) =>
      state = state.copyWith(table: table, clearTable: table == null, clearTxn: true);

  void setCustomer(Customer? customer) => state = state.copyWith(
        customer: customer,
        clearCustomer: customer == null,
        customerName: customer?.name ?? '',
        clearTxn: true,
      );

  void setCustomerName(String name) {
    // Mengetik nama bebas melepas pelanggan terdaftar yang dipilih.
    final keepCustomer = state.customer != null && state.customer!.name == name;
    state = state.copyWith(customerName: name, clearCustomer: !keepCustomer, clearTxn: true);
  }

  void setNotes(String notes) => state = state.copyWith(notes: notes, clearTxn: true);

  Future<void> applyPromo(String code) async {
    final c = code.trim().toUpperCase();
    if (c.isEmpty) {
      removePromo();
      return;
    }
    state = state.copyWith(promoCode: c, clearPromoError: true, clearTxn: true);
    await refreshPreview();
  }

  void removePromo() {
    state = state.copyWith(clearPromo: true, clearPromoError: true, clearTxn: true);
    schedulePreview();
  }

  // ------------------------------------------------------------------ preview

  void schedulePreview() {
    _debounce?.cancel();
    if (state.isEmpty || appendToOrderId != null) {
      _previewSeq++;
      state = state.copyWith(clearPreview: true, previewLoading: false);
      return;
    }
    state = state.copyWith(previewLoading: true);
    _debounce = Timer(const Duration(milliseconds: 350), refreshPreview);
  }

  Future<void> refreshPreview() async {
    _debounce?.cancel();
    if (state.isEmpty || appendToOrderId != null) return;
    final seq = ++_previewSeq;
    state = state.copyWith(previewLoading: true, clearPreviewError: true);
    try {
      final preview = await _repo.preview(items: state.itemsPayload, promoCode: state.promoCode);
      if (!mounted || seq != _previewSeq) return;
      state = state.copyWith(preview: preview, previewLoading: false);
    } on ApiException catch (e) {
      if (!mounted || seq != _previewSeq) return;
      final promoMsg = e.field('promo_code');
      if (promoMsg != null) {
        // Promo ditolak: lepas promonya lalu hitung ulang tanpa promo.
        state = state.copyWith(promoError: promoMsg, clearPromo: true, previewLoading: false);
        unawaited(refreshPreview());
        return;
      }
      state = state.copyWith(previewError: e.message, previewLoading: false, clearPreview: true);
    }
  }

  // ----------------------------------------------------------------- checkout

  /// Membuat pesanan. `client_txn_id` dibuat sekali per percobaan dan dipakai
  /// ulang saat dikirim ulang, sehingga server tidak membuat pesanan ganda.
  Future<Order> submit({required bool payNow, String? method, int? paidAmount}) async {
    final txn = state.txnId ?? _uuid.v4();
    state = state.copyWith(txnId: txn);

    final s = state;
    final body = <String, dynamic>{
      'items': s.itemsPayload,
      'order_type': s.orderType.value,
      'dining_table_id': s.orderType == OrderType.dineIn ? s.table?.id : null,
      'customer_id': s.customer?.id,
      'customer_name': s.customerName.trim().isEmpty ? null : s.customerName.trim(),
      'promo_code': s.promoCode,
      'notes': s.notes.trim().isEmpty ? null : s.notes.trim(),
      'pay_now': payNow,
      if (payNow) 'payment_method': method,
      if (payNow) 'paid_amount': paidAmount,
      'client_txn_id': txn,
    };

    final order = await _repo.create(body);
    if (mounted) clear();
    return order;
  }

  /// Tambah isi keranjang ke pesanan yang sudah ada.
  Future<Order> submitAppend() async {
    final id = appendToOrderId;
    if (id == null) throw StateError('Bukan keranjang tambahan.');
    final order = await _repo.addItems(id, state.itemsPayload);
    if (mounted) clear();
    return order;
  }
}
