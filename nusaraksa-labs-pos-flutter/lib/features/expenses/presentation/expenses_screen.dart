import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/domain/enum_value.dart';
import '../../../core/domain/paged_controller.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../../core/widgets/money_field.dart';
import '../../../core/widgets/searchable_picker_sheet.dart';
import '../../../core/widgets/skeletons.dart';
import '../../auth/domain/user.dart';
import '../../auth/presentation/auth_controller.dart';
import '../../catalog/data/catalog_repository.dart';
import '../../shift/data/shift_repository.dart';
import '../data/expense_repository.dart';
import '../domain/expense.dart';

typedef ExpenseRange = ({DateTime from, DateTime to});

final expensesProvider =
    StateNotifierProvider.autoDispose.family<PagedController<Expense>, PagedState<Expense>, ExpenseRange>((ref, r) {
  ref.watch(sessionKeyProvider);
  final repo = ref.watch(expenseRepositoryProvider);
  return PagedController((page) => repo.list(from: r.from, to: r.to, page: page));
});

class ExpensesScreen extends ConsumerStatefulWidget {
  const ExpensesScreen({super.key});

  @override
  ConsumerState<ExpensesScreen> createState() => _ExpensesScreenState();
}

class _ExpensesScreenState extends ConsumerState<ExpensesScreen> {
  late ExpenseRange _range;

  @override
  void initState() {
    super.initState();
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    _range = (from: today.subtract(const Duration(days: 6)), to: today);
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

  Future<void> _add() async {
    final created = await showModalBottomSheet<Expense>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (_) => const _ExpenseForm(),
    );
    if (created != null && mounted) {
      showSnack(context, 'Pengeluaran dicatat.');
      ref.read(expensesProvider(_range).notifier).refresh();
      ref.invalidate(currentShiftProvider);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final state = ref.watch(expensesProvider(_range));
    final ctrl = ref.read(expensesProvider(_range).notifier);
    final canAdd = ref.watch(currentUserProvider)?.can(Perm.expenseManage) ?? false;
    final total = state.items.fold(0, (s, e) => s + e.amount);

    return Scaffold(
      appBar: AppBar(title: const Text('Pengeluaran')),
      floatingActionButton: canAdd
          ? FloatingActionButton.extended(
              onPressed: _add,
              backgroundColor: AppColors.primary,
              foregroundColor: Colors.white,
              icon: const Icon(Icons.add_rounded),
              label: const Text('Catat pengeluaran'),
            )
          : null,
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.sm, AppSpacing.lg, AppSpacing.sm),
            child: PickerField(
              label: 'Rentang tanggal',
              icon: Icons.date_range_rounded,
              valueText: '${dateShort(_range.from)} – ${dateShort(_range.to)}',
              onTap: _pickRange,
            ),
          ),
          if (state.items.isNotEmpty)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
              child: Row(
                children: [
                  Expanded(
                    child: Text(
                      state.hasMore ? 'Total yang termuat' : 'Total ${state.items.length} catatan',
                      style: t.bodySmall?.copyWith(color: AppColors.ink2),
                    ),
                  ),
                  MoneyText(total, size: 15),
                ],
              ),
            ),
          Expanded(
            child: state.initialLoading
                ? const ListSkeleton()
                : state.items.isEmpty && state.error != null
                    ? ErrorView(error: state.error!, onRetry: ctrl.refresh)
                    : RefreshIndicator(
                        onRefresh: ctrl.refresh,
                        child: NotificationListener<ScrollNotification>(
                          onNotification: (n) {
                            if (n.metrics.pixels > n.metrics.maxScrollExtent - 300) ctrl.loadMore();
                            return false;
                          },
                          child: state.items.isEmpty
                              ? ListView(
                                  physics: const AlwaysScrollableScrollPhysics(),
                                  children: const [
                                    SizedBox(height: 80),
                                    EmptyState(
                                      icon: Icons.account_balance_wallet_outlined,
                                      title: 'Belum ada pengeluaran',
                                      message: 'Pengeluaran pada rentang ini akan muncul di sini.',
                                    ),
                                  ],
                                )
                              : ListView.separated(
                                  physics: const AlwaysScrollableScrollPhysics(),
                                  padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.md, AppSpacing.lg, 96),
                                  itemCount: state.items.length + (state.loadingMore ? 1 : 0),
                                  separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.sm),
                                  itemBuilder: (context, i) {
                                    if (i >= state.items.length) {
                                      return const Center(child: CircularProgressIndicator());
                                    }
                                    return _ExpenseTile(expense: state.items[i]);
                                  },
                                ),
                        ),
                      ),
          ),
        ],
      ),
    );
  }
}

