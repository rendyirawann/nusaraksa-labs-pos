import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../../auth/domain/user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../domain/shift.dart';

final shiftRepositoryProvider = Provider<ShiftRepository>(
  (ref) => ShiftRepository(ref.watch(apiClientProvider)),
);

class ShiftRepository {
  ShiftRepository(this._api);

  final ApiClient _api;

  /// null bila belum ada shift terbuka.
  Future<CurrentShift?> current() async {
    final data = await _api.get('/shifts/current');
    if (data is! Map) return null;
    final map = asMap(data);
    if (map['shift'] is! Map) return null;
    final shift = Shift.fromJson(asMap(map['shift']));
    final summary = map['summary'] is Map
        ? ShiftSummary.fromJson(asMap(map['summary']))
        : ShiftSummary(
            totalSales: shift.totalSales,
            cashSales: shift.cashSales,
            nonCashSales: shift.nonCashSales,
            cashExpenses: shift.cashExpenses,
            totalOrders: shift.totalOrders,
            expectedCash: shift.openingCash + shift.cashSales - shift.cashExpenses,
          );
    return CurrentShift(shift: shift, summary: summary);
  }

  Future<Shift> open({required int openingCash, String? notes}) async {
    final data = await _api.post('/shifts/open', body: {
      'opening_cash': openingCash,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
    });
    final map = asMap(data);
    return Shift.fromJson(map['shift'] is Map ? asMap(map['shift']) : map);
  }

  Future<Shift> close(int id, {required int actualCash, String? notes}) async {
    final data = await _api.post('/shifts/$id/close', body: {
      'actual_cash': actualCash,
      if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
    });
    final map = asMap(data);
    return Shift.fromJson(map['shift'] is Map ? asMap(map['shift']) : map);
  }
}

/// Shift aktif milik pengguna. Bernilai null bila tidak punya izin shift.
final currentShiftProvider = FutureProvider<CurrentShift?>((ref) async {
  ref.watch(sessionKeyProvider);
  final user = ref.watch(currentUserProvider);
  if (user == null || !user.can(Perm.shiftOperate)) return null;
  return ref.watch(shiftRepositoryProvider).current();
});

/// Kasir wajib membuka shift sebelum transaksi.
final requiresShiftProvider = Provider<bool>((ref) {
  final user = ref.watch(currentUserProvider);
  return user != null && user.isKasir && user.can(Perm.shiftOperate);
});
