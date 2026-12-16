import 'package:intl/date_symbol_data_local.dart';
import 'package:material_ui/material_ui.dart';

import 'api/api_client.dart';
import 'screens/change_password_screen.dart';
import 'screens/home_shell.dart';
import 'screens/login_screen.dart';
import 'session.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await initializeDateFormatting('es');
  final session = Session(ApiClient());
  runApp(IestpApp(session: session));
  session.restore();
}

class IestpApp extends StatelessWidget {
  final Session session;
  const IestpApp({super.key, required this.session});

  @override
  Widget build(BuildContext context) {
    return SessionScope(
      session: session,
      child: MaterialApp(
        title: 'IESTP Estudiantes',
        debugShowCheckedModeBanner: false,
        theme: ThemeData(colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xFF0B5394)), useMaterial3: true),
        locale: const Locale('es', 'PE'),
        supportedLocales: const [Locale('es', 'PE'), Locale('es')],
        localizationsDelegates: GlobalMaterialLocalizations.delegates,
        home: const _Root(),
      ),
    );
  }
}

class _Root extends StatelessWidget {
  const _Root();

  @override
  Widget build(BuildContext context) {
    return switch (SessionScope.of(context).state) {
      SessionState.loading => const Scaffold(body: Center(child: CircularProgressIndicator())),
      SessionState.signedOut => const LoginScreen(),
      SessionState.mustChangePassword => const ChangePasswordScreen(),
      SessionState.signedIn => const HomeShell(),
    };
  }
}
