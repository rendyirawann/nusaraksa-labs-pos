import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../../../core/utils/json.dart';
import '../../auth/presentation/auth_controller.dart';
import '../domain/dashboard.dart';

final dashboardProvider = FutureProvider.autoDispose<Dashboard>((ref) async {
  ref.watch(sessionKeyProvider);
  final data = await ref.watch(apiClientProvider).get('/dashboard');
  return Dashboard.fromJson(asMap(data));
});
