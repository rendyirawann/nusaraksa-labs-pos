import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/charts.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/searchable_picker_sheet.dart';
import '../../../core/widgets/skeletons.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../catalog/domain/catalog.dart';
import '../data/report_repository.dart';
import '../domain/report.dart';

class ReportsScreen extends ConsumerStatefulWidget {
  const ReportsScreen({super.key});

  @override
  ConsumerState<ReportsScreen> createState() => _ReportsScreenState();
}

class _ReportsScreenState extends ConsumerState<ReportsScreen> {
  late ReportRange _range;
  Category? _category;
  final _search = TextEditingController();

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    _range = (from: today.subtract(const Duration(days: 6)), to: today);
  }

  @override
  void dispose() {
    _search.dispose();
    super.dispose();
  }

  void _preset(int days) {
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    setState(() => _range = (from: today.subtract(Duration(days: days - 1)), to: today));
  }

  Future<void> _pickRange() async {
    final picked = await showDateRangePicker(
      context: context,
      firstDate: DateTime(2020),
      lastDate: DateTime.now(),
      initialDateRange: DateTimeRange(start: _range.from, end: _range.to),
      helpText: 'Pilih rentang tanggal',
      saveText: 'Terapkan',
    );
    if (picked != null) setState(() => _range = (from: picked.start, to: picked.end));
  }

  Future<void> _pickCategory() async {
    final cats = await ref.read(categoriesProvider.future);
    if (!mounted) return;
    final res = await SearchablePickerSheet.show<Category>(
      context,
      title: 'Filter kategori',
      items: cats,
      labelOf: (c) => c.name,
      selected: _category,
      clearLabel: 'Semua kategori',
      searchHint: 'Cari kategori',
    );
    if (res != null) setState(() => _category = res.value);
  }

  @override
  Widget build(BuildContext context) {
    final sales = ref.watch(salesReportProvider(_range));
    final items = ref.watch(itemsReportProvider(_range));
    final products = ref.watch(productsProvider).valueOrNull;

    return Scaffold(
      appBar: AppBar(title: const Text('Laporan')),
      body: RefreshIndicator(
        onRefresh: () async {
          ref.invalidate(salesReportProvider(_range));
          ref.invalidate(itemsReportProvider(_range));
          await ref.read(salesReportProvider(_range).future);
        },
        child: ListView(
          physics: const AlwaysScrollableScrollPhysics(),
          padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.xxl),
          children: [
            PickerField(
              label: 'Rentang tanggal',
              icon: Icons.date_range_rounded,
              valueText: '${dateShort(_range.from)} – ${dateShort(_range.to)}',
              onTap: _pickRange,
            ),
            const SizedBox(height: AppSpacing.sm),
            Wrap(
              spacing: AppSpacing.sm,
              children: [
                for (final (label, days) in [('Hari ini', 1), ('7 hari', 7), ('30 hari', 30)])
                  ActionChip(label: Text(label), onPressed: () => _preset(days)),
              ],
            ),
            const SizedBox(height: AppSpacing.lg),
            sales.when(
              loading: () => const SizedBox(height: 280, child: DashboardSkeleton()),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(salesReportProvider(_range))),
              data: (r) => _SalesSection(report: r),
            ),
            const SizedBox(height: AppSpacing.xl),
            const SectionTitle('Penjualan per produk'),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: _search,
                    onChanged: (_) => setState(() {}),
                    decoration: const InputDecoration(
                      hintText: 'Cari produk',
                      prefixIcon: Icon(Icons.search_rounded),
                    ),
                  ),
                ),
                const SizedBox(width: AppSpacing.sm),
                SizedBox(
                  height: 52,
                  child: OutlinedButton.icon(
                    onPressed: _pickCategory,
                    icon: const Icon(Icons.filter_list_rounded, size: 20),
                    label: Text(_category?.name ?? 'Kategori', overflow: TextOverflow.ellipsis),
                  ),
                ),
              ],
            ),
            const SizedBox(height: AppSpacing.md),
            items.when(
              loading: () => const SizedBox(height: 200, child: ListSkeleton(count: 3, padding: EdgeInsets.zero)),
              error: (e, _) => ErrorView(error: e, onRetry: () => ref.invalidate(itemsReportProvider(_range))),
              data: (rows) {
                final q = _search.text.trim().toLowerCase();
                // Filter kategori dicocokkan lewat katalog produk (laporan item
                // tidak membawa kategori).
                final ids = _category == null || products == null
                    ? null
                    : products.where((p) => p.categoryId == _category!.id).map((p) => p.id).toSet();
                final filtered = rows.where((r) {
                  if (q.isNotEmpty && !r.name.toLowerCase().contains(q)) return false;
                  if (ids != null && !ids.contains(r.productId)) return false;
                  return true;
                }).toList();
                if (filtered.isEmpty) {
                  return const Padding(
                    padding: EdgeInsets.symmetric(vertical: AppSpacing.xl),
                    child: EmptyState(icon: Icons.inventory_2_outlined, title: 'Tidak ada data produk'),
                  );
                }
                return SectionCard(
                  padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg, vertical: AppSpacing.sm),
                  child: Column(
                    children: [
                      for (final (i, r) in filtered.indexed) ...[
                        if (i > 0) const Divider(),
                        _ItemRow(row: r),
                      ],
                    ],
                  ),
                );
              },
            ),
          ],
        ),
      ),
    );
  }
}

