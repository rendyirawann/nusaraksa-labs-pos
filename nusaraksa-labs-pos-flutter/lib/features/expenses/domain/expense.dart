import '../../../core/domain/enum_value.dart';
import '../../../core/utils/json.dart';

class Expense {
  const Expense({
    required this.id,
    required this.category,
    required this.description,
    required this.amount,
    required this.fromCashDrawer,
    this.spentAt,
    this.userName,
  });

  final int id;
  final EnumValue category;
  final String description;
  final int amount;
  final bool fromCashDrawer;
  final DateTime? spentAt;
  final String? userName;

  factory Expense.fromJson(Map<String, dynamic> j) {
    final user = j['user'] is Map ? asMap(j['user']) : null;
    return Expense(
      id: asInt(j['id']),
      category: EnumValue.parse(j['category'], 'other'),
      description: asString(j['description']),
      amount: asInt(j['amount']),
      fromCashDrawer: asBool(j['from_cash_drawer']),
      spentAt: asDate(j['spent_at']),
      userName: user == null ? null : asStringOrNull(user['name']),
    );
  }
}
