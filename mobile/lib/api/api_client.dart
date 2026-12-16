import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import '../config.dart';
import 'models.dart';
import 'token_store.dart';

class ApiException implements Exception {
  final int? status;
  final String message;
  final Map<String, List<String>> fieldErrors;

  ApiException(this.message, {this.status, this.fieldErrors = const {}});

  bool get unauthorized => status == 401;

  @override
  String toString() => message;
}

/// Cliente de la API v1 (Laravel Sanctum). Nunca registra el token ni las credenciales.
class ApiClient {
  final http.Client _http;
  final TokenStore tokens;
  final Duration timeout;

  /// Se invoca cuando el servidor responde 401 (token revocado o expirado).
  void Function()? onUnauthorized;

  ApiClient({http.Client? httpClient, TokenStore? tokenStore, this.timeout = const Duration(seconds: 20)})
      : _http = httpClient ?? http.Client(),
        tokens = tokenStore ?? SecureTokenStore();

  Future<Map<String, String>> _headers({bool auth = true}) async {
    final h = {'Accept': 'application/json', 'Content-Type': 'application/json'};
    if (auth) {
      final t = await tokens.read();
      if (t != null) h['Authorization'] = 'Bearer $t';
    }
    return h;
  }

  Future<dynamic> _send(String method, String path, {Object? body, Map<String, String>? query, bool auth = true}) async {
    final uri = AppConfig.api(path, query);
    final headers = await _headers(auth: auth);
    http.Response res;
    try {
      res = await (method == 'GET'
              ? _http.get(uri, headers: headers)
              : _http.post(uri, headers: headers, body: body == null ? null : jsonEncode(body)))
          .timeout(timeout);
    } on TimeoutException {
      throw ApiException('El servidor no respondió a tiempo. Intente nuevamente.');
    } on SocketException {
      throw ApiException('Sin conexión a internet.');
    } on http.ClientException {
      throw ApiException('No se pudo conectar con la plataforma.');
    }

    dynamic data;
    if (res.body.isNotEmpty) {
      try {
        data = jsonDecode(utf8.decode(res.bodyBytes));
      } on FormatException {
        data = null;
      }
    }
    if (res.statusCode >= 200 && res.statusCode < 300) return data;

    final msg = (data is Map && data['message'] is String) ? data['message'] as String : 'Error ${res.statusCode}';
    final errors = <String, List<String>>{};
    if (data is Map && data['errors'] is Map) {
      (data['errors'] as Map).forEach((k, v) => errors['$k'] = (v as List).map((e) => '$e').toList());
    }
    if (res.statusCode == 401 && auth) {
      await tokens.clear();
      onUnauthorized?.call();
      throw ApiException('Su sesión expiró. Inicie sesión nuevamente.', status: 401);
    }
    if (res.statusCode == 429) {
      throw ApiException('Demasiados intentos. Espere un momento.', status: 429);
    }
    throw ApiException(msg, status: res.statusCode, fieldErrors: errors);
  }

  Future<({Profile profile, bool mustChangePassword})> login(String email, String password, String deviceName) async {
    final d = await _send('POST', 'auth/login',
        body: {'email': email.trim().toLowerCase(), 'password': password, 'device_name': deviceName}, auth: false) as Map<String, dynamic>;
    await tokens.write(d['token'] as String);
    return (profile: Profile.fromJson(d['user'] as Map<String, dynamic>), mustChangePassword: d['must_change_password'] == true);
  }

  Future<void> logout() async {
    try {
      await _send('POST', 'auth/logout');
    } on ApiException {
      // el token se descarta localmente aunque el servidor no responda
    } finally {
      await tokens.clear();
    }
  }

  Future<void> changePassword(String current, String password, String confirmation) =>
      _send('POST', 'auth/password', body: {'current_password': current, 'password': password, 'password_confirmation': confirmation});

  Future<Profile> me() async => Profile.fromJson(await _send('GET', 'me') as Map<String, dynamic>);

  Future<List<Enrollment>> enrollments() async =>
      ((await _send('GET', 'enrollments')) as List).map((e) => Enrollment.fromJson(e as Map<String, dynamic>)).toList();

  Future<List<Unit>> units({int? enrollment}) async =>
      ((await _send('GET', 'units', query: enrollment == null ? null : {'enrollment': '$enrollment'})) as List)
          .map((e) => Unit.fromJson(e as Map<String, dynamic>))
          .toList();

  Future<List<PeriodGrades>> grades() async =>
      ((await _send('GET', 'grades')) as List).map((e) => PeriodGrades.fromJson(e as Map<String, dynamic>)).toList();

  Future<Statement> payments() async => Statement.fromJson(await _send('GET', 'payments') as Map<String, dynamic>);

  Future<List<CalendarItem>> calendar() async =>
      ((await _send('GET', 'calendar')) as List).map((e) => CalendarItem.fromJson(e as Map<String, dynamic>)).toList();
}
