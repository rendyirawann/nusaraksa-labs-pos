import '../../../core/utils/json.dart';

class Shift {
  const Shift({
    required this.id,
    required this.status,
    this.cashierName,
    this.openedAt,
    this.closedAt,
    this.openingCash = 0,
    this.expectedCash,
    this.actualCash,
    this.cashDifference,
    this.totalSales = 0,
    this.cashSales = 0,
    this.nonCashSales = 0,
    this.cashExpenses = 0,
    this.totalOrders = 0,
    this.notes,
  });

  final int id;
  final String status;
  final String? cashierName;
  final DateTime? openedAt;
  final DateTime? closedAt;
  final int openingCash;
  final int? expectedCash;
  final int? actualCash;
  final int? cashDifference;
  final int totalSales;
  final int cashSales;
  final int nonCashSales;
  final int cashExpenses;
  final int totalOrders;
  final String? notes;

  bool get isOpen => status == 'open' || closedAt == null;

  factory Shift.fromJson(Map<String, dynamic> j) {
    final status = j['status'];
    final cashier = j['cashier'] is Map ? asMap(j['cashier']) : null;
    return Shift(
      id: asInt(j['id']),
      status: status is Map ? asString(status['value']) : asString(status, 'open'),
      cashierName: cashier == null ? null : asStringOrNull(cashier['name']),
      openedAt: asDate(j['opened_at']),
      closedAt: asDate(j['closed_at']),
      openingCash: asInt(j['opening_cash']),
      expectedCash: asIntOrNull(j['expected_cash']),
      actualCash: asIntOrNull(j['actual_cash']),
      cashDifference: asIntOrNull(j['cash_difference']),
      totalSales: asInt(j['total_sales']),
      cashSales: asInt(j['cash_sales']),
      nonCashSales: asInt(j['non_cash_sales']),
      cashExpenses: asInt(j['cash_expenses']),
      totalOrders: asInt(j['total_orders']),
      notes: asStringOrNull(j['notes']),
    );
  }
}

class ShiftSummary {
  const ShiftSummary({
    this.totalSales = 0,
    this.cashSales = 0,
    this.nonCashSales = 0,
    this.cashExpenses = 0,
    this.totalOrders = 0,
    this.expectedCash = 0,
    this.byMethod = const {},
  });

  final int totalSales;
  final int cashSales;
  final int nonCashSales;
  final int cashExpenses;
  final int totalOrders;
  final int expectedCash;
  final Map<String, int> byMethod;

  factory ShiftSummary.fromJson(Map<String, dynamic> j) => ShiftSummary(
        totalSales: asInt(j['total_sales']),
        cashSales: asInt(j['cash_sales']),
        nonCashSales: asInt(j['non_cash_sales']),
        cashExpenses: asInt(j['cash_expenses']),
        totalOrders: asInt(j['total_orders']),
        expectedCash: asInt(j['expected_cash']),
        byMethod: asMap(j['by_method']).map((k, v) => MapEntry(k, asInt(v))),
      );
}

/// `{ shift, summary }` dari `/shifts/current`.
class CurrentShift {
  const CurrentShift({required this.shift, required this.summary});

  final Shift shift;
  final ShiftSummary summary;
}