class _ExpenseTile extends StatelessWidget {
  const _ExpenseTile({required this.expense});

  final Expense expense;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final e = expense;
    return SectionCard(
      padding: const EdgeInsets.all(AppSpacing.md),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(e.description.isEmpty ? e.category.label : e.description, style: t.titleSmall),
                Text(
                  [e.category.label, dateShort(e.spentAt), if (e.userName != null) e.userName!].join(' · '),
                  style: t.bodySmall?.copyWith(color: AppColors.ink2),
                ),
                if (e.fromCashDrawer)
                  Padding(
                    padding: const EdgeInsets.only(top: 6),
                    child: const StatusChip('Dari laci kas'),
                  ),
              ],
            ),
          ),
          const SizedBox(width: AppSpacing.sm),
          MoneyText(e.amount, size: 15),
        ],
      ),
    );
  }
}

class _ExpenseForm extends ConsumerStatefulWidget {
  const _ExpenseForm();

  @override
  ConsumerState<_ExpenseForm> createState() => _ExpenseFormState();
}

class _ExpenseFormState extends ConsumerState<_ExpenseForm> {
  final _desc = TextEditingController();
  final _amount = TextEditingController();
  EnumValue? _category;
  bool _fromDrawer = true;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _desc.dispose();
    _amount.dispose();
    super.dispose();
  }

  Future<void> _pickCategory() async {
    final items = metaList(ref.read(metaProvider), 'expense_categories', fallbackExpenseCategories);
    final res = await SearchablePickerSheet.show<EnumValue>(
      context,
      title: 'Kategori pengeluaran',
      items: items,
      labelOf: (e) => e.label,
      selected: _category,
      searchHint: 'Cari kategori',
    );
    if (res?.value != null) setState(() => _category = res!.value);
  }

  Future<void> _save() async {
    final local = <String, String>{
      if (_category == null) 'category': 'Pilih kategori.',
      if (_desc.text.trim().isEmpty) 'description': 'Tulis keterangan singkat.',
      if (parseRupiah(_amount.text) <= 0) 'amount': 'Isi nominal pengeluaran.',
    };
    if (local.isNotEmpty) {
      setState(() => _error = ApiException(message: 'Periksa isian.', fieldErrors: local));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final e = await ref.read(expenseRepositoryProvider).create(
            category: _category!.value,
            description: _desc.text.trim(),
            amount: parseRupiah(_amount.text),
            fromCashDrawer: _fromDrawer,
          );
      if (mounted) Navigator.pop(context, e);
    } on ApiException catch (e) {
      setState(() {
        _error = e;
        _busy = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(AppSpacing.xl, 0, AppSpacing.xl, AppSpacing.xl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Catat pengeluaran', style: t.titleLarge),
            const SizedBox(height: AppSpacing.lg),
            PickerField(
              label: 'Kategori',
              icon: Icons.category_outlined,
              valueText: _category?.label,
              placeholder: 'Pilih kategori',
              errorText: _error?.field('category'),
              onTap: _pickCategory,
            ),
            const SizedBox(height: AppSpacing.md),
            TextField(
              controller: _desc,
              textCapitalization: TextCapitalization.sentences,
              decoration: InputDecoration(
                labelText: 'Keterangan',
                hintText: 'Mis. beli es batu',
                errorText: _error?.field('description'),
              ),
            ),
            const SizedBox(height: AppSpacing.md),
            MoneyField(controller: _amount, label: 'Nominal', errorText: _error?.field('amount')),
            const SizedBox(height: AppSpacing.sm),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              value: _fromDrawer,
              onChanged: (v) => setState(() => _fromDrawer = v),
              title: const Text('Diambil dari laci kas'),
              subtitle: const Text('Mengurangi kas seharusnya pada shift berjalan.'),
            ),
            if (_error?.field('from_cash_drawer') != null)
              Text(_error!.field('from_cash_drawer')!, style: t.bodySmall?.copyWith(color: AppColors.danger)),
            if (_error != null && _error!.fieldErrors.isEmpty) ...[
              const SizedBox(height: AppSpacing.sm),
              Text(_error!.message, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
            ],
            const SizedBox(height: AppSpacing.lg),
            LoadingButton(label: 'Simpan', loading: _busy, onPressed: _save),
          ],
        ),
      ),
    );
  }
}
