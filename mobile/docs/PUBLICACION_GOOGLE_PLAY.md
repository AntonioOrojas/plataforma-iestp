# Publicación de la app móvil en Google Play (TDR 5.3)

El `.aab` firmado se compila en GitHub Actions (`.github/workflows/android-release.yml`). El material de firma vive solo en GitHub Secrets y en el equipo de quien custodie la clave; nunca en el repositorio.

## Modelo de claves (Play App Signing)

| Clave | Quién la guarda | Uso |
|---|---|---|
| **App signing key** | Google (generada por Play al activar Play App Signing) | Firma los APK que reciben los usuarios. No se descarga ni se pierde. |
| **Upload key** | La entidad (GORE San Martín / IESTP) | Firma el `.aab` que se sube a Play Console. Si se pierde o se filtra, se solicita un *upload key reset* desde Play Console sin perder la app. |

Recomendación: dejar que Google genere la app signing key (opción por defecto). No reutilizar la upload key en otras apps.

## 1. Generar la upload key (una sola vez, en un equipo de la entidad)

```bash
keytool -genkeypair -v \
  -keystore upload-keystore.jks \
  -storetype PKCS12 \
  -keyalg RSA -keysize 4096 -validity 10000 \
  -alias upload \
  -dname "CN=Plataforma Virtual IESTP, OU=TI, O=Gobierno Regional San Martin, L=Moyobamba, ST=San Martin, C=PE"
```

- Con PKCS12 la contraseña del keystore y la de la clave son la misma: usar el mismo valor en ambos secrets.
- Contraseña de ≥ 20 caracteres aleatorios, guardada en el gestor de contraseñas institucional.
- Respaldar `upload-keystore.jks` + contraseña en dos ubicaciones controladas por la entidad (no por el proveedor). Registrar el SHA-256 del certificado:

```bash
keytool -list -v -keystore upload-keystore.jks -alias upload | grep SHA256
```

## 2. Cargar los secrets en GitHub

Repositorio → *Settings* → *Secrets and variables* → *Actions*:

| Tipo | Nombre | Valor |
|---|---|---|
| Secret | `ANDROID_KEYSTORE_BASE64` | `base64 -w0 upload-keystore.jks` (Linux) · `base64 -i upload-keystore.jks` (macOS) · `[Convert]::ToBase64String([IO.File]::ReadAllBytes("upload-keystore.jks"))` (PowerShell) |
| Secret | `ANDROID_KEYSTORE_PASSWORD` | contraseña del keystore |
| Secret | `ANDROID_KEY_PASSWORD` | contraseña de la clave (igual a la anterior en PKCS12) |
| Secret | `ANDROID_KEY_ALIAS` | `upload` |
| Variable | `API_BASE_URL` | URL pública https del backend, p. ej. `https://plataforma.<dominio>` |

Opcional (recomendado): en *Settings* → *Environments* → `google-play`, exigir revisor y limitar a la rama `main`/tags; se pueden mover allí los secrets como *environment secrets*.

## 3. Compilar el .aab

- Manual: *Actions* → **Android release (.aab)** → *Run workflow*. `build_number` = versionCode (vacío usa el número de ejecución); `build_name` = versionName (vacío usa `pubspec.yaml`).
- Por tag: `git tag mobile-v1.0.0 && git push origin mobile-v1.0.0`.

El job falla antes de compilar si falta algún secret, si `API_BASE_URL` no es https o si el keystore/alias no abren. Gradle además aborta `bundleRelease` sin `key.properties` (no se produce nunca un `.aab` firmado con la clave debug), y tras compilar se verifica el certificado.

Artefactos de la ejecución:
- `iestp-movil-aab-<n>` → `app-release.aab` (30 días).
- `iestp-movil-symbols-<n>` → símbolos Dart (`--split-debug-info`) y `mapping.txt` de R8 (90 días). Subir `mapping.txt` en Play Console (*App bundle explorer* → *Downloads*) para desofuscar fallos.

## 4. Versionado

- `versionCode` debe ser estrictamente mayor que cualquiera ya subido a Play, en cualquier pista. El número de ejecución del workflow cumple esto si siempre se compila desde aquí; si alguna vez se sube un build manual con versionCode mayor, pasar `build_number` explícito a partir de ese valor.
- `versionName` es libre (semver recomendado: `1.0.0`, `1.0.1`…). Actualizar `version:` en `mobile/pubspec.yaml` al cerrar cada versión.

## 5. applicationId

Actual: `pe.gob.regionsanmartin.iestp.iestp_movil` (`android/app/build.gradle.kts`, `applicationId` y `namespace`). **Es inmutable tras la primera subida a Play.** Si la entidad quiere otro (p. ej. sin el sufijo `iestp_movil`), cambiarlo antes de la primera publicación.

## 6. Primera publicación en Play Console (cuenta de la entidad)

1. Cuenta de desarrollador **de organización** a nombre del GORE/IESTP (requiere número D-U-N-S y verificación de identidad).
2. *Crear app* → idioma es-419, tipo App, gratuita.
3. *Integridad de la app* → aceptar Play App Signing (clave generada por Google). Al subir el primer `.aab`, Play registra su certificado como upload key: verificar que el SHA-256 coincide con el del paso 1 (también aparece en el log del workflow).
4. Subir el `.aab` a **Prueba interna** primero; validar login y pantallas contra producción.
5. Ficha y políticas: URL pública de política de privacidad, formulario *Seguridad de los datos* (nombre, correo, información académica y de pagos; cifrado en tránsito; sin compartir con terceros; se puede solicitar eliminación), clasificación de contenido, público objetivo (mayores de 18 si aplica; si hay estudiantes menores, declararlo y revisar la política de familias), acceso para revisión (credenciales de prueba de un estudiante demo).
6. Cuentas personales nuevas exigen prueba cerrada con testers antes de producción; las de organización no, pero se recomienda pasar por prueba cerrada igualmente.
7. Promover a **Producción**.

## Compilación local (alternativa)

Con Flutter + Android SDK instalados:

```bash
cd mobile
cat > android/key.properties <<'EOF'
storePassword=...
keyPassword=...
keyAlias=upload
storeFile=/ruta/absoluta/upload-keystore.jks
EOF
flutter build appbundle --release --obfuscate --split-debug-info=build/symbols \
  --dart-define=API_BASE_URL=https://plataforma.<dominio> --build-number=<versionCode>
# salida: build/app/outputs/bundle/release/app-release.aab
rm android/key.properties
```
