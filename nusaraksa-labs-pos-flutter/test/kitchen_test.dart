import 'package:flutter_test/flutter_test.dart';
import 'package:nusaraksa_pos/features/kitchen/data/kitchen_repository.dart';
import 'package:nusaraksa_pos/features/kitchen/presentation/kitchen_screen.dart';

void main() {
  test('siklus status dapur berhenti di disajikan', () {
    expect(nextKitchenStatus('queued'), 'cooking');
    expect(nextKitchenStatus('cooking'), 'ready');
    expect(nextKitchenStatus('ready'), 'served');
    expect(nextKitchenStatus('served'), isNull);
  });

  test('label waktu tunggu', () {
    expect(elapsedLabel(0), 'Baru');
    expect(elapsedLabel(12), '12 mnt');
    expect(elapsedLabel(120), '2 j');
    expect(elapsedLabel(250), '4 j 10 mnt');
  });
}
