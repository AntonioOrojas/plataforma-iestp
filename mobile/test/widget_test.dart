import 'dart:convert';

import 'package:flutter_test/flutter_test.dart';
import 'package:http/http.dart' as http;
import 'package:http/testing.dart';
import 'package:iestp_movil/api/api_client.dart';
import 'package:iestp_movil/api/token_store.dart';
import 'package:iestp_movil/main.dart';
import 'package:iestp_movil/session.dart';
import 'package:intl/date_symbol_data_local.dart';
import 'package:material_ui/material_ui.dart';

/// Backend simulado con las mismas respuestas que la API v1 de Laravel.
http.Response _json(Object body, [int status = 200]) =>
    http.Response.bytes(utf8.encode(jsonEncode(body)), status, headers: {'content-type': 'application/json; charset=utf-8'});

const _profile = {
  'id': 1,
  'name': 'Ana Vela Ríos',
  'email': 'estudiante1@rioja.edu.pe',
  'institute': 'IESTP Rioja',
  'student': {'code': 'RIOJA2026APSTI0001', 'dni': '72000001', 'program': 'APSTI', 'status': 'activo'},
};

MockClient backend({bool mustChange = false, List<String>? log}) => MockClient((req) async {
      log?.add('${req.method} ${req.url.path}');
      final authed = req.headers['Authorization'] == 'Bearer tok-1';
      final path = req.url.path.replaceFirst('/api/v1/', '');
      if (path == 'auth/login') {
        final b = jsonDecode(req.body) as Map;
        if (b['password'] != 'Secreta.2026') return _json({'message': 'Credenciales incorrectas.'}, 422);
        return _json({'token': 'tok-1', 'must_change_password': mustChange, 'user': _profile});
      }
      if (!authed) return _json({'message': 'Unauthenticated.'}, 401);
      return switch (path) {
        'me' => _json(_profile),
        'auth/logout' => http.Response('', 204),
        'auth/password' => _json({'message': 'Contraseña actualizada.', 'must_change_password': false}),
        'enrollments' => _json([
            {'id': 2, 'period': '2026-II', 'semester': 'II', 'section': 'A', 'shift': 'mañana', 'type': 'regular', 'status': 'matriculado', 'enrolled_on': '2026-08-10', 'units': 6},
          ]),
        'units' => _json([
            {'id': 9, 'code': 'UD07', 'name': 'Base de datos', 'credits': 4, 'teacher': 'Luis Pérez', 'status': 'cursando',
              'schedule': [{'weekday': 1, 'start': '08:00', 'end': '10:00', 'room': 'Lab 1'}]},
          ]),
        'grades' => _json([
            {'period': '2026-I', 'average': 15.25, 'units': [
              {'name': 'Fundamentos de programación', 'credits': 4, 'final': 16, 'approved': true, 'status': 'aprobado',
                'indicators': [{'name': 'IL1', 'weight': 50, 'score': 15}, {'name': 'IL2', 'weight': 50, 'score': 17}]},
              {'name': 'Ofimática', 'credits': 2, 'final': 10, 'approved': false, 'status': 'desaprobado', 'indicators': []},
            ]},
          ]),
        'payments' => _json({
            'total_debt': 150, 'overdue': 50, 'total_paid': 200,
            'debts': [{'description': 'Pensión agosto', 'amount': 50, 'balance': 50, 'due_on': '2026-08-31', 'status': 'pendiente'}],
            'payments': [{'number': 'R001-000012', 'date': '2026-04-02', 'total': 200, 'status': 'emitido', 'items': [{'description': 'Matrícula', 'amount': 200}]}],
          }),
        'calendar' => _json([
            {'title': 'Inicio de clases', 'type': 'inicio', 'starts_on': '2027-04-01', 'ends_on': null, 'period': '2027-I', 'description': null},
          ]),
        _ => _json({'message': 'Not found'}, 404),
      };
    });

