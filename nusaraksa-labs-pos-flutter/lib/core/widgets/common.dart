import 'package:flutter/material.dart';

import '../network/api_exception.dart';
import '../theme/app_colors.dart';
import '../theme/app_theme.dart';
import '../utils/formatters.dart';

/// Kartu putih bergaris tipis — wadah utama hampir semua konten.
class SectionCard extends StatelessWidget {
  const SectionCard({
    super.key,
    required this.child,
    this.padding = const EdgeInsets.all(AppSpacing.lg),
    this.onTap,
    this.color,
  });

  final Widget child;
  final EdgeInsetsGeometry padding;
  final VoidCallback? onTap;
  final Color? color;

  @override
  Widget build(BuildContext context) {
    return Material(
      color: color ?? AppColors.surface,
      shape: const RoundedRectangleBorder(
        borderRadius: AppRadius.card,
        side: BorderSide(color: AppColors.line),
      ),
      clipBehavior: Clip.antiAlias,
      child: InkWell(
        onTap: onTap,
        child: Padding(padding: padding, child: child),
      ),
    );
  }
}

/// Judul bagian kecil di atas kartu.
class SectionTitle extends StatelessWidget {
  const SectionTitle(this.text, {super.key, this.trailing});

  final String text;
  final Widget? trailing;

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: const EdgeInsets.only(bottom: AppSpacing.sm, top: AppSpacing.xs),
      child: Row(
        children: [
          Expanded(child: Text(text, style: Theme.of(context).textTheme.titleSmall)),
          ?trailing,
        ],
      ),
    );
  }
}

/// Teks rupiah dengan digit tabular.
class MoneyText extends StatelessWidget {
  const MoneyText(
    this.value, {
    super.key,
    this.size = 15,
    this.weight = FontWeight.w600,
    this.color = AppColors.ink,
    this.textAlign,
  });

  final num value;
  final double size;
  final FontWeight weight;
  final Color color;
  final TextAlign? textAlign;

  @override
  Widget build(BuildContext context) {
    return Text(
      rupiah(value),
      textAlign: textAlign,
      maxLines: 1,
      overflow: TextOverflow.ellipsis,
      style: AppTheme.money(size: size, weight: weight, color: color),
    );
  }
}

enum ChipTone { neutral, primary, waiting, danger }

/// Label status kecil. `waiting` memakai titik kunyit (menunggu uang).
class StatusChip extends StatelessWidget {
  const StatusChip(this.label, {super.key, this.tone = ChipTone.neutral});

  final String label;
  final ChipTone tone;

  @override
  Widget build(BuildContext context) {
    final (bg, fg) = switch (tone) {
      ChipTone.neutral => (AppColors.surfaceAlt, AppColors.ink2),
      ChipTone.primary => (AppColors.primarySoft, AppColors.primaryDark),
      ChipTone.waiting => (AppColors.surfaceAlt, AppColors.ink),
      ChipTone.danger => (AppColors.dangerSoft, AppColors.danger),
    };
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: AppRadius.pill),
      child: Row(
        mainAxisSize: MainAxisSize.min,
        children: [
          if (tone == ChipTone.waiting) ...[
            Container(
              width: 7,
              height: 7,
              decoration: const BoxDecoration(color: AppColors.accent, shape: BoxShape.circle),
            ),
            const SizedBox(width: 6),
          ],
          Flexible(
            child: Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: Theme.of(context).textTheme.labelMedium?.copyWith(color: fg),
            ),
          ),
        ],
      ),
    );
  }
}

/// Keadaan kosong yang tenang: ikon, judul, keterangan, aksi opsional.
class EmptyState extends StatelessWidget {
  const EmptyState({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.action,
  });

  final IconData icon;
  final String title;
  final String? message;
  final Widget? action;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(AppSpacing.xxl),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 56,
              height: 56,
              decoration: const BoxDecoration(color: AppColors.surfaceAlt, shape: BoxShape.circle),
              child: Icon(icon, color: AppColors.ink2),
            ),
            const SizedBox(height: AppSpacing.lg),
            Text(title, style: t.titleMedium, textAlign: TextAlign.center),
            if (message != null) ...[
              const SizedBox(height: AppSpacing.xs),
              Text(
                message!,
                style: t.bodyMedium?.copyWith(color: AppColors.ink2),
                textAlign: TextAlign.center,
              ),
            ],
            if (action != null) ...[const SizedBox(height: AppSpacing.lg), action!],
          ],
        ),
      ),
    );
  }
}

/// Tampilan galat dengan tombol "Coba lagi".
class ErrorView extends StatelessWidget {
  const ErrorView({super.key, required this.error, this.onRetry});

  final Object error;
  final VoidCallback? onRetry;

