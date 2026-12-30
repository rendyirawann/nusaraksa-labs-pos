import '../utils/json.dart';

/// Enum dari server: `{ "value": "dine_in", "label": "Makan di tempat" }`.
/// Toleran bila server mengirim string polos.
class EnumValue {
  const EnumValue(this.value, this.label);

  final String value;
  final String label;

  static EnumValue? tryParse(dynamic raw) {
    if (raw == null) return null;
    if (raw is String) return raw.isEmpty ? null : EnumValue(raw, raw);
    final m = asMap(raw);
    final value = asString(m['value']);
    if (value.isEmpty) return null;
    return EnumValue(value, asString(m['label'], value));
  }

  static EnumValue parse(dynamic raw, [String fallback = '']) =>
      tryParse(raw) ?? EnumValue(fallback, fallback);

  @override
  bool operator ==(Object other) => other is EnumValue && other.value == value;

  @override
  int get hashCode => value.hashCode;
}