Future<Session> pump(WidgetTester t, {bool mustChange = false, String? token, List<String>? log}) async {
  await initializeDateFormatting('es');
  final store = MemoryTokenStore(token);
  final session = Session(ApiClient(httpClient: backend(mustChange: mustChange, log: log), tokenStore: store));
  await t.pumpWidget(IestpApp(session: session));
  await session.restore();
  await t.pumpAndSettle();
  return session;
}

Future<void> login(WidgetTester t, String password) async {
  await t.enterText(find.byKey(const Key('email')), 'Estudiante1@rioja.edu.pe ');
  await t.enterText(find.byKey(const Key('password')), password);
  await t.tap(find.byKey(const Key('login')));
  await t.pumpAndSettle();
}

void main() {
  testWidgets('credenciales inválidas muestran error y no guardan token', (t) async {
    final s = await pump(t);
    await login(t, 'mala');
    expect(find.text('Credenciales incorrectas.'), findsOneWidget);
    expect(await s.api.tokens.read(), isNull);
    expect(s.state, SessionState.signedOut);
  });

  testWidgets('login, navegación por los 5 módulos y logout', (t) async {
    final s = await pump(t);
    await login(t, 'Secreta.2026');
    expect(s.state, SessionState.signedIn);
    expect(await s.api.tokens.read(), 'tok-1');
    expect(find.text('Periodo 2026-II'), findsOneWidget);

    await t.tap(find.text('Cursos'));
    await t.pumpAndSettle();
    expect(find.text('Base de datos'), findsOneWidget);

    await t.tap(find.text('Notas'));
    await t.pumpAndSettle();
    expect(find.text('Promedio ponderado: 15.25'), findsOneWidget);
    expect(find.text('Desaprobado'), findsOneWidget);

    await t.tap(find.text('Pagos'));
    await t.pumpAndSettle();
    expect(find.text('Pensión agosto'), findsOneWidget);
    expect(find.text('Vencida'), findsOneWidget);

    await t.tap(find.text('Calendario'));
    await t.pumpAndSettle();
    expect(find.text('Inicio de clases'), findsOneWidget);

    await t.tap(find.byType(DrawerButton));
    await t.pumpAndSettle();
    await t.tap(find.byKey(const Key('logout')));
    await t.pumpAndSettle();
    expect(s.state, SessionState.signedOut);
    expect(await s.api.tokens.read(), isNull);
  });

  testWidgets('primer acceso obliga a cambiar la contraseña', (t) async {
    final s = await pump(t, mustChange: true);
    await login(t, 'Secreta.2026');
    expect(find.text('Cambiar contraseña'), findsOneWidget);
    final fields = find.byType(TextFormField);
    await t.enterText(fields.at(0), 'Secreta.2026');
    await t.enterText(fields.at(1), 'debil');
    await t.enterText(fields.at(2), 'debil');
    await t.tap(find.text('Guardar'));
    await t.pumpAndSettle();
    expect(find.text('Mínimo 10 caracteres'), findsOneWidget);
    await t.enterText(fields.at(1), 'Nueva.Clave2027');
    await t.enterText(fields.at(2), 'Nueva.Clave2027');
    await t.tap(find.text('Guardar'));
    await t.pumpAndSettle();
    expect(s.state, SessionState.signedIn);
  });

  testWidgets('token revocado (401) devuelve al login y borra el token', (t) async {
    final s = await pump(t, token: 'revocado');
    expect(s.state, SessionState.signedOut);
    expect(find.byKey(const Key('login')), findsOneWidget);
    expect(await s.api.tokens.read(), isNull);
  });

  test('normaliza el correo y nunca envía el token en el login', () async {
    final log = <String>[];
    String? authHeader = 'x';
    final client = MockClient((r) async {
      log.add(r.url.path);
      authHeader = r.headers['Authorization'];
      expect((jsonDecode(r.body) as Map)['email'], 'estudiante1@rioja.edu.pe');
      return _json({'token': 'tok-1', 'must_change_password': false, 'user': _profile});
    });
    final api = ApiClient(httpClient: client, tokenStore: MemoryTokenStore('viejo'));
    await api.login(' Estudiante1@Rioja.edu.pe', 'x', 'test');
    expect(authHeader, isNull);
    expect(log.single, '/api/v1/auth/login');
  });
}
