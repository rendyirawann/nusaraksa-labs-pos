import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/envelope.dart';
import '../../../core/providers.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/utils/json.dart';
import '../domain/expense.dart';

final expenseRepositoryProvider = Provider<ExpenseRepository>(
  (ref) => ExpenseRepository(ref.watch(apiClientProvider)),
);

class ExpenseRepository {
  ExpenseRepository(this._api);

  final ApiClient _api;

  Future<Paged<Expense>> list({required DateTime from, required DateTime to, int page = 1}) async {
    final env = await _api.getEnvelope('/expenses', query: {
      'date_from': apiDate(from),
      'date_to': apiDate(to),
      'page': page,
    });
    return Paged(items: mapList(env.data, Expense.fromJson), meta: env.meta);
  }

  Future<Expense> create({
    required String category,
    required String description,
    required int amount,
    required bool fromCashDrawer,
  }) async =>
      Expense.fromJson(asMap(await _api.post('/expenses', body: {
        'category': category,
        'description': description,
        'amount': amount,
        'from_cash_drawer': fromCashDrawer,
      })));
}
