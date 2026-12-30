import 'dart:async';

import 'package:flutter/material.dart';

import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import 'common.dart';

/// Hasil pemilihan. `value == null` berarti pengguna memilih "kosongkan".
/// Bila sheet ditutup tanpa memilih, [SearchablePickerSheet.show] mengembalikan null.
class PickerResult<T> {
  const PickerResult(this.value);
  final T? value;
}

/// Aksi tambahan di bawah kolom cari, mis. "Tambah pelanggan baru".
class PickerCreateAction<T> {
  const PickerCreateAction({required this.label, required this.onCreate, this.icon = Icons.add_rounded});

  final String label;
  final IconData icon;

  /// Menerima teks pencarian saat ini, mengembalikan item baru atau null.
  final Future<T?> Function(BuildContext context, String query) onCreate;
}

/// Pemilih serbaguna dengan pencarian — dipakai untuk SEMUA pilihan di
/// aplikasi (meja, pelanggan, kategori, kategori pengeluaran, dll).
///
/// Sumber data bisa statis ([items], disaring lokal) atau dinamis ([loader],
/// dipanggil ulang setiap kata kunci berubah).
class SearchablePickerSheet<T> extends StatefulWidget {
  const SearchablePickerSheet({
    super.key,
    required this.title,
    required this.labelOf,
    this.items,
    this.loader,
    this.subtitleOf,
    this.trailingOf,
    this.enabledOf,
    this.selected,
    this.equals,
    this.searchHint = 'Cari',
    this.emptyText = 'Tidak ada yang cocok.',
    this.clearLabel,
    this.createAction,
  }) : assert(items != null || loader != null);

  final String title;
  final String Function(T) labelOf;
  final List<T>? items;
  final Future<List<T>> Function(String query)? loader;
  final String? Function(T)? subtitleOf;
  final Widget? Function(T)? trailingOf;
  final bool Function(T)? enabledOf;
  final T? selected;
  final bool Function(T a, T b)? equals;
  final String searchHint;
  final String emptyText;

  /// Bila diisi, muncul pilihan teratas untuk mengosongkan nilai.
  final String? clearLabel;
  final PickerCreateAction<T>? createAction;

  static Future<PickerResult<T>?> show<T>(
    BuildContext context, {
    required String title,
    required String Function(T) labelOf,
    List<T>? items,
    Future<List<T>> Function(String query)? loader,
    String? Function(T)? subtitleOf,
    Widget? Function(T)? trailingOf,
    bool Function(T)? enabledOf,
    T? selected,
    bool Function(T a, T b)? equals,
    String searchHint = 'Cari',
    String emptyText = 'Tidak ada yang cocok.',
    String? clearLabel,
    PickerCreateAction<T>? createAction,
  }) {
    return showModalBottomSheet<PickerResult<T>>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      builder: (_) => SearchablePickerSheet<T>(
        title: title,
        labelOf: labelOf,
        items: items,
        loader: loader,
        subtitleOf: subtitleOf,
        trailingOf: trailingOf,
        enabledOf: enabledOf,
        selected: selected,
        equals: equals,
        searchHint: searchHint,
        emptyText: emptyText,
        clearLabel: clearLabel,
        createAction: createAction,
      ),
    );
  }

  /// Penyaring lokal — diekspos untuk pengujian.
  static List<T> filterItems<T>(
    List<T> items,
    String query,
    String Function(T) labelOf, [
    String? Function(T)? subtitleOf,
  ]) {
    final q = query.trim().toLowerCase();
    if (q.isEmpty) return items;
    return items.where((e) {
      final label = labelOf(e).toLowerCase();
      final sub = subtitleOf?.call(e)?.toLowerCase() ?? '';
      return label.contains(q) || sub.contains(q);
    }).toList(growable: false);
  }

  @override
  State<SearchablePickerSheet<T>> createState() => _SearchablePickerSheetState<T>();
}

class _SearchablePickerSheetState<T> extends State<SearchablePickerSheet<T>> {
  final _search = TextEditingController();
  Timer? _debounce;
  List<T> _remote = const [];
  bool _loading = false;
  Object? _error;
  int _requestId = 0;

  @override
  void initState() {
    super.initState();
    if (widget.loader != null) _load('');
  }

  @override
  void dispose() {
    _debounce?.cancel();
    _search.dispose();
    super.dispose();
  }

  void _onChanged(String q) {
    if (widget.loader == null) {
      setState(() {});
      return;
    }
    _debounce?.cancel();
    _debounce = Timer(const Duration(milliseconds: 300), () => _load(q));
  }

