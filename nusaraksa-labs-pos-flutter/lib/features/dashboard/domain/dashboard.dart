import '../../../core/utils/json.dart';

class DayPoint {
  const DayPoint({required this.date, required this.revenue, required this.orders, this.label});

  final DateTime? date;
  final int revenue;
  final int orders;
  final String? label;

  factory DayPoint.fromJson(Map<String, dynamic> j) => DayPoint(
        date: DateTime.tryParse(asString(j['date'])),
        revenue: asInt(j['revenue']),
        orders: asInt(j['orders']),
        label: asStringOrNull(j['label']),
      );
}

class TopProduct {
  const TopProduct({required this.name, required this.quantity, required this.revenue});

  final String name;
  final int quantity;
  final int revenue;

  factory TopProduct.fromJson(Map<String, dynamic> j) =>
      TopProduct(name: asString(j['name']), quantity: asInt(j['quantity']), revenue: asInt(j['revenue']));
}

class MethodShare {
  const MethodShare({required this.method, required this.label, required this.total, required this.count});

  final String method;
  final String label;
  final int total;
  final int count;

  factory MethodShare.fromJson(Map<String, dynamic> j) => MethodShare(
        method: asString(j['method']),
        label: asString(j['label'], asString(j['method'])),
        total: asInt(j['total']),
        count: asInt(j['count']),
      );
}

class Dashboard {
  const Dashboard({
    required this.revenue,
    required this.orders,
    required this.avgTicket,
    required this.itemsSold,
    required this.targetAmount,
    required this.targetPercent,
    required this.runningOrders,
    required this.lowStockCount,
    required this.series,
    required this.topProducts,
    required this.paymentMethods,
  });

  final int revenue;
  final int orders;
  final int avgTicket;
  final int itemsSold;
  final int targetAmount;
  final int targetPercent;
  final int runningOrders;
  final int lowStockCount;
  final List<DayPoint> series;
  final List<TopProduct> topProducts;
  final List<MethodShare> paymentMethods;

  factory Dashboard.fromJson(Map<String, dynamic> j) {
    final today = asMap(j['today']);
    final target = asMap(j['target']);
    return Dashboard(
      revenue: asInt(today['revenue']),
      orders: asInt(today['orders']),
      avgTicket: asInt(today['avg_ticket']),
      itemsSold: asInt(today['items_sold']),
      targetAmount: asInt(target['amount']),
      targetPercent: asInt(target['achieved_percent']),
      runningOrders: asInt(j['running_orders']),
      lowStockCount: asInt(j['low_stock_count']),
      series: mapList(j['series'], DayPoint.fromJson),
      topProducts: mapList(j['top_products'], TopProduct.fromJson),
      paymentMethods: mapList(j['payment_methods'], MethodShare.fromJson),
    );
  }
}
