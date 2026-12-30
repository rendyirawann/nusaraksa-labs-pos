/// Kesalahan API yang sudah diterjemahkan menjadi pesan siap tampil.
class ApiException implements Exception {
  const ApiException({
    required this.message,
    this.statusCode,
    this.fieldErrors = const {},
    this.retryAfter,
  });

  final String message;
  final int? statusCode;

  /// Kesalahan per kolom dari respons 422.
  final Map<String, String> fieldErrors;

  /// Detik tunggu dari header `Retry-After` (khusus 429).
  final int? retryAfter;

  bool get isUnauthenticated => statusCode == 401;
  bool get isAccessExpired => statusCode == 402;
  bool get isForbidden => statusCode == 403;
  bool get isNotFound => statusCode == 404;
  bool get isTenantMissing => statusCode == 409;
  bool get isValidation => statusCode == 422;
  bool get isRateLimited => statusCode == 429;
  bool get isNetwork => statusCode == null;

  String? field(String name) => fieldErrors[name];

  @override
  String toString() => 'ApiException($statusCode): $message';
}
