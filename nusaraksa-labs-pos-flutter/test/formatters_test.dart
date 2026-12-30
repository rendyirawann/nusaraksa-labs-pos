import 'package:flutter_test/flutter_test.dart';
import 'package:nusaraksa_pos/core/config/app_config.dart';
import 'package:nusaraksa_pos/core/utils/formatters.dart';
import 'package:nusaraksa_pos/core/utils/quick_cash.dart';

void main() {
  group('rupiah', () {
    test('memformat tanpa spasi dengan titik ribuan', () {
      expect(rupiah(22000), 'Rp22.000');
      expect(rupiah(0), 'Rp0');
      expect(rupiah(1250000), 'Rp1.250.000');
      expect(rupiah(950), 'Rp950');
    });

    test('nilai negatif', () => expect(rupiah(-5000), '-Rp5.000'));

    test('parseRupiah membaca teks berformat', () {
      expect(parseRupiah('Rp 22.000'), 22000);
      expect(parseRupiah(''), 0);
      expect(parseRupiah('1.250.000'), 1250000);
    });
  });

  group('quickCashAmounts', () {
    test('uang pas lalu pembulatan ke atas tanpa duplikat', () {
      expect(quickCashAmounts(52800), [52800, 55000, 60000, 100000]);
    });

    test('total sudah bulat tidak menggandakan pilihan', () {
      expect(quickCashAmounts(50000), [50000, 60000, 100000]);
    });

    test('nilai kecil', () {
      expect(quickCashAmounts(12500), [12500, 15000, 20000, 50000, 100000]);
    });

    test('nol atau negatif tidak punya pilihan', () {
      expect(quickCashAmounts(0), isEmpty);
    });

    test('kembalian', () {
      expect(changeFor(total: 52800, paid: 60000), 7200);
      expect(changeFor(total: 52800, paid: 50000), -2800);
    });
  });

  group('AppConfig.normalize', () {
    test('menambahkan /api/v1', () {
      expect(AppConfig.normalize('http://192.168.1.10:8881'), 'http://192.168.1.10:8881/api/v1');
      expect(AppConfig.normalize('http://192.168.1.10:8881/'), 'http://192.168.1.10:8881/api/v1');
      expect(AppConfig.normalize('https://pos.test/api'), 'https://pos.test/api/v1');
      expect(AppConfig.normalize(' https://pos.test/api/v1/ '), 'https://pos.test/api/v1');
    });

    test('validasi alamat', () {
      expect(AppConfig.validate(''), isNotNull);
      expect(AppConfig.validate('pos.test'), isNotNull);
      expect(AppConfig.validate('ftp://pos.test'), isNotNull);
      expect(AppConfig.validate('http://10.0.2.2:8881'), isNull);
    });
  });
}
