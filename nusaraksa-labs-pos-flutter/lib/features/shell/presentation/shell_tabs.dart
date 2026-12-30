import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../auth/domain/user.dart';

enum ShellTab {
  beranda('Beranda', Icons.space_dashboard_outlined, Icons.space_dashboard_rounded),
  kasir('Kasir', Icons.point_of_sale_outlined, Icons.point_of_sale_rounded),
  pesanan('Pesanan', Icons.receipt_long_outlined, Icons.receipt_long_rounded),
  dapur('Dapur', Icons.soup_kitchen_outlined, Icons.soup_kitchen_rounded),
  shift('Shift', Icons.schedule_outlined, Icons.schedule_rounded),
  lainnya('Lainnya', Icons.menu_rounded, Icons.menu_rounded);

  const ShellTab(this.label, this.icon, this.selectedIcon);
  final String label;
  final IconData icon;
  final IconData selectedIcon;
}

/// Tab bawah menurut peran & izin:
/// - pemilik/admin: Beranda, Kasir, Pesanan, Lainnya
/// - kasir: (Beranda bila boleh), Kasir, Pesanan, Shift, Lainnya
/// - dapur: Dapur, Lainnya
List<ShellTab> tabsFor(AppUser user) {
  if (user.isKitchen) {
    return [if (user.can(Perm.viewKitchen)) ShellTab.dapur, ShellTab.lainnya];
  }
  final tabs = <ShellTab>[
    if (user.can(Perm.viewDashboard)) ShellTab.beranda,
    if (user.can(Perm.viewKasir)) ShellTab.kasir,
    if (user.can(Perm.viewOrders)) ShellTab.pesanan,
    if (user.isKasir && user.can(Perm.shiftOperate)) ShellTab.shift,
  ];
  // Peran lain tanpa kasir tapi boleh dapur: tampilkan dapur.
  if (!tabs.contains(ShellTab.kasir) && user.can(Perm.viewKitchen)) tabs.add(ShellTab.dapur);
  tabs.add(ShellTab.lainnya);
  return tabs;
}

/// Tab awal: Kasir bila ada, selain itu tab pertama.
ShellTab initialTab(List<ShellTab> tabs) {
  if (tabs.contains(ShellTab.kasir)) return ShellTab.kasir;
  return tabs.first;
}

/// Tab yang sedang aktif (null = pakai tab awal).
final activeTabProvider = StateProvider<ShellTab?>((ref) => null);