  @override
  Widget build(BuildContext context) {
    final ex = error is ApiException ? error as ApiException : null;
    final icon = ex == null
        ? Icons.error_outline_rounded
        : ex.isNetwork
            ? Icons.wifi_off_rounded
            : ex.isForbidden
                ? Icons.lock_outline_rounded
                : Icons.error_outline_rounded;
    return EmptyState(
      icon: icon,
      title: ex?.isForbidden == true ? 'Tidak ada akses' : 'Gagal memuat data',
      message: errorMessage(error),
      action: onRetry == null
          ? null
          : OutlinedButton.icon(
              onPressed: onRetry,
              icon: const Icon(Icons.refresh_rounded),
              label: const Text('Coba lagi'),
            ),
    );
  }
}

String errorMessage(Object error) {
  if (error is ApiException) return error.message;
  return 'Terjadi kesalahan tak terduga. Coba lagi.';
}

/// Baris label–nilai untuk rincian (subtotal, pajak, dll).
class KeyValueRow extends StatelessWidget {
  const KeyValueRow({
    super.key,
    required this.label,
    this.value,
    this.money,
    this.emphasize = false,
    this.valueColor,
  });

  final String label;
  final String? value;
  final num? money;
  final bool emphasize;
  final Color? valueColor;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final labelStyle = emphasize
        ? t.titleMedium
        : t.bodyMedium?.copyWith(color: AppColors.ink2);
    return Padding(
      padding: const EdgeInsets.symmetric(vertical: 3),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(child: Text(label, style: labelStyle)),
          const SizedBox(width: AppSpacing.md),
          if (money != null)
            MoneyText(
              money!,
              size: emphasize ? 18 : 14,
              weight: emphasize ? FontWeight.w700 : FontWeight.w500,
              color: valueColor ?? AppColors.ink,
            )
          else
            Expanded(
              child: Text(
                value ?? '-',
                textAlign: TextAlign.right,
                style: (emphasize ? t.titleMedium : t.bodyMedium)?.copyWith(color: valueColor),
              ),
            ),
        ],
      ),
    );
  }
}

/// Banner tenang di atas konten (mis. masa aktif toko berakhir).
class NoticeBanner extends StatelessWidget {
  const NoticeBanner({
    super.key,
    required this.icon,
    required this.title,
    this.message,
    this.action,
    this.tone = ChipTone.neutral,
  });

  final IconData icon;
  final String title;
  final String? message;
  final Widget? action;
  final ChipTone tone;

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    final (bg, fg) = switch (tone) {
      ChipTone.danger => (AppColors.dangerSoft, AppColors.danger),
      ChipTone.primary => (AppColors.primarySoft, AppColors.primaryDark),
      _ => (AppColors.surfaceAlt, AppColors.ink2),
    };
    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(AppSpacing.lg, AppSpacing.md, AppSpacing.sm, AppSpacing.md),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: AppRadius.field,
        border: Border.all(color: AppColors.line),
      ),
      child: Row(
        children: [
          Icon(icon, color: fg, size: 22),
          const SizedBox(width: AppSpacing.md),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(title, style: t.titleSmall?.copyWith(color: AppColors.ink)),
                if (message != null)
                  Text(message!, style: t.bodySmall?.copyWith(color: AppColors.ink2)),
              ],
            ),
          ),
          ?action,
        ],
      ),
    );
  }
}

/// Tombol utama dengan status memuat.
class LoadingButton extends StatelessWidget {
  const LoadingButton({
    super.key,
    required this.label,
    required this.onPressed,
    this.loading = false,
    this.icon,
    this.outlined = false,
  });

  final String label;
  final VoidCallback? onPressed;
  final bool loading;
  final IconData? icon;
  final bool outlined;

  @override
  Widget build(BuildContext context) {
    final child = loading
        ? SizedBox(
            width: 22,
            height: 22,
            child: CircularProgressIndicator(
              strokeWidth: 2.4,
              color: outlined ? AppColors.primary : Colors.white,
            ),
          )
        : Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[Icon(icon, size: 20), const SizedBox(width: AppSpacing.sm)],
              Flexible(child: Text(label, overflow: TextOverflow.ellipsis)),
            ],
          );
    final action = loading ? null : onPressed;
    final button = outlined
        ? OutlinedButton(onPressed: action, child: child)
        : FilledButton(
            onPressed: action,
            style: loading
                ? FilledButton.styleFrom(
                    disabledBackgroundColor: AppColors.primary,
                    disabledForegroundColor: Colors.white,
                  )
                : null,
            child: child,
          );
    return Semantics(button: true, label: loading ? '$label, sedang diproses' : null, child: button);
  }
}
