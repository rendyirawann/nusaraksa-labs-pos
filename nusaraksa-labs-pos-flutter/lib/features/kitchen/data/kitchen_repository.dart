import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_client.dart';
import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../../orders/domain/order.dart';

final kitchenRepositoryProvider = Provider<KitchenRepository>(
  (ref) => KitchenRepository(ref.watch(apiClientProvider)),
);

/// Urutan status dapur.
const kitchenFlow = ['queued', 'cooking', 'ready', 'served'];

const kitchenLabels = {
  'queued': 'Antre',
  'cooking': 'Dimasak',
  'ready': 'Siap',
  'served': 'Disajikan',
};

/// Status berikutnya; null bila sudah disajikan.
String? nextKitchenStatus(String current) {
  final i = kitchenFlow.indexOf(current);
  if (i < 0) return kitchenFlow.first;
  if (i >= kitchenFlow.length - 1) return null;
  return kitchenFlow[i + 1];
}

class KitchenRepository {
  KitchenRepository(this._api);

  final ApiClient _api;

  Future<List<Order>> orders() async => mapList(await _api.get('/kitchen/orders'), Order.fromJson);

  Future<void> setItemStatus(int itemId, String status) =>
      _api.patch('/kitchen/items/$itemId', body: {'status': status});

  Future<void> setOrderStatus(int orderId, String status) =>
      _api.patch('/kitchen/orders/$orderId', body: {'status': status});
}