  Future<void> _load(String q) async {
    final id = ++_requestId;
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final result = await widget.loader!(q.trim());
      if (!mounted || id != _requestId) return;
      setState(() {
        _remote = result;
        _loading = false;
      });
    } catch (e) {
      if (!mounted || id != _requestId) return;
      setState(() {
        _error = e;
        _loading = false;
      });
    }
  }

  bool _isSelected(T item) {
    final sel = widget.selected;
    if (sel == null) return false;
    return widget.equals?.call(item, sel) ?? item == sel;
  }

  List<T> get _visible => widget.loader != null
      ? _remote
      : SearchablePickerSheet.filterItems(widget.items!, _search.text, widget.labelOf, widget.subtitleOf);

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final media = MediaQuery.of(context);
    final items = _visible;
    final create = widget.createAction;

    return Padding(
      padding: EdgeInsets.only(bottom: media.viewInsets.bottom),
      child: ConstrainedBox(
        constraints: BoxConstraints(maxHeight: media.size.height * 0.85),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(AppSpacing.xl, 0, AppSpacing.sm, AppSpacing.sm),
              child: Row(
                children: [
                  Expanded(child: Text(widget.title, style: t.titleMedium)),
                  IconButton(
                    tooltip: 'Tutup',
                    icon: const Icon(Icons.close_rounded),
                    onPressed: () => Navigator.pop(context),
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: AppSpacing.lg),
              child: TextField(
                controller: _search,
                autofocus: false,
                onChanged: _onChanged,
                textInputAction: TextInputAction.search,
                decoration: InputDecoration(
                  hintText: widget.searchHint,
                  prefixIcon: const Icon(Icons.search_rounded),
                  suffixIcon: _search.text.isEmpty
                      ? null
                      : IconButton(
                          tooltip: 'Hapus pencarian',
                          icon: const Icon(Icons.close_rounded),
                          onPressed: () {
                            _search.clear();
                            _onChanged('');
                          },
                        ),
                ),
              ),
            ),
            const SizedBox(height: AppSpacing.sm),
            if (_loading) const LinearProgressIndicator(minHeight: 2) else const SizedBox(height: 2),
            Flexible(
              child: ListView(
                shrinkWrap: true,
                padding: const EdgeInsets.only(bottom: AppSpacing.lg),
                children: [
                  if (create != null)
                    ListTile(
                      leading: Icon(create.icon, color: AppColors.primary),
                      title: Text(
                        _search.text.trim().isEmpty
                            ? create.label
                            : '${create.label}: "${_search.text.trim()}"',
                        style: t.bodyLarge?.copyWith(color: AppColors.primary, fontWeight: FontWeight.w600),
                      ),
                      onTap: () async {
                        final created = await create.onCreate(context, _search.text.trim());
                        if (created != null && context.mounted) {
                          Navigator.pop(context, PickerResult<T>(created));
                        }
                      },
                    ),
                  if (widget.clearLabel != null)
                    ListTile(
                      leading: const Icon(Icons.remove_circle_outline_rounded),
                      title: Text(widget.clearLabel!),
                      trailing: widget.selected == null
                          ? const Icon(Icons.check_rounded, color: AppColors.primary)
                          : null,
                      onTap: () => Navigator.pop(context, PickerResult<T>(null)),
                    ),
                  if (_error != null)
                    Padding(
                      padding: const EdgeInsets.all(AppSpacing.lg),
                      child: Text(errorMessage(_error!), style: t.bodyMedium?.copyWith(color: AppColors.danger)),
                    )
                  else if (items.isEmpty && !_loading)
                    Padding(
                      padding: const EdgeInsets.all(AppSpacing.xl),
                      child: Text(
                        widget.emptyText,
                        textAlign: TextAlign.center,
                        style: t.bodyMedium?.copyWith(color: AppColors.ink2),
                      ),
                    ),
                  for (final item in items) _tile(item, t),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _tile(T item, TextTheme t) {
    final enabled = widget.enabledOf?.call(item) ?? true;
    final selected = _isSelected(item);
    final subtitle = widget.subtitleOf?.call(item);
    final trailing = widget.trailingOf?.call(item);
    return ListTile(
      enabled: enabled,
      selected: selected,
      selectedColor: AppColors.primaryDark,
      selectedTileColor: AppColors.primarySoft,
      title: Text(widget.labelOf(item)),
      subtitle: subtitle == null ? null : Text(subtitle),
      trailing: selected
          ? const Icon(Icons.check_rounded, color: AppColors.primary)
          : trailing,
      onTap: () => Navigator.pop(context, PickerResult<T>(item)),
    );
  }
}

/// Kolom isian yang membuka [SearchablePickerSheet] saat diketuk —
/// pengganti DropdownButton.
class PickerField extends StatelessWidget {
  const PickerField({
    super.key,
    required this.label,
    required this.valueText,
    required this.onTap,
    this.icon,
    this.errorText,
    this.placeholder = 'Pilih',
  });

  final String label;
  final String? valueText;
  final VoidCallback? onTap;
  final IconData? icon;
  final String? errorText;
  final String placeholder;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final empty = valueText == null || valueText!.isEmpty;
    return Semantics(
      button: true,
      label: '$label: ${empty ? placeholder : valueText}',
      excludeSemantics: true,
      child: InkWell(
        onTap: onTap,
        borderRadius: AppRadius.field,
        child: InputDecorator(
          isEmpty: false,
          decoration: InputDecoration(
            labelText: label,
            errorText: errorText,
            enabled: onTap != null,
            prefixIcon: icon == null ? null : Icon(icon),
            suffixIcon: const Icon(Icons.unfold_more_rounded),
          ),
          child: Text(
            empty ? placeholder : valueText!,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: t.bodyLarge?.copyWith(color: empty ? AppColors.muted : AppColors.ink),
          ),
        ),
      ),
    );
  }
}