class _SalesSection extends StatelessWidget {
  const _SalesSection({required this.report});

  final SalesReport report;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final s = report.summary;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        SectionCard(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Pendapatan', style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
              MoneyText(s.revenue, size: 28, weight: FontWeight.w700),
              const SizedBox(height: AppSpacing.xs),
              Text(
                '${thousands(s.orders)} pesanan · ${thousands(s.itemsSold)} item · rata-rata ${rupiah(s.average)}',
                style: t.bodySmall?.copyWith(color: AppColors.ink2),
              ),
            ],
          ),
        ),
        const SizedBox(height: AppSpacing.md),
        SectionCard(
          child: Column(
            children: [
              if (s.has('discount')) KeyValueRow(label: 'Diskon', money: s.discount),
              if (s.has('service')) KeyValueRow(label: 'Biaya layanan', money: s.service),
              if (s.has('tax')) KeyValueRow(label: 'Pajak', money: s.tax),
              if (s.has('cogs')) KeyValueRow(label: 'Harga pokok', money: s.cogs),
              if (s.has('gross_profit')) KeyValueRow(label: 'Laba kotor', money: s.grossProfit),
              if (s.has('expenses')) KeyValueRow(label: 'Pengeluaran', money: s.expenses),
              if (s.has('net_profit')) ...[
                const Padding(padding: EdgeInsets.symmetric(vertical: AppSpacing.sm), child: Divider()),
                KeyValueRow(
                  label: 'Laba bersih',
                  money: s.netProfit,
                  emphasize: true,
                  valueColor: s.netProfit < 0 ? AppColors.danger : null,
                ),
              ],
            ],
          ),
        ),
        if (report.daily.length > 1) ...[
          const SizedBox(height: AppSpacing.md),
          SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Pendapatan harian', style: t.titleSmall),
                const SizedBox(height: AppSpacing.lg),
                SimpleBarChart(
                  data: [
                    for (final (i, d) in _lastN(report.daily, 14).indexed)
                      BarDatum(
                        label: d.date == null ? (d.label ?? '') : '${d.date!.day}',
                        value: d.revenue,
                        highlight: i == _lastN(report.daily, 14).length - 1,
                      ),
                  ],
                ),
                if (report.daily.length > 14)
                  Padding(
                    padding: const EdgeInsets.only(top: AppSpacing.sm),
                    child: Text('Menampilkan 14 hari terakhir.', style: t.bodySmall?.copyWith(color: AppColors.muted)),
                  ),
              ],
            ),
          ),
        ],
        if (report.paymentMethods.isNotEmpty) ...[
          const SizedBox(height: AppSpacing.md),
          SectionCard(
            child: Column(
              children: [
                for (final m in report.paymentMethods)
                  KeyValueRow(label: '${m.label} · ${m.count}×', money: m.total),
              ],
            ),
          ),
        ],
      ],
    );
  }

  static List<T> _lastN<T>(List<T> list, int n) => list.length <= n ? list : list.sublist(list.length - n);
}

class _ItemRow extends StatelessWidget {
  const _ItemRow({required this.row});

  final ItemReportRow row;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: AppSpacing.sm),
      child: Row(
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(row.name, style: t.bodyLarge),
                Text('${thousands(row.quantity)} terjual · laba ${rupiah(row.profit)}',
                    style: t.bodySmall?.copyWith(color: AppColors.ink2)),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.sm),
          Text(rupiah(row.revenue), style: AppTheme.money(size: 14)),
        ],
      ),
    );
  }
}
