import '../../catalog/domain/catalog.dart';
import '../../orders/domain/order.dart';

enum OrderType {
  dineIn('dine_in', 'Makan di tempat'),
  takeAway('take_away', 'Bawa pulang'),
  delivery('delivery', 'Antar');

  const OrderType(this.value, this.fallbackLabel);
  final String value;
  final String fallbackLabel;
}

class CartLine {
  const CartLine({
    required this.key,
    required this.product,
    required this.quantity,
    this.addons = const [],
    this.notes,
  });

  /// Kunci lokal unik per baris.
  final String key;
  final Product product;
  final int quantity;
  final List<ProductAddon> addons;
  final String? notes;

  int get addonsTotal => addons.fold(0, (s, a) => s + a.price);
  int get unitPrice => product.price + addonsTotal;
  int get subtotal => unitPrice * quantity;

  /// Baris dianggap sama bila produk, addon, dan catatannya sama.
  bool sameAs(Product p, List<ProductAddon> a, String? n) {
    if (p.id != product.id) return false;
    if ((n ?? '').trim() != (notes ?? '').trim()) return false;
    final x = addons.map((e) => e.id).toSet();
    final y = a.map((e) => e.id).toSet();
    return x.length == y.length && x.containsAll(y);
  }

  CartLine copyWith({int? quantity, String? notes}) => CartLine(
        key: key,
        product: product,
        quantity: quantity ?? this.quantity,
        addons: addons,
        notes: notes ?? this.notes,
      );

  Map<String, dynamic> toPayload() => {
        'product_id': product.id,
        'quantity': quantity,
        'addon_ids': addons.map((a) => a.id).toList(),
        if (notes != null && notes!.trim().isNotEmpty) 'notes': notes!.trim(),
      };
}

/// Perkiraan total lokal, hanya untuk tampilan sementara sebelum
/// `/orders/preview` menjawab. Angka resmi selalu dari server.
class CartEstimate {
  const CartEstimate({
    required this.subtotal,
    required this.discount,
    required this.serviceCharge,
    required this.tax,
    required this.total,
  });

  final int subtotal;
  final int discount;
  final int serviceCharge;
  final int tax;
  final int total;

  /// Layanan dihitung dari subtotal setelah diskon, pajak dari
  /// (subtotal − diskon + layanan). Dibulatkan ke rupiah terdekat.
  factory CartEstimate.compute({
    required int subtotal,
    int discount = 0,
    double taxPercent = 0,
    double servicePercent = 0,
  }) {
    final base = (subtotal - discount).clamp(0, subtotal);
    final service = (base * servicePercent / 100).round();
    final tax = ((base + service) * taxPercent / 100).round();
    return CartEstimate(
      subtotal: subtotal,
      discount: discount,
      serviceCharge: service,
      tax: tax,
      total: base + service + tax,
    );
  }

  factory CartEstimate.fromPreview(OrderPreview p) => CartEstimate(
        subtotal: p.subtotal,
        discount: p.discount,
        serviceCharge: p.serviceCharge,
        tax: p.tax,
        total: p.total,
      );
}

class CartState {
  const CartState({
    this.lines = const [],
    this.orderType = OrderType.takeAway,
    this.table,
    this.customer,
    this.customerName = '',
    this.promoCode,
    this.notes = '',
    this.preview,
    this.previewLoading = false,
    this.previewError,
    this.promoError,
    this.txnId,
  });

  final List<CartLine> lines;
  final OrderType orderType;
  final DiningTable? table;
  final Customer? customer;
  final String customerName;

  /// Kode promo yang sedang dipakai (sudah dikirim ke preview).
  final String? promoCode;
  final String notes;
  final OrderPreview? preview;
  final bool previewLoading;
  final String? previewError;
  final String? promoError;

  /// `client_txn_id` untuk percobaan checkout yang sedang berjalan.
  final String? txnId;

  bool get isEmpty => lines.isEmpty;
  int get itemCount => lines.fold(0, (s, l) => s + l.quantity);
  int get subtotal => lines.fold(0, (s, l) => s + l.subtotal);

  int quantityOf(int productId) =>
      lines.where((l) => l.product.id == productId).fold(0, (s, l) => s + l.quantity);

  List<Map<String, dynamic>> get itemsPayload => lines.map((l) => l.toPayload()).toList();

  CartState copyWith({
    List<CartLine>? lines,
    OrderType? orderType,
    DiningTable? table,
    bool clearTable = false,
    Customer? customer,
    bool clearCustomer = false,
    String? customerName,
    String? promoCode,
    bool clearPromo = false,
    String? notes,
    OrderPreview? preview,
    bool clearPreview = false,
    bool? previewLoading,
    String? previewError,
    bool clearPreviewError = false,
    String? promoError,
    bool clearPromoError = false,
    String? txnId,
    bool clearTxn = false,
  }) =>
      CartState(
        lines: lines ?? this.lines,
        orderType: orderType ?? this.orderType,
        table: clearTable ? null : (table ?? this.table),
        customer: clearCustomer ? null : (customer ?? this.customer),
        customerName: customerName ?? this.customerName,
        promoCode: clearPromo ? null : (promoCode ?? this.promoCode),
        notes: notes ?? this.notes,
        preview: clearPreview ? null : (preview ?? this.preview),
        previewLoading: previewLoading ?? this.previewLoading,
        previewError: clearPreviewError ? null : (previewError ?? this.previewError),
        promoError: clearPromoError ? null : (promoError ?? this.promoError),
        txnId: clearTxn ? null : (txnId ?? this.txnId),
      );
}
