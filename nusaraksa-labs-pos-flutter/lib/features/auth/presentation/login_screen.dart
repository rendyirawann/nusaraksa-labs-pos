import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../core/config/app_config.dart';
import '../../../core/network/api_exception.dart';
import '../../../core/providers.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/brand_logo.dart';
import '../../../core/widgets/common.dart';
import '../../../core/widgets/feedback.dart';
import '../../more/presentation/server_address_sheet.dart';
import 'auth_controller.dart';

class LoginScreen extends ConsumerStatefulWidget {
  const LoginScreen({super.key});

  @override
  ConsumerState<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends ConsumerState<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  final _passwordFocus = FocusNode();
  bool _obscure = true;
  bool _busy = false;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    ref.read(secureStoreProvider).readLastEmail().then((e) {
      if (e != null && mounted && _email.text.isEmpty) _email.text = e;
    });
  }

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    _passwordFocus.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    final local = <String, String>{
      if (_email.text.trim().isEmpty) 'email': 'Email wajib diisi.',
      if (_password.text.isEmpty) 'password': 'Kata sandi wajib diisi.',
    };
    if (local.isNotEmpty) {
      setState(() => _error = ApiException(message: '', fieldErrors: local));
      return;
    }
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _error = null;
    });
    final err = await ref.read(authControllerProvider.notifier).login(_email.text, _password.text);
    if (!mounted) return;
    setState(() {
      _busy = false;
      _error = err;
    });
  }

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final sessionNote = ref.watch(authControllerProvider.select((s) => s.error));
    final general = _error != null && _error!.fieldErrors.isEmpty && _error!.message.isNotEmpty
        ? _error!.message
        : null;

    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(AppSpacing.xl),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: AutofillGroup(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Align(alignment: Alignment.centerLeft, child: BrandLogo.wordmark(height: 44)),
                    const SizedBox(height: AppSpacing.xxxl),
                    Text('Masuk', style: t.headlineSmall),
                    const SizedBox(height: AppSpacing.xs),
                    Text('Gunakan akun yang dibuat pemilik toko.',
                        style: t.bodyMedium?.copyWith(color: AppColors.ink2)),
                    const SizedBox(height: AppSpacing.xl),
                    if (sessionNote != null && _error == null) ...[
                      NoticeBanner(icon: Icons.info_outline_rounded, title: sessionNote),
                      const SizedBox(height: AppSpacing.lg),
                    ],
                    TextField(
                      controller: _email,
                      keyboardType: TextInputType.emailAddress,
                      autocorrect: false,
                      textInputAction: TextInputAction.next,
                      autofillHints: const [AutofillHints.email, AutofillHints.username],
                      onSubmitted: (_) => _passwordFocus.requestFocus(),
                      decoration: InputDecoration(
                        labelText: 'Email',
                        prefixIcon: const Icon(Icons.mail_outline_rounded),
                        errorText: _error?.field('email'),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.md),
                    TextField(
                      controller: _password,
                      focusNode: _passwordFocus,
                      obscureText: _obscure,
                      textInputAction: TextInputAction.done,
                      autofillHints: const [AutofillHints.password],
                      onSubmitted: (_) => _submit(),
                      decoration: InputDecoration(
                        labelText: 'Kata sandi',
                        prefixIcon: const Icon(Icons.lock_outline_rounded),
                        errorText: _error?.field('password'),
                        suffixIcon: IconButton(
                          tooltip: _obscure ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi',
                          icon: Icon(_obscure ? Icons.visibility_outlined : Icons.visibility_off_outlined),
                          onPressed: () => setState(() => _obscure = !_obscure),
                        ),
                      ),
                    ),
                    if (general != null) ...[
                      const SizedBox(height: AppSpacing.md),
                      NoticeBanner(icon: Icons.error_outline_rounded, title: general, tone: ChipTone.danger),
                    ],
                    const SizedBox(height: AppSpacing.xl),
                    LoadingButton(label: 'Masuk', loading: _busy, onPressed: _submit),
                    const SizedBox(height: AppSpacing.xl),
                    Center(
                      child: TextButton.icon(
                        onPressed: () async {
                          final saved = await showServerAddressSheet(context);
                          if (saved && context.mounted) {
                            setState(() {});
                            showSnack(context, 'Alamat server disimpan.');
                          }
                        },
                        icon: const Icon(Icons.dns_outlined, size: 18),
                        label: const Text('Alamat server'),
                      ),
                    ),
                    Center(
                      child: Text(
                        AppConfig.apiUrl,
                        textAlign: TextAlign.center,
                        style: t.bodySmall?.copyWith(color: AppColors.muted),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
