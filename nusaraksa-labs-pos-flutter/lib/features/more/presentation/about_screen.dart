import 'package:flutter/material.dart';
import 'package:package_info_plus/package_info_plus.dart';

import '../../../core/config/app_config.dart';
import '../../../core/theme/app_colors.dart';
import '../../../core/theme/app_theme.dart';
import '../../../core/widgets/brand_logo.dart';
import '../../../core/widgets/common.dart';

class AboutScreen extends StatelessWidget {
  const AboutScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final t = Theme.of(context).textTheme;
    return Scaffold(
      appBar: AppBar(title: const Text('Tentang aplikasi')),
      body: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        children: [
          const SizedBox(height: AppSpacing.xl),
          const Center(child: BrandLogo.mark(height: 72)),
          const SizedBox(height: AppSpacing.lg),
          Center(child: Text(AppConfig.appName, style: t.titleLarge)),
          Center(
            child: FutureBuilder<PackageInfo>(
              future: PackageInfo.fromPlatform(),
              builder: (context, snap) => Text(
                snap.hasData ? 'Versi ${snap.data!.version} (${snap.data!.buildNumber})' : 'Versi …',
                style: t.bodyMedium?.copyWith(color: AppColors.ink2),
              ),
            ),
          ),
          const SizedBox(height: AppSpacing.xl),
          SectionCard(
            child: Column(
              children: [
                const KeyValueRow(label: 'Pengembang', value: 'Nusaraksa Labs'),
                KeyValueRow(label: 'Server', value: AppConfig.apiUrl),
              ],
            ),
          ),
          const SizedBox(height: AppSpacing.md),
          SectionCard(
            padding: EdgeInsets.zero,
            child: ListTile(
              leading: const Icon(Icons.description_outlined),
              title: const Text('Lisensi pihak ketiga'),
              trailing: const Icon(Icons.chevron_right_rounded, color: AppColors.muted),
              onTap: () => showLicensePage(context: context, applicationName: AppConfig.appName),
            ),
          ),
        ],
      ),
    );
  }
}
