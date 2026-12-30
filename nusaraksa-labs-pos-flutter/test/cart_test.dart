import 'package:flutter_test/flutter_test.dart';
import 'package:nusaraksa_pos/features/catalog/domain/catalog.dart';
import 'package:nusaraksa_pos/features/pos/domain/cart.dart';

void main() {
  const shot = ProductAddon(id: 7, name: 'Extra shot', price: 6000);
  const cappuccino = Product(id: 3, name: 'Cappuccino', price: 26000, addons: [shot]);
  const croissant = Product(id: 12, name: 'Croissant', price: 28000);

  test('subtotal baris memasukkan addon', () {
    const line = CartLine(key: 'a', product: cappuccino, quantity: 2, addons: [shot]);
    expect(line.unitPrice, 32000);
    expect(line.subtotal, 64000);
    expect(line.toPayload(), {
      'product_id': 3,
      'quantity': 2,
      'addon_ids': [7],
    });
  });

  test('baris sama hanya bila addon & catatan sama', () {
    const line = CartLine(key: 'a', product: cappuccino, quantity: 1, addons: [shot], notes: 'less ice');
    expect(line.sameAs(cappuccino, const [shot], 'less ice'), isTrue);
    expect(line.sameAs(cappuccino, const [], 'less ice'), isFalse);
    expect(line.sameAs(cappuccino, const [shot], null), isFalse);
  });

  test('ringkasan keranjang', () {
    const state = CartState(lines: [
      CartLine(key: 'a', product: cappuccino, quantity: 1, addons: [shot]),
      CartLine(key: 'b', product: croissant, quantity: 2),
    ]);
    expect(state.itemCount, 3);
    expect(state.subtotal, 32000 + 56000);
    expect(state.quantityOf(12), 2);
  });

  group('CartEstimate', () {
    test('pajak 10% tanpa layanan', () {
      final e = CartEstimate.compute(subtotal: 48000, taxPercent: 10);
      expect(e.tax, 4800);
      expect(e.total, 52800);
    });

    test('diskon, layanan, lalu pajak', () {
      final e = CartEstimate.compute(subtotal: 100000, discount: 10000, servicePercent: 5, taxPercent: 10);
      expect(e.serviceCharge, 4500);
      expect(e.tax, 9450);
      expect(e.total, 90000 + 4500 + 9450);
    });

    test('diskon melebihi subtotal tidak membuat total negatif', () {
      final e = CartEstimate.compute(subtotal: 10000, discount: 20000, taxPercent: 10);
      expect(e.total, 0);
    });
  });
}

