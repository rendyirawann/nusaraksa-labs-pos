import 'package:dio/dio.dart';
import 'package:flutter/foundation.dart';

import '../config/app_config.dart';
import 'api_exception.dart';
import 'envelope.dart';

/// Pembungkus Dio untuk seluruh panggilan API.
///
/// Envelope `{ status, message, data, meta }` dibongkar di sini, jadi
/// repository cukup menerima isi `data`.
class ApiClient {
  ApiClient() {
    _dio = Dio(
      BaseOptions(
        baseUrl: AppConfig.apiUrl,
        connectTimeout: AppConfig.connectTimeout,
        receiveTimeout: AppConfig.receiveTimeout,
        headers: const {
          'Accept': 'application/json',
          'Content-Type': 'application/json',
        },
        // Semua status masuk ke response agar dipetakan sendiri.
        validateStatus: (_) => true,
      ),
    );

    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          final token = _token;
          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );

    if (kDebugMode) {
      // Header tidak dicatat agar token Bearer tidak muncul di konsol.
      _dio.interceptors.add(LogInterceptor(requestHeader: false, responseHeader: false, requestBody: false, responseBody: false));
    }
  }

  late final Dio _dio;
  String? _token;

  /// Server menolak token (401) — aplikasi kembali ke login.
  VoidCallback? onUnauthenticated;

  /// Masa aktif toko habis (402) — tampilkan banner, jangan logout.
  VoidCallback? onAccessExpired;

  void setToken(String? token) => _token = token;

  bool get hasToken => _token != null && _token!.isNotEmpty;

  void setBaseUrl(String apiUrl) => _dio.options.baseUrl = apiUrl;

  String get baseUrl => _dio.options.baseUrl;

  // ------------------------------------------------------------------ verbs

  Future<dynamic> get(String path, {Map<String, dynamic>? query}) async =>
      (await _send(() => _dio.get(path, queryParameters: _clean(query)))).data;

  Future<dynamic> post(String path, {Object? body}) async =>
      (await _send(() => _dio.post(path, data: body))).data;

  Future<dynamic> put(String path, {Object? body}) async =>
      (await _send(() => _dio.put(path, data: body))).data;

  Future<dynamic> patch(String path, {Object? body}) async =>
      (await _send(() => _dio.patch(path, data: body))).data;

  /// Seperti [get], tetapi mengembalikan envelope lengkap (butuh `meta`).
  Future<ApiEnvelope> getEnvelope(String path, {Map<String, dynamic>? query}) =>
      _send(() => _dio.get(path, queryParameters: _clean(query)));

  /// Menguji alamat server lewat `/health` dengan instans Dio terpisah,
  /// supaya alamat aktif tidak berubah sebelum disimpan.
  Future<({bool ok, String message})> checkServer(String apiUrl) async {
    final probe = Dio(
      BaseOptions(
        baseUrl: apiUrl,
        connectTimeout: const Duration(seconds: 8),
        receiveTimeout: const Duration(seconds: 8),
        headers: const {'Accept': 'application/json'},
        validateStatus: (_) => true,
      ),
    );
    try {
      final res = await probe.get('/health');
      final env = ApiEnvelope.parse(res.data, statusCode: res.statusCode);
      if (env.ok && env.data is Map) {
        final app = (env.data as Map)['app'];
        return (ok: true, message: 'Tersambung ke ${app ?? 'server'}.');
      }
      return (
        ok: false,
        message: 'Server menjawab kode ${res.statusCode}, tetapi bukan API Nusaraksa POS.',
      );
    } on DioException catch (e) {
      return (ok: false, message: _fromDio(e).message);
    } catch (_) {
      return (ok: false, message: 'Alamat itu tidak bisa dihubungi.');
    } finally {
      probe.close();
    }
  }

  // ------------------------------------------------------------------- core

  Future<ApiEnvelope> _send(Future<Response<dynamic>> Function() call) async {
    final Response<dynamic> res;
    try {
      res = await call();
    } on DioException catch (e) {
      throw _fromDio(e);
    }

    final status = res.statusCode;
    if (status != null && status >= 500) {
      final env = ApiEnvelope.parse(res.data, statusCode: status);
      throw ApiException(
        message: env.message.startsWith('Permintaan gagal')
            ? 'Server sedang bermasalah (kode $status). Coba lagi sebentar lagi.'
            : env.message,
        statusCode: status,
      );
    }

    final env = ApiEnvelope.parse(res.data, statusCode: status);
    if (env.ok) return env;

    final retryAfter = int.tryParse(res.headers.value('retry-after') ?? '');
    final ex = env.toException(status, retryAfter: retryAfter);

    if (ex.isUnauthenticated && hasToken) onUnauthenticated?.call();
    if (ex.isAccessExpired) onAccessExpired?.call();

    throw ex;
  }

  ApiException _fromDio(DioException e) {
    final message = switch (e.type) {
      DioExceptionType.connectionTimeout =>
        'Server tidak merespons. Periksa alamat server dan jaringan.',
      DioExceptionType.sendTimeout => 'Waktu kirim data habis. Coba lagi.',
      DioExceptionType.receiveTimeout => 'Server terlalu lama merespons. Coba lagi.',
      DioExceptionType.connectionError =>
        'Tidak dapat terhubung ke server. Periksa jaringan dan alamat server.',
      DioExceptionType.cancel => 'Permintaan dibatalkan.',
      DioExceptionType.badCertificate => 'Sertifikat server tidak valid.',
      _ => 'Terjadi gangguan jaringan. Coba lagi.',
    };
    return ApiException(message: message);
  }

  /// Buang parameter query kosong.
  static Map<String, dynamic>? _clean(Map<String, dynamic>? query) {
    if (query == null) return null;
    final out = <String, dynamic>{};
    query.forEach((k, v) {
      if (v == null) return;
      if (v is String && v.trim().isEmpty) return;
      out[k] = v;
    });
    return out.isEmpty ? null : out;
  }
}
