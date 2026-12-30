import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/utils/formatters.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/money_field.dart';
import '../data/shift_repository.dart';
import '../domain/shift.dart';

/// Lembar buka shift. Mengembalikan true bila shift berhasil dibuka.
Future<bool> showOpenShiftSheet(BuildContext context, {String? reason}) async {
  final ok = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _OpenShiftSheet(reason: reason),
  );
  return ok ?? false;
}

class _OpenShiftSheet extends ConsumerStatefulWidget {
  const _OpenShiftSheet({this.reason});

  final String? reason;

  @override
  ConsumerState<_OpenShiftSheet> createState() => _OpenShiftSheetState();
}

class _OpenShiftSheetState extends ConsumerState<_OpenShiftSheet> {
  final _cash = TextEditingController();
  final _notes = TextEditingController();
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _cash.dispose();
    _notes.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(shiftRepositoryProvider).open(openingCash: parseRupiah(_cash.text), notes: _notes.text);
      ref.invalidate(currentShiftProvider);
      if (mounted) Navigator.pop(context, true);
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
      padding: EdgeInsets.fromLTRB(
        AppSpacing.xl, 0, AppSpacing.xl, MediaQuery.of(context).viewInsets.bottom + AppSpacing.xl),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Buka shift', style: t.titleLarge),
            const SizedBox(height: AppSpacing.xs),
            Text(
              widget.reason ?? 'Hitung uang di laci kas, lalu catat sebagai kas awal.',
              style: t.bodyMedium?.copyWith(color: AppColors.ink2),
            ),
            const SizedBox(height: AppSpacing.xl),
            MoneyField(
              controller: _cash,
              label: 'Kas awal',
              autofocus: true,
              large: true,
              errorText: _error?.field('opening_cash'),
            ),
            const SizedBox(height: AppSpacing.md),
            TextField(
              controller: _notes,
              decoration: InputDecoration(labelText: 'Catatan (opsional)', errorText: _error?.field('notes')),
            ),
            if (_error != null && _error!.fieldErrors.isEmpty) ...[
              const SizedBox(height: AppSpacing.md),
              Text(_error!.message, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
            ],
            const SizedBox(height: AppSpacing.xl),
            LoadingButton(label: 'Buka shift', loading: _busy, onPressed: _submit),
          ],
        ),
      ),
    );
  }
}

/// Lembar tutup shift. Mengembalikan shift yang sudah ditutup.
Future<Shift?> showCloseShiftSheet(BuildContext context, CurrentShift current) {
  return showModalBottomSheet<Shift>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => _CloseShiftSheet(current: current),
  );
}

class _CloseShiftSheet extends ConsumerStatefulWidget {
  const _CloseShiftSheet({required this.current});

  final CurrentShift current;

  @override
  ConsumerState<_CloseShiftSheet> createState() => _CloseShiftSheetState();
}

class _CloseShiftSheetState extends ConsumerState<_CloseShiftSheet> {
  final _cash = TextEditingController();
  final _notes = TextEditingController();
  int? _actual;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _cash.dispose();
    _notes.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_actual == null) {
      setState(() => _error = const ApiException(
            message: 'Isi kas aktual.',
            fieldErrors: {'actual_cash': 'Hitung uang di laci lalu isi jumlahnya.'},
          ));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final shift = await ref
          .read(shiftRepositoryProvider)
          .close(widget.current.shift.id, actualCash: _actual!, notes: _notes.text);
      ref.invalidate(currentShiftProvider);
      if (mounted) Navigator.pop(context, shift);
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
    final expected = widget.current.summary.expectedCash;
    final diff = _actual == null ? null : _actual! - expected;
    return Padding(
      padding: EdgeInsets.fromLTRB(
        AppSpacing.xl, 0, AppSpacing.xl, MediaQuery.of(context).viewInsets.bottom + AppSpacing.xl),
      child: SingleChildScrollView(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text('Tutup shift', style: t.titleLarge),
            const SizedBox(height: AppSpacing.xs),
            Text('Hitung uang tunai di laci, lalu isi jumlahnya.',
                style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
            const SizedBox(height: AppSpacing.lg),
            KeyValueRow(label: 'Kas seharusnya', money: expected),
            const SizedBox(height: AppSpacing.md),
            MoneyField(
              controller: _cash,
              label: 'Kas aktual',
              autofocus: true,
              large: true,
              errorText: _error?.field('actual_cash'),
              onChanged: (v) => setState(() => _actual = _cash.text.isEmpty ? null : v),
            ),
            const SizedBox(height: AppSpacing.md),
            if (diff != null)
              KeyValueRow(
                label: diff == 0 ? 'Selisih (pas)' : (diff > 0 ? 'Selisih (lebih)' : 'Selisih (kurang)'),
                money: diff,
                emphasize: true,
                valueColor: diff < 0 ? AppColors.danger : AppColors.primaryDark,
              ),
            const SizedBox(height: AppSpacing.md),
            TextField(
              controller: _notes,
              decoration: InputDecoration(labelText: 'Catatan (opsional)', errorText: _error?.field('notes')),
            ),
            if (_error != null && _error!.fieldErrors.isEmpty) ...[
              const SizedBox(height: AppSpacing.md),
              Text(_error!.message, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
            ],
            const SizedBox(height: AppSpacing.xl),
            LoadingButton(label: 'Tutup shift', loading: _busy, onPressed: _submit),
          ],
        ),
      ),
    );
  }
}
