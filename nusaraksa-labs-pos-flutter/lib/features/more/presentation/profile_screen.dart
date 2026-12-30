import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/network/api_exception.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../auth/data/auth_repository.dart';
import '../../auth/presentation/auth_controller.dart';

class ProfileScreen extends ConsumerStatefulWidget {
  const ProfileScreen({super.key});

  @override
  ConsumerState<ProfileScreen> createState() => _ProfileScreenState();
}

class _ProfileScreenState extends ConsumerState<ProfileScreen> {
  late final TextEditingController _name;
  late final TextEditingController _wa;
  bool _busy = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    final u = ref.read(currentUserProvider);
    _name = TextEditingController(text: u?.name ?? '');
    _wa = TextEditingController(text: u?.noWa ?? '');
  }

  @override
  void dispose() {
    _name.dispose();
    _wa.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final user = await ref.read(authRepositoryProvider).updateProfile(
            name: _name.text.trim(),
            noWa: _wa.text.trim().isEmpty ? null : _wa.text.trim(),
          );
      // Server mungkin tidak mengirim ulang izin; pertahankan yang lama.
      final current = ref.read(currentUserProvider);
      ref.read(authControllerProvider.notifier).updateUser(
            user.permissions.isEmpty && current != null ? current.copyWith(name: user.name, noWa: user.noWa) : user,
          );
      if (mounted) showSnack(context, 'Profil disimpan.');
    } on ApiException catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final u = ref.watch(currentUserProvider);
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(title: const Text('Profil')),
      body: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: [
          SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                KeyValueRow(label: 'Email', value: u?.email),
                KeyValueRow(label: 'Peran', value: u?.roleLabel),
                const SizedBox(height: AppSpacing.lg),
                TextField(
                  controller: _name,
                  textCapitalization: TextCapitalization.words,
                  decoration: InputDecoration(labelText: 'Nama', errorText: _error?.field('name')),
                ),
                const SizedBox(height: AppSpacing.md),
                TextField(
                  controller: _wa,
                  keyboardType: TextInputType.phone,
                  decoration: InputDecoration(labelText: 'Nomor WhatsApp', errorText: _error?.field('no_wa')),
                ),
                if (_error != null && _error!.fieldErrors.isEmpty) ...[
                  const SizedBox(height: AppSpacing.md),
                  Text(_error!.message, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
                ],
                const SizedBox(height: AppSpacing.xl),
                LoadingButton(label: 'Simpan', loading: _busy, onPressed: _save),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class ChangePasswordScreen extends ConsumerStatefulWidget {
  const ChangePasswordScreen({super.key});

  @override
  ConsumerState<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends ConsumerState<ChangePasswordScreen> {
  final _current = TextEditingController();
  final _new = TextEditingController();
  final _confirm = TextEditingController();
  bool _busy = false;
  bool _show = false;
  ApiException? _error;

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    if (_new.text != _confirm.text) {
      setState(() => _error = const ApiException(
            message: 'Konfirmasi tidak cocok.',
            fieldErrors: {'password_confirmation': 'Konfirmasi kata sandi tidak cocok.'},
          ));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await ref.read(authRepositoryProvider).changePassword(
            current: _current.text,
            password: _new.text,
            confirmation: _confirm.text,
          );
      if (!mounted) return;
      showSnack(context, 'Kata sandi diganti.');
      Navigator.pop(context);
    } on ApiException catch (e) {
      setState(() => _error = e);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    InputDecoration deco(String label, String field) => InputDecoration(
          labelText: label,
          errorText: _error?.field(field),
        );
    return Scaffold(
      appBar: AppBar(title: const Text('Ganti kata sandi')),
      body: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: [
          SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                TextField(controller: _current, obscureText: !_show, decoration: deco('Kata sandi sekarang', 'current_password')),
                const SizedBox(height: AppSpacing.md),
                TextField(controller: _new, obscureText: !_show, decoration: deco('Kata sandi baru', 'password')),
                const SizedBox(height: AppSpacing.md),
                TextField(
                  controller: _confirm,
                  obscureText: !_show,
                  decoration: deco('Ulangi kata sandi baru', 'password_confirmation'),
                ),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  controlAffinity: ListTileControlAffinity.leading,
                  value: _show,
                  onChanged: (v) => setState(() => _show = v ?? false),
                  title: const Text('Tampilkan kata sandi'),
                ),
                if (_error != null && _error!.fieldErrors.isEmpty)
                  Text(_error!.message, style: t.bodyMedium?.copyWith(color: AppColors.danger)),
                const SizedBox(height: AppSpacing.md),
                LoadingButton(label: 'Simpan', loading: _busy, onPressed: _save),
              ],
            ),
          ),
        ],
      ),
    );
  }
}
