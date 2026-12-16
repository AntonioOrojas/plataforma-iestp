import 'package:material_ui/material_ui.dart';

import '../session.dart';
import 'calendar_screen.dart';
import 'change_password_screen.dart';
import 'enrollments_screen.dart';
import 'grades_screen.dart';
import 'payments_screen.dart';
import 'units_screen.dart';

/// Navegación principal (TDR 5.3.2 a 5.3.6).
class HomeShell extends StatefulWidget {
  const HomeShell({super.key});

  @override
  State<HomeShell> createState() => _HomeShellState();
}

class _HomeShellState extends State<HomeShell> {
  int _index = 0;

  static const _titles = ['Mis matrículas', 'Unidades didácticas', 'Mis notas', 'Pagos y deudas', 'Calendario académico'];

  Widget _page(int i) => switch (i) {
        0 => const EnrollmentsScreen(),
        1 => const UnitsScreen(),
        2 => const GradesScreen(),
        3 => const PaymentsScreen(),
        _ => const CalendarScreen(),
      };

  @override
  Widget build(BuildContext context) {
    final session = SessionScope.of(context);
    final p = session.profile;
    return Scaffold(
      appBar: AppBar(title: Text(_titles[_index])),
      drawer: Drawer(
        child: ListView(padding: EdgeInsets.zero, children: [
          UserAccountsDrawerHeader(
            accountName: Text(p?.name ?? ''),
            accountEmail: Text(p?.email ?? ''),
            currentAccountPicture: CircleAvatar(child: Text((p?.name.isNotEmpty ?? false) ? p!.name[0] : '?')),
          ),
          if (p != null) ...[
            ListTile(leading: const Icon(Icons.account_balance), title: const Text('Instituto'), subtitle: Text(p.institute ?? '-')),
            ListTile(leading: const Icon(Icons.badge), title: const Text('Código de estudiante'), subtitle: Text(p.code ?? '-')),
            ListTile(leading: const Icon(Icons.menu_book), title: const Text('Programa de estudios'), subtitle: Text(p.program ?? '-')),
          ],
          const Divider(),
          ListTile(
            leading: const Icon(Icons.password),
            title: const Text('Cambiar contraseña'),
            onTap: () {
              Navigator.pop(context);
              Navigator.push(context, MaterialPageRoute(builder: (_) => const ChangePasswordScreen(forced: false)));
            },
          ),
          ListTile(
            key: const Key('logout'),
            leading: const Icon(Icons.logout),
            title: const Text('Cerrar sesión'),
            onTap: () {
              Navigator.pop(context);
              session.logout();
            },
          ),
        ]),
      ),
      body: IndexedStack(index: _index, children: List.generate(5, _page)),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _index,
        onDestinationSelected: (i) => setState(() => _index = i),
        destinations: const [
          NavigationDestination(icon: Icon(Icons.assignment_outlined), selectedIcon: Icon(Icons.assignment), label: 'Matrículas'),
          NavigationDestination(icon: Icon(Icons.class_outlined), selectedIcon: Icon(Icons.class_), label: 'Cursos'),
          NavigationDestination(icon: Icon(Icons.grade_outlined), selectedIcon: Icon(Icons.grade), label: 'Notas'),
          NavigationDestination(icon: Icon(Icons.payments_outlined), selectedIcon: Icon(Icons.payments), label: 'Pagos'),
          NavigationDestination(icon: Icon(Icons.event_outlined), selectedIcon: Icon(Icons.event), label: 'Calendario'),
        ],
      ),
    );
  }
}
