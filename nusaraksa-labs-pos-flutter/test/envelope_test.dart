import 'package:flutter_test/flutter_test.dart';
import 'package:nusaraksa_pos/core/domain/enum_value.dart';
import 'package:nusaraksa_pos/core/network/envelope.dart';
import 'package:nusaraksa_pos/features/orders/domain/order.dart';

void main() {
  test('envelope berhasil dengan meta halaman', () {
    final env = ApiEnvelope.parse({
      'status': 'success',
      'message': 'OK',
      'data': [1, 2],
      'meta': {'current_page': 1, 'last_page': 4, 'per_page': 20, 'total': 73},
    }, statusCode: 200);
    expect(env.ok, isTrue);
    expect(env.data, [1, 2]);
    expect(env.meta!.hasMore, isTrue);
    expect(env.meta!.total, 73);
  });

  test('envelope 422 membawa galat per kolom', () {
    final env = ApiEnvelope.parse({
      'status': 'error',
      'message': 'Data yang dikirim belum valid.',
      'errors': {
        'email': ['Email wajib diisi.', 'lainnya'],
        'password': 'Kata sandi salah.',
      },
    }, statusCode: 422);
    expect(env.ok, isFalse);
    final ex = env.toException(422);
    expect(ex.isValidation, isTrue);
    expect(ex.field('email'), 'Email wajib diisi.');
    expect(ex.field('password'), 'Kata sandi salah.');
    expect(ex.message, 'Data yang dikirim belum valid.');
  });

  test('429 memakai Retry-After', () {
    final ex = ApiEnvelope.parse({'status': 'error', 'message': 'Too Many Attempts.'}, statusCode: 429)
        .toException(429, retryAfter: 42);
    expect(ex.isRateLimited, isTrue);
    expect(ex.message, contains('42 detik'));
  });

  test('status HTTP gagal walau body bukan JSON', () {
    final env = ApiEnvelope.parse('<html>', statusCode: 404);
    expect(env.ok, isFalse);
    expect(env.toException(404).isNotFound, isTrue);
  });

  test('402 tetap dikenali', () {
    final ex = ApiEnvelope.parse(null, statusCode: 402).toException(402);
    expect(ex.isAccessExpired, isTrue);
    expect(ex.message, 'Masa aktif toko berakhir.');
  });

  test('enum toleran string polos', () {
    expect(EnumValue.tryParse('open')!.value, 'open');
    expect(EnumValue.tryParse({'value': 'cash', 'label': 'Tunai'})!.label, 'Tunai');
    expect(EnumValue.tryParse(null), isNull);
  });

  test('Order.fromJson sesuai kontrak', () {
    final o = Order.fromJson({
      'id': 245,
      'invoice_no': 'INV-261230-0006',
      'queue_number': 6,
      'order_type': {'value': 'dine_in', 'label': 'Makan di tempat'},
      'status': {'value': 'pending', 'label': 'Baru'},
      'payment_status': {'value': 'unpaid', 'label': 'Belum bayar'},
      'payment_method': null,
      'customer_name': 'Rani',
      'customer': {'id': 2, 'name': 'Bagas'},
      'table': {'id': 3, 'code': 'M03'},
      'subtotal': 48000,
      'tax': 4800,
      'total': 52800,
      'items': [
        {
          'id': 901,
          'product_id': 3,
          'name': 'Cappuccino',
          'unit_price': 26000,
          'quantity': 1,
          'addons': [
            {'id': 7, 'name': 'Extra shot', 'price': 6000},
          ],
          'addons_total': 6000,
          'subtotal': 32000,
          'notes': 'less ice',
          'kitchen_status': {'value': 'queued', 'label': 'Antre'},
        },
      ],
      'created_at': '2026-12-30T10:16:00+07:00',
    });
    expect(o.isUnpaid, isTrue);
    expect(o.isOpen, isTrue);
    expect(o.tableCode, 'M03');
    expect(o.displayCustomer, 'Bagas');
    expect(o.items.single.addons.single.price, 6000);
    expect(o.items.single.kitchenStatus!.label, 'Antre');
    expect(o.paymentMethod, isNull);
  });
}
