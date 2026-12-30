import 'package:flutter_riverpod/flutter_riverpod.dart';

import 'network/api_client.dart';
import 'storage/secure_store.dart';

/// Satu ApiClient untuk seluruh aplikasi; token login otomatis terpakai.
final apiClientProvider = Provider<ApiClient>((ref) => ApiClient());

final secureStoreProvider = Provider<SecureStore>((ref) => const SecureStore());

/// `true` setelah server membalas 402 atau tenant.has_access == false.
final accessExpiredProvider = StateProvider<bool>((ref) => false);
