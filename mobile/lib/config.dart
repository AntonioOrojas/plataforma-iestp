/// Configuración de compilación.
///
/// La URL del backend se inyecta en build:
///   flutter build appbundle --dart-define=API_BASE_URL=https://plataforma.iestp.edu.pe
/// En release solo se aceptan URLs https (TDR 5.1.6: canal cifrado SSL/TLS).
class AppConfig {
  static const String apiBaseUrl = String.fromEnvironment(
    'API_BASE_URL',
    defaultValue: 'http://10.0.2.2:8000', // emulador Android -> host local (solo debug)
  );

  static const bool isRelease = bool.fromEnvironment('dart.vm.product');

  static Uri api(String path, [Map<String, String>? query]) {
    final base = Uri.parse(apiBaseUrl);
    if (isRelease && base.scheme != 'https') {
      throw StateError('API_BASE_URL debe usar https en builds de producción.');
    }
    return base.replace(
      path: '${base.path.replaceAll(RegExp(r'/$'), '')}/api/v1/$path',
      queryParameters: query,
    );
  }
}
