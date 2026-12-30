import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_config.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/common.dart';

/// Ubah alamat server (untuk ponsel fisik di LAN atau domain produksi).
Future<bool> showServerAddressSheet(BuildContext context) async {
  final saved = await showModalBottomSheet<bool>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    builder: (_) => const _ServerAddressSheet(),
  );
  return saved ?? false;
}

class _ServerAddressSheet extends ConsumerStatefulWidget {
  const _ServerAddressSheet();

  @override
  ConsumerState<_ServerAddressSheet> createState() => _ServerAddressSheetState();
}

class _ServerAddressSheetState extends ConsumerState<_ServerAddressSheet> {
  late final _url = TextEditingController(text: AppConfig.apiUrl);
  bool _testing = false;
  String? _error;
  ({bool ok, String message})? _result;

  @override
  void dispose() {
    _url.dispose();
    super.dispose();
  }

  Future<void> _test() async {
    final invalid = AppConfig.validate(_url.text);
    setState(() {
      _error = invalid;
      _result = null;
    });
    if (invalid != null) return;
    setState(() => _testing = true);
    final r = await ref.read(apiClientProvider).checkServer(AppConfig.normalize(_url.text));
    if (mounted) {
      setState(() {
        _testing = false;
        _result = r;
      });
    }
  }

  Future<void> _save() async {
    final invalid = AppConfig.validate(_url.text);
    if (invalid != null) {
      setState(() => _error = invalid);
      return;
    }
    final url = AppConfig.normalize(_url.text);
    await ref.read(secureStoreProvider).saveApiUrl(url);
    AppConfig.apply(url);
    ref.read(apiClientProvider).setBaseUrl(AppConfig.apiUrl);
    if (mounted) Navigator.pop(context, true);
  }

  Future<void> _reset() async {
    await ref.read(secureStoreProvider).clearApiUrl();
    AppConfig.apply(null);
    ref.read(apiClientProvider).setBaseUrl(AppConfig.apiUrl);
    if (mounted) Navigator.pop(context, true);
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
            Text('Alamat server', style: t.titleLarge),
            const SizedBox(height: AppSpacing.xs),
            Text(
              'Isi alamat server Nusaraksa POS, mis. http://192.168.1.10:8881 di jaringan toko '
              'atau https://domain-anda. Akhiran /api/v1 ditambahkan otomatis.',
              style: t.bodyMedium?.copyWith(color: AppColors.ink2),
            ),
            const SizedBox(height: AppSpacing.lg),
            TextField(
              controller: _url,
              keyboardType: TextInputType.url,
              autocorrect: false,
              decoration: InputDecoration(
                labelText: 'Alamat',
                prefixIcon: const Icon(Icons.dns_outlined),
                errorText: _error,
              ),
              onChanged: (_) => setState(() => _result = null),
            ),
            const SizedBox(height: AppSpacing.sm),
            Text('Bawaan: ${AppConfig.defaultApiUrl}', style: t.bodySmall?.copyWith(color: AppColors.muted)),
            if (_result != null) ...[
              const SizedBox(height: AppSpacing.md),
              NoticeBanner(
                icon: _result!.ok ? Icons.check_circle_outline_rounded : Icons.error_outline_rounded,
                title: _result!.message,
                tone: _result!.ok ? ChipTone.primary : ChipTone.danger,
              ),
            ],
            const SizedBox(height: AppSpacing.xl),
            Row(
              children: [
                Expanded(child: LoadingButton(label: 'Uji koneksi', outlined: true, loading: _testing, onPressed: _test)),
                const SizedBox(width: AppSpacing.sm),
                Expanded(child: FilledButton(onPressed: _save, child: const Text('Simpan'))),
              ],
            ),
            if (AppConfig.isCustomUrl)
              TextButton(onPressed: _reset, child: const Text('Kembalikan ke bawaan')),
          ],
        ),
      ),
    );
  }
}
