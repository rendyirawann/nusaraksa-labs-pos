import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/network/envelope.dart';
import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../../auth/presentation/auth_controller.dart';
import '../domain/order.dart';

final orderRepositoryProvider = Provider<OrderRepository>(
  (ref) => OrderRepository(ref.watch(apiClientProvider)),
);

/// Status daftar pesanan sesuai kontrak: running | completed | cancelled | all.
enum OrderListStatus {
  running('running', 'Berjalan'),
  completed('completed', 'Selesai'),
  cancelled('cancelled', 'Dibatalkan');

  const OrderListStatus(this.value, this.label);
  final String value;
  final String label;
}

class OrderRepository {
  OrderRepository(this._api);

  final ApiClient _api;

  Future<OrderPreview> preview({required List<Map<String, dynamic>> items, String? promoCode}) async {
    final data = await _api.post('/orders/preview', body: {
      'items': items,
      if (promoCode != null && promoCode.isNotEmpty) 'promo_code': promoCode,
    });
    return OrderPreview.fromJson(asMap(data));
  }

  Future<Order> create(Map<String, dynamic> body) async =>
      Order.fromJson(asMap(await _api.post('/orders', body: body)));

  Future<Paged<Order>> list({required OrderListStatus status, int page = 1, String? search}) async {
    final env = await _api.getEnvelope('/orders', query: {
      'status': status.value,
      'page': page,
      'search': search,
    });
    return Paged(items: mapList(env.data, Order.fromJson), meta: env.meta);
  }

  Future<Order> get(int id) async => Order.fromJson(asMap(await _api.get('/orders/$id')));

  Future<Order> addItems(int id, List<Map<String, dynamic>> items) async =>
      Order.fromJson(asMap(await _api.post('/orders/$id/items', body: {'items': items})));

  Future<Order> pay(int id, {required String method, int? paidAmount}) async =>
      Order.fromJson(asMap(await _api.post('/orders/$id/pay', body: {
        'payment_method': method,
        'paid_amount': ?paidAmount,
      })));

  Future<Order> complete(int id) async => Order.fromJson(asMap(await _api.post('/orders/$id/complete')));

  Future<Order> cancel(int id, String reason) async =>
      Order.fromJson(asMap(await _api.post('/orders/$id/cancel', body: {'reason': reason})));
}

final orderDetailProvider = FutureProvider.autoDispose.family<Order, int>((ref, id) {
  ref.watch(sessionKeyProvider);
  return ref.watch(orderRepositoryProvider).get(id);
});
