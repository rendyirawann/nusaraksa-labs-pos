import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:nusaraksa_pos/core/widgets/common.dart';
import 'package:nusaraksa_pos/core/widgets/searchable_picker_sheet.dart';
import 'package:nusaraksa_pos/features/auth/domain/user.dart';
import 'package:nusaraksa_pos/features/shell/presentation/shell_tabs.dart';

AppUser _user(String role, List<String> perms) =>
    AppUser(id: '1', name: 'Uji', email: 'u@x', role: role, roleLabel: role, permissions: perms.toSet());

void main() {
  test('filterItems mencari label dan subjudul tanpa peduli huruf besar', () {
    final items = ['Meja M01|Dalam', 'Meja M06|Teras'];
    String label(String s) => s.split('|')[0];
    String sub(String s) => s.split('|')[1];
    expect(SearchablePickerSheet.filterItems(items, 'teras', label, sub), ['Meja M06|Teras']);
    expect(SearchablePickerSheet.filterItems(items, 'm0', label, sub).length, 2);
    expect(SearchablePickerSheet.filterItems(items, '', label, sub).length, 2);
  });

  group('tab menurut peran', () {
    test('pemilik', () {
      final u = _user('owner', ['view_dashboard', 'view_kasir', 'view_orders', 'view_kitchen', 'shift.operate']);
      expect(tabsFor(u), [ShellTab.beranda, ShellTab.kasir, ShellTab.pesanan, ShellTab.lainnya]);
    });

    test('kasir', () {
      final u = _user('kasir', ['view_kasir', 'view_orders', 'shift.operate']);
      expect(tabsFor(u), [ShellTab.kasir, ShellTab.pesanan, ShellTab.shift, ShellTab.lainnya]);
      expect(initialTab(tabsFor(u)), ShellTab.kasir);
    });

    test('dapur', () {
      final u = _user('kitchen', ['view_kitchen']);
      expect(tabsFor(u), [ShellTab.dapur, ShellTab.lainnya]);
    });
  });

  testWidgets('MoneyText menampilkan rupiah', (tester) async {
    await tester.pumpWidget(const MaterialApp(home: Scaffold(body: MoneyText(22000))));
    expect(find.text('Rp22.000'), findsOneWidget);
  });

  testWidgets('SearchablePickerSheet menyaring dan mengembalikan pilihan', (tester) async {
    PickerResult<String>? result;
    await tester.pumpWidget(MaterialApp(
      home: Scaffold(
        body: Builder(
          builder: (context) => TextButton(
            onPressed: () async {
              result = await SearchablePickerSheet.show<String>(
                context,
                title: 'Pilih',
                items: const ['Kopi', 'Non-kopi', 'Camilan'],
                labelOf: (s) => s,
              );
            },
            child: const Text('buka'),
          ),
        ),
      ),
    ));
    await tester.tap(find.text('buka'));
    await tester.pumpAndSettle();
    await tester.enterText(find.byType(TextField), 'cam');
    await tester.pumpAndSettle();
    expect(find.text('Kopi'), findsNothing);
    await tester.tap(find.text('Camilan'));
    await tester.pumpAndSettle();
    expect(result?.value, 'Camilan');
  });
}
