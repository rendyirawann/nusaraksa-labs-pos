import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/providers.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/utils/json.dart';
import '../../auth/presentation/auth_controller.dart';
import '../domain/report.dart';

typedef ReportRange = ({DateTime from, DateTime to});

final salesReportProvider = FutureProvider.autoDispose.family<SalesReport, ReportRange>((ref, r) async {
  ref.watch(sessionKeyProvider);
  final data = await ref.watch(apiClientProvider).get('/reports/sales', query: {
    'date_from': apiDate(r.from),
    'date_to': apiDate(r.to),
  });
  return SalesReport.fromJson(asMap(data));
});

final itemsReportProvider = FutureProvider.autoDispose.family<List<ItemReportRow>, ReportRange>((ref, r) async {
  ref.watch(sessionKeyProvider);
  final data = await ref.watch(apiClientProvider).get('/reports/items', query: {
    'date_from': apiDate(r.from),
    'date_to': apiDate(r.to),
  });
  return mapList(data, ItemReportRow.fromJson);
});
