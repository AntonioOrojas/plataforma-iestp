# IESTP Estudiantes — App móvil (TDR 5.3)

App Flutter para estudiantes de los IESTP de San Martín. Consume la API REST `/api/v1` de la Plataforma Virtual (Laravel Sanctum).

| TDR | Funcionalidad | Pantalla | Endpoint |
|---|---|---|---|
| 5.3.1 | Inicio de sesión (+ cambio obligatorio de clave inicial) | `login_screen.dart`, `change_password_screen.dart` | `POST auth/login`, `POST auth/password` |
| 5.3.2 | Historial de matrículas | `enrollments_screen.dart` | `GET enrollments` |
| 5.3.3 | Unidades didácticas, docente y horario | `units_screen.dart` | `GET units` |
| 5.3.4 | Notas por periodo e indicador | `grades_screen.dart` | `GET grades` |
| 5.3.5 | Pagos y deudas | `payments_screen.dart` | `GET payments` |
| 5.3.6 | Calendario académico | `calendar_screen.dart` | `GET calendar` |

## Seguridad
- Token Bearer en `flutter_secure_storage` (Android Keystore / iOS Keychain); nunca en SharedPreferences ni logs.
- Release solo acepta `API_BASE_URL` https (`lib/config.dart`); `usesCleartextTraffic=false` en release, `true` solo en el manifest de debug.
- `allowBackup=false` (evita extraer datos por backup ADB/nube).
- 401 → borra el token y vuelve al login. El backend revoca los demás tokens al cambiar la contraseña. Tokens con expiración de 30 días y throttling en login.
- R8 (minify + shrink) activado en release.

## Compilar
```bash
flutter pub get
flutter test
# desarrollo (emulador Android contra backend local `php artisan serve --host=0.0.0.0`)
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000
# producción (Play Store) — requiere android/key.properties y keystore propios del GORE/IESTP
flutter build appbundle --release --dart-define=API_BASE_URL=https://<dominio-plataforma>
```

`android/key.properties` (no versionar):
```
storePassword=...
keyPassword=...
keyAlias=upload
storeFile=/ruta/segura/upload-keystore.jks
```

## Publicación en Google Play (pendiente del contratante)

Guía paso a paso (upload key, GitHub Secrets, workflow `Android release (.aab)`, versionado y Play Console): [`docs/PUBLICACION_GOOGLE_PLAY.md`](docs/PUBLICACION_GOOGLE_PLAY.md).

1. Cuenta de desarrollador de Google Play a nombre de la entidad (titularidad institucional, no del proveedor).
2. Play App Signing activado; subir el `.aab` firmado con la upload key.
3. Ficha: política de privacidad (URL pública en la plataforma), formulario de *Data safety* (datos: correo, nombre, notas, pagos; cifrado en tránsito; sin compartir con terceros), clasificación de contenido.
4. `applicationId`: `pe.gob.regionsanmartin.iestp.iestp_movil` (cambiarlo antes de la primera publicación si la entidad define otro; luego es inmutable).
