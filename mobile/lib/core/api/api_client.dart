import 'dart:convert';

import 'package:flutter/foundation.dart';
import 'package:http/http.dart' as http;

import '../i18n/app_l10n.dart';
import 'api_config.dart';
import 'api_exception.dart';

/// Resolves the API root. On web the app is served from the Laravel host
/// (`/app/`), so a same-origin relative base avoids CORS entirely; native
/// builds talk to [kDefaultApiBaseUrl] unless `--dart-define=API_BASE_URL`
/// overrides it.
String resolveApiBase() {
  if (kIsWeb) return '${Uri.base.origin}/api/v1';
  return kDefaultApiBaseUrl;
}

class ApiClient {
  ApiClient({String? baseUrl, http.Client? client})
    : baseUrl = baseUrl ?? resolveApiBase(),
      _client = client ?? http.Client();

  final String baseUrl;
  final http.Client _client;
  String? token;

  Map<String, String> get _headers => {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    'Accept-Language': activeL10n.code,
    if (token != null) 'Authorization': 'Bearer $token',
  };

  Future<Map<String, dynamic>> get(String path, {Map<String, String>? query}) {
    final uri = _uri(path, query);
    return _send(() => _client.get(uri, headers: _headers));
  }

  Future<Map<String, dynamic>> post(String path, {Map<String, dynamic>? body}) {
    final uri = _uri(path);
    return _send(
      () => _client.post(
        uri,
        headers: _headers,
        body: jsonEncode(body ?? const {}),
      ),
    );
  }

  Future<Map<String, dynamic>> delete(String path, {Map<String, dynamic>? body}) {
    final uri = _uri(path);
    return _send(
      () => _client.delete(
        uri,
        headers: _headers,
        body: jsonEncode(body ?? const {}),
      ),
    );
  }

  /// Multipart upload used by leave attachments (pdf / image up to 5 MB).
  Future<Map<String, dynamic>> postMultipart(
    String path, {
    required Map<String, String> fields,
    required String fileField,
    required List<int> bytes,
    required String fileName,
  }) {
    final uri = _uri(path);
    return _send(() async {
      final request = http.MultipartRequest('POST', uri)
        ..headers.addAll({
          'Accept': 'application/json',
          'Accept-Language': activeL10n.code,
          if (token != null) 'Authorization': 'Bearer $token',
        })
        ..fields.addAll(fields)
        ..files.add(
          http.MultipartFile.fromBytes(fileField, bytes, filename: fileName),
        );

      final streamed = await request.send();
      return http.Response.fromStream(streamed);
    });
  }

  Uri _uri(String path, [Map<String, String>? query]) {
    final uri = Uri.parse('$baseUrl${path.startsWith('/') ? '' : '/'}$path');
    return query == null
        ? uri
        : uri.replace(queryParameters: {...uri.queryParameters, ...query});
  }

  Future<Map<String, dynamic>> _send(
    Future<http.Response> Function() request,
  ) async {
    late final http.Response response;
    try {
      response = await request().timeout(const Duration(seconds: 20));
    } catch (_) {
      throw ApiException(
        tr('تعذّر الاتصال بالخادم. تحقق من الشبكة ثم أعد المحاولة.'),
      );
    }

    final body = response.body.isEmpty
        ? <String, dynamic>{}
        : _decode(response.body);

    if (response.statusCode >= 200 && response.statusCode < 300) {
      return body;
    }

    throw ApiException(
      (body['message'] as String?) ??
          'حدث خطأ غير متوقع (${response.statusCode}).',
      statusCode: response.statusCode,
      reason: body['reason'] as String?,
      context: body['context'] is Map<String, dynamic>
          ? body['context'] as Map<String, dynamic>
          : null,
    );
  }

  Map<String, dynamic> _decode(String raw) {
    try {
      final decoded = jsonDecode(raw);
      return decoded is Map<String, dynamic> ? decoded : {'data': decoded};
    } catch (_) {
      return {'message': 'استجابة غير صالحة من الخادم.'};
    }
  }
}
