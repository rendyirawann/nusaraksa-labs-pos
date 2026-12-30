import 'api_exception.dart';

/// Meta halaman: `{ current_page, last_page, per_page, total }`.
class PageMeta {
  const PageMeta({
    required this.currentPage,
    required this.lastPage,
    required this.perPage,
    required this.total,
  });

  final int currentPage;
  final int lastPage;
  final int perPage;
  final int total;

  bool get hasMore => currentPage < lastPage;

  static PageMeta? tryParse(dynamic raw) {
    if (raw is! Map) return null;
    int n(String k, int d) {
      final v = raw[k];
      if (v is int) return v;
      if (v is num) return v.toInt();
      return int.tryParse('${v ?? ''}') ?? d;
    }

    return PageMeta(
      currentPage: n('current_page', 1),
      lastPage: n('last_page', 1),
      perPage: n('per_page', 20),
      total: n('total', 0),
    );
  }
}

/// Daftar berhalaman.
class Paged<T> {
  const Paged({required this.items, this.meta});

  final List<T> items;
  final PageMeta? meta;

  bool get hasMore => meta?.hasMore ?? false;
}

/// Envelope respons `{ status, message, data, meta, errors }`.
class ApiEnvelope {
  const ApiEnvelope({
    required this.ok,
    required this.message,
    this.data,
    this.meta,
    this.errors = const {},
  });

  final bool ok;
  final String message;
  final dynamic data;
  final PageMeta? meta;
  final Map<String, String> errors;

  /// Membaca body respons. [statusCode] menentukan keberhasilan bila
  /// `status` tidak ada di body.
  factory ApiEnvelope.parse(dynamic body, {int? statusCode}) {
    final map = body is Map ? body.cast<String, dynamic>() : <String, dynamic>{};
    final status = map['status'];
    final httpOk = statusCode == null || (statusCode >= 200 && statusCode < 300);
    final ok = httpOk && status != 'error';
    final rawMessage = map['message'];
    final message = rawMessage is String && rawMessage.trim().isNotEmpty
        ? rawMessage.trim()
        : (ok ? 'OK' : 'Permintaan gagal (kode ${statusCode ?? '-'}).');

    return ApiEnvelope(
      ok: ok,
      message: message,
      data: map['data'],
      meta: PageMeta.tryParse(map['meta']),
      errors: parseFieldErrors(map['errors']),
    );
  }

  /// `{ "email": ["..."] }` menjadi `{ "email": "..." }`.
  static Map<String, String> parseFieldErrors(dynamic raw) {
    if (raw is! Map) return const {};
    final out = <String, String>{};
    raw.forEach((key, value) {
      if (value is List && value.isNotEmpty) {
        out['$key'] = '${value.first}';
      } else if (value is String && value.isNotEmpty) {
        out['$key'] = value;
      }
    });
    return out;
  }

  /// Ubah envelope gagal menjadi [ApiException] dengan pesan yang ramah.
  ApiException toException(int? statusCode, {int? retryAfter}) {
    var text = message;
    if (statusCode == 429) {
      text = retryAfter != null && retryAfter > 0
          ? 'Terlalu banyak permintaan. Coba lagi dalam $retryAfter detik.'
          : 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';
    } else if (statusCode == 402 && message.startsWith('Permintaan gagal')) {
      text = 'Masa aktif toko berakhir.';
    } else if (statusCode == 401 && message.startsWith('Permintaan gagal')) {
      text = 'Sesi berakhir. Silakan masuk lagi.';
    }
    return ApiException(
      message: text,
      statusCode: statusCode,
      fieldErrors: errors,
      retryAfter: retryAfter,
    );
  }
}
