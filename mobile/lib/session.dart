import 'package:material_ui/material_ui.dart';

import 'api/api_client.dart';
import 'api/models.dart';

enum SessionState { loading, signedOut, mustChangePassword, signedIn }

/// Estado de autenticación de la app.
class Session extends ChangeNotifier {
  final ApiClient api;
  SessionState state = SessionState.loading;
  Profile? profile;

  Session(this.api) {
    api.onUnauthorized = _expire;
  }

  Future<void> restore() async {
    if (await api.tokens.read() == null) {
      state = SessionState.signedOut;
    } else {
      try {
        profile = await api.me();
        state = SessionState.signedIn;
      } on ApiException catch (e) {
        // sin red: se mantiene la sesión; token inválido: onUnauthorized ya limpió
        state = e.unauthorized ? SessionState.signedOut : SessionState.signedIn;
      }
    }
    notifyListeners();
  }

  Future<void> login(String email, String password, String device) async {
    final r = await api.login(email, password, device);
    profile = r.profile;
    state = r.mustChangePassword ? SessionState.mustChangePassword : SessionState.signedIn;
    notifyListeners();
  }

  Future<void> changePassword(String current, String password, String confirmation) async {
    await api.changePassword(current, password, confirmation);
    state = SessionState.signedIn;
    notifyListeners();
  }

  Future<void> logout() async {
    await api.logout();
    profile = null;
    state = SessionState.signedOut;
    notifyListeners();
  }

  void _expire() {
    profile = null;
    state = SessionState.signedOut;
    notifyListeners();
  }
}

/// Acceso a la sesión desde el árbol de widgets.
class SessionScope extends InheritedNotifier<Session> {
  const SessionScope({super.key, required Session session, required super.child}) : super(notifier: session);

  static Session of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<SessionScope>()!.notifier!;
}
