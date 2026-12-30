import 'package:flutter/material.dart';
import 'package:skeletonizer/skeletonizer.dart';

import '../theme/app_theme.dart';
import 'common.dart';

/// Kerangka daftar kartu, menyerupai kartu asli agar tidak ada lompatan.
class ListSkeleton extends StatelessWidget {
  const ListSkeleton({super.key, this.count = 6, this.padding = const EdgeInsets.all(AppSpacing.lg)});

  final int count;
  final EdgeInsetsGeometry padding;

  @override
  Widget build(BuildContext context) {
    return Skeletonizer(
      child: ListView.separated(
        padding: padding,
        physics: const NeverScrollableScrollPhysics(),
        itemCount: count,
        separatorBuilder: (_, _) => const SizedBox(height: AppSpacing.md),
        itemBuilder: (_, _) => const SectionCard(
          child: Row(
            children: [
              Bone.square(size: 44),
              SizedBox(width: AppSpacing.md),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text('INV-000000-0000 · Pelanggan'),
                    SizedBox(height: 6),
                    Text('Makan di tempat · 12.00'),
                  ],
                ),
              ),
              Text('Rp00.000'),
            ],
          ),
        ),
      ),
    );
  }
}

/// Kerangka grid produk kasir.
class GridSkeleton extends StatelessWidget {
  const GridSkeleton({super.key, this.count = 9});

  final int count;

  @override
  Widget build(BuildContext context) {
    return Skeletonizer(
      child: GridView.builder(
        padding: const EdgeInsets.all(AppSpacing.lg),
        physics: const NeverScrollableScrollPhysics(),
        gridDelegate: const SliverGridDelegateWithMaxCrossAxisExtent(
          maxCrossAxisExtent: 200,
          mainAxisExtent: 112,
          mainAxisSpacing: AppSpacing.md,
          crossAxisSpacing: AppSpacing.md,
        ),
        itemCount: count,
        itemBuilder: (_, _) => const SectionCard(
          padding: EdgeInsets.all(AppSpacing.md),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text('Nama produk contoh'),
              SizedBox(height: 4),
              Text('Kategori'),
              Spacer(),
              Text('Rp00.000'),
            ],
          ),
        ),
      ),
    );
  }
}

/// Kerangka beranda.
class DashboardSkeleton extends StatelessWidget {
  const DashboardSkeleton({super.key});

  @override
  Widget build(BuildContext context) {
    return Skeletonizer(
      child: ListView(
        padding: const EdgeInsets.all(AppSpacing.lg),
        physics: const NeverScrollableScrollPhysics(),
        children: const [
          SectionCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text('Pendapatan hari ini'),
                SizedBox(height: 8),
                Text('Rp0.000.000', style: TextStyle(fontSize: 28)),
                SizedBox(height: 16),
                Text('Target harian tercapai 00%'),
              ],
            ),
          ),
          SizedBox(height: AppSpacing.md),
          Row(
            children: [
              Expanded(child: SectionCard(child: Text('Pesanan\n00'))),
              SizedBox(width: AppSpacing.md),
              Expanded(child: SectionCard(child: Text('Rata-rata\nRp00.000'))),
            ],
          ),
          SizedBox(height: AppSpacing.md),
          SectionCard(child: SizedBox(height: 160)),
        ],
      ),
    );
  }
}
