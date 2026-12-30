import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/domain/enum_value.dart';
import '../../../core/network/api_client.dart';
import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../../auth/presentation/auth_controller.dart';
import '../domain/catalog.dart';

final catalogRepositoryProvider = Provider<CatalogRepository>(
  (ref) => CatalogRepository(ref.watch(apiClientProvider)),
);

class CatalogRepository {
  CatalogRepository(this._api);

  final ApiClient _api;

  Future<List<Category>> categories() async =>
      mapList(await _api.get('/categories'), Category.fromJson);

  /// Ambil semua produk (katalog kafe biasanya kecil) agar penyaringan
  /// kategori & pencarian di kasir instan tanpa menunggu jaringan.
  Future<List<Product>> allProducts({int? categoryId, int maxPages = 20}) async {
    final out = <Product>[];
    var page = 1;
    while (true) {
      final env = await _api.getEnvelope('/products', query: {
        'per_page': 100,
        'page': page,
        'category_id': categoryId,
      });
      out.addAll(mapList(env.data, Product.fromJson));
      final meta = env.meta;
      if (meta == null || !meta.hasMore || page >= maxPages) break;
      page++;
    }
    return out;
  }

  Future<void> setAvailability(int productId, bool available) =>
      _api.patch('/products/$productId/availability', body: {'is_available': available});

  Future<List<DiningTable>> tables() async => mapList(await _api.get('/tables'), DiningTable.fromJson);

  Future<List<Customer>> customers(String search) async =>
      mapList(await _api.get('/customers', query: {'search': search}), Customer.fromJson);

  Future<Customer> createCustomer({required String name, String? phone}) async =>
      Customer.fromJson(asMap(await _api.post('/customers', body: {'name': name, 'phone': phone})));

  /// `GET /meta`: `{ order_types: [...], expense_categories: [...], ... }`.
  Future<Map<String, List<EnumValue>>> meta() async {
    final data = asMap(await _api.get('/meta'));
    final out = <String, List<EnumValue>>{};
    data.forEach((key, value) {
      if (value is List) {
        out[key] = value.map(EnumValue.tryParse).whereType<EnumValue>().toList();
      }
    });
    return out;
  }
}

final categoriesProvider = FutureProvider<List<Category>>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(catalogRepositoryProvider).categories();
});

final productsProvider = FutureProvider<List<Product>>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(catalogRepositoryProvider).allProducts();
});

final metaProvider = FutureProvider<Map<String, List<EnumValue>>>((ref) {
  ref.watch(sessionKeyProvider);
  return ref.watch(catalogRepositoryProvider).meta();
});

/// Label cadangan bila `/meta` belum termuat.
const fallbackPaymentMethods = [
  EnumValue('cash', 'Tunai'),
  EnumValue('qris', 'QRIS'),
  EnumValue('transfer', 'Transfer bank'),
  EnumValue('card', 'Kartu debit/kredit'),
];

const fallbackOrderTypes = [
  EnumValue('dine_in', 'Makan di tempat'),
  EnumValue('take_away', 'Bawa pulang'),
  EnumValue('delivery', 'Antar'),
];

const fallbackExpenseCategories = [
  EnumValue('ingredients', 'Bahan baku'),
  EnumValue('salary', 'Gaji & upah'),
  EnumValue('utilities', 'Listrik, air, internet'),
  EnumValue('rent', 'Sewa tempat'),
  EnumValue('supplies', 'Perlengkapan'),
  EnumValue('marketing', 'Promosi'),
  EnumValue('other', 'Lain-lain'),
];

/// Daftar enum dari `/meta` dengan cadangan lokal.
List<EnumValue> metaList(AsyncValue<Map<String, List<EnumValue>>> meta, String key, List<EnumValue> fallback) {
  final list = meta.valueOrNull?[key];
  return (list == null || list.isEmpty) ? fallback : list;
}
