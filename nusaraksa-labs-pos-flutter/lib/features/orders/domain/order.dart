import '../../../core/domain/enum_value.dart';
import '../../../core/utils/json.dart';
import '../../catalog/domain/catalog.dart';

class OrderItem {
  const OrderItem({
    required this.id,
    required this.productId,
    required this.name,
    required this.unitPrice,
    required this.quantity,
    this.addons = const [],
    this.addonsTotal = 0,
    required this.subtotal,
    this.notes,
    this.kitchenStatus,
  });

  final int id;
  final int? productId;
  final String name;
  final int unitPrice;
  final int quantity;
  final List<ProductAddon> addons;
  final int addonsTotal;
  final int subtotal;
  final String? notes;
  final EnumValue? kitchenStatus;

  factory OrderItem.fromJson(Map<String, dynamic> j) => OrderItem(
        id: asInt(j['id']),
        productId: asIntOrNull(j['product_id']),
        name: asString(j['name']),
        unitPrice: asInt(j['unit_price']),
        quantity: asInt(j['quantity'], 1),
        addons: mapList(j['addons'], ProductAddon.fromJson),
        addonsTotal: asInt(j['addons_total']),
        subtotal: asInt(j['subtotal']),
        notes: asStringOrNull(j['notes']),
        kitchenStatus: EnumValue.tryParse(j['kitchen_status']),
      );

  OrderItem withKitchenStatus(EnumValue status) => OrderItem(
        id: id,
        productId: productId,
        name: name,
        unitPrice: unitPrice,
        quantity: quantity,
        addons: addons,
        addonsTotal: addonsTotal,
        subtotal: subtotal,
        notes: notes,
        kitchenStatus: status,
      );
}

class Order {
  const Order({
    required this.id,
    required this.invoiceNo,
    required this.queueNumber,
    required this.orderType,
    required this.status,
    required this.paymentStatus,
    this.paymentMethod,
    this.customerName,
    this.customerId,
    this.customerRefName,
    this.tableCode,
    this.tableId,
    this.cashierName,
    this.subtotal = 0,
    this.discount = 0,
    this.serviceCharge = 0,
    this.tax = 0,
    this.total = 0,
    this.paidAmount = 0,
    this.changeAmount = 0,
    this.notes,
    this.source,
    this.cancelReason,
    this.items = const [],
    this.createdAt,
    this.paidAt,
    this.completedAt,
    this.cancelledAt,
  });

  final int id;
  final String invoiceNo;
  final int queueNumber;
  final EnumValue orderType;
  final EnumValue status;
  final EnumValue paymentStatus;
  final EnumValue? paymentMethod;
  final String? customerName;
  final int? customerId;
  final String? customerRefName;
  final String? tableCode;
  final int? tableId;
  final String? cashierName;
  final int subtotal;
  final int discount;
  final int serviceCharge;
  final int tax;
  final int total;
  final int paidAmount;
  final int changeAmount;
  final String? notes;
  final String? source;
  final String? cancelReason;
  final List<OrderItem> items;
  final DateTime? createdAt;
  final DateTime? paidAt;
  final DateTime? completedAt;
  final DateTime? cancelledAt;

  bool get isPaid => paymentStatus.value == 'paid';
  bool get isUnpaid => paymentStatus.value == 'unpaid';
  bool get isCancelled => status.value == 'cancelled';
  bool get isCompleted => status.value == 'completed';

  /// Masih berjalan: belum selesai dan belum dibatalkan.
  bool get isOpen => !isCancelled && !isCompleted;

  String get displayCustomer => customerRefName ?? customerName ?? '';

  int get itemCount => items.fold(0, (sum, i) => sum + i.quantity);

  factory Order.fromJson(Map<String, dynamic> j) {
    final customer = j['customer'] is Map ? asMap(j['customer']) : null;
    final table = j['table'] is Map ? asMap(j['table']) : null;
    final cashier = j['cashier'] is Map ? asMap(j['cashier']) : null;
    return Order(
      id: asInt(j['id']),
      invoiceNo: asString(j['invoice_no']),
      queueNumber: asInt(j['queue_number']),
      orderType: EnumValue.parse(j['order_type'], 'take_away'),
      status: EnumValue.parse(j['status'], 'pending'),
      paymentStatus: EnumValue.parse(j['payment_status'], 'unpaid'),
      paymentMethod: EnumValue.tryParse(j['payment_method']),
      customerName: asStringOrNull(j['customer_name']),
      customerId: customer == null ? null : asIntOrNull(customer['id']),
      customerRefName: customer == null ? null : asStringOrNull(customer['name']),
      tableCode: table == null ? null : asStringOrNull(table['code']),
      tableId: table == null ? null : asIntOrNull(table['id']),
      cashierName: cashier == null ? null : asStringOrNull(cashier['name']),
      subtotal: asInt(j['subtotal']),
      discount: asInt(j['discount']),
      serviceCharge: asInt(j['service_charge']),
      tax: asInt(j['tax']),
      total: asInt(j['total']),
      paidAmount: asInt(j['paid_amount']),
      changeAmount: asInt(j['change_amount']),
      notes: asStringOrNull(j['notes']),
      source: asStringOrNull(j['source']),
      cancelReason: asStringOrNull(j['cancel_reason']),
      items: mapList(j['items'], OrderItem.fromJson),
      createdAt: asDate(j['created_at']),
      paidAt: asDate(j['paid_at']),
      completedAt: asDate(j['completed_at']),
      cancelledAt: asDate(j['cancelled_at']),
    );
  }

  Order copyWithItems(List<OrderItem> newItems) => Order(
        id: id,
        invoiceNo: invoiceNo,
        queueNumber: queueNumber,
        orderType: orderType,
        status: status,
        paymentStatus: paymentStatus,
        paymentMethod: paymentMethod,
        customerName: customerName,
        customerId: customerId,
        customerRefName: customerRefName,
        tableCode: tableCode,
        tableId: tableId,
        cashierName: cashierName,
        subtotal: subtotal,
        discount: discount,
        serviceCharge: serviceCharge,
        tax: tax,
        total: total,
        paidAmount: paidAmount,
        changeAmount: changeAmount,
        notes: notes,
        source: source,
        cancelReason: cancelReason,
        items: newItems,
        createdAt: createdAt,
        paidAt: paidAt,
        completedAt: completedAt,
        cancelledAt: cancelledAt,
      );
}

/// Hasil `POST /orders/preview`.
class OrderPreview {
  const OrderPreview({
    required this.subtotal,
    required this.discount,
    required this.serviceCharge,
    required this.tax,
    required this.total,
    this.promoName,
  });

  final int subtotal;
  final int discount;
  final int serviceCharge;
  final int tax;
  final int total;
  final String? promoName;

  factory OrderPreview.fromJson(Map<String, dynamic> j) {
    final promo = j['promo'];
    return OrderPreview(
      subtotal: asInt(j['subtotal']),
      discount: asInt(j['discount']),
      serviceCharge: asInt(j['service_charge']),
      tax: asInt(j['tax']),
      total: asInt(j['total']),
      promoName: promo is Map ? asStringOrNull(promo['name']) ?? asStringOrNull(promo['code']) : null,
    );
  }
}
