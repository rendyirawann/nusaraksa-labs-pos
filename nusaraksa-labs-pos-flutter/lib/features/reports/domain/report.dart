import '../../../core/utils/json.dart';
import '../../dashboard/domain/dashboard.dart';

class SalesSummary {
  const SalesSummary(this.raw);

  final Map<String, dynamic> raw;

  int _v(List<String> keys) {
    for (final k in keys) {
      if (raw.containsKey(k)) return asInt(raw[k]);
    }
    return 0;
  }

  bool has(String k) => raw.containsKey(k);

  int get revenue => _v(['revenue', 'total_sales']);
  int get orders => _v(['orders', 'total_orders']);
  int get average => _v(['average', 'avg_ticket']);
  int get itemsSold => _v(['items_sold']);
  int get discount => _v(['discount']);
  int get tax => _v(['tax']);
  int get service => _v(['service', 'service_charge']);
  int get cogs => _v(['cogs']);
  int get grossProfit => _v(['gross_profit']);
  int get expenses => _v(['expenses']);
  int get netProfit => _v(['net_profit']);
}

class SalesReport {
  const SalesReport({required this.summary, required this.daily, required this.paymentMethods});

  final SalesSummary summary;
  final List<DayPoint> daily;
  final List<MethodShare> paymentMethods;

  factory SalesReport.fromJson(Map<String, dynamic> j) => SalesReport(
        summary: SalesSummary(asMap(j['summary'])),
        daily: mapList(j['daily'], DayPoint.fromJson),
        paymentMethods: mapList(j['payment_methods'], MethodShare.fromJson),
      );
}

class ItemReportRow {
  const ItemReportRow({
    required this.productId,
    required this.name,
    required this.quantity,
    required this.revenue,
    required this.cost,
    required this.profit,
  });

  final int? productId;
  final String name;
  final int quantity;
  final int revenue;
  final int cost;
  final int profit;

  factory ItemReportRow.fromJson(Map<String, dynamic> j) => ItemReportRow(
        productId: asIntOrNull(j['product_id']),
        name: asString(j['name']),
        quantity: asInt(j['quantity']),
        revenue: asInt(j['revenue']),
        cost: asInt(j['cost']),
        profit: asInt(j['profit']),
      );
}
