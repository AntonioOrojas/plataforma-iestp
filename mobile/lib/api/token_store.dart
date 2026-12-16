import 'package:flutter_secure_storage/flutter_secure_storage.dart';

/// Almacenamiento del token Bearer. En dispositivo se usa Keystore (Android) / Keychain (iOS).
abstract class TokenStore {
  Future<String?> read();
  Future<void> write(String token);
  Future<void> clear();
}

class SecureTokenStore implements TokenStore {
  static const _key = 'iestp_api_token';
  final FlutterSecureStorage _storage;

  SecureTokenStore([FlutterSecureStorage? storage]) : _storage = storage ?? const FlutterSecureStorage();

  @override
  Future<String?> read() => _storage.read(key: _key);

  @override
  Future<void> write(String token) => _storage.write(key: _key, value: token);

  @override
  Future<void> clear() => _storage.delete(key: _key);
}

/// Implementación en memoria para pruebas.
class MemoryTokenStore implements TokenStore {
  String? _token;
  MemoryTokenStore([this._token]);

  @override
  Future<String?> read() async => _token;

  @override
  Future<void> write(String token) async => _token = token;

  @override
  Future<void> clear() async => _token = null;
}
