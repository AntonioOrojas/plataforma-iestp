import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../format.dart';
import '../session.dart';
import '../widgets/async_view.dart';

/// TDR 5.3.2 Historial de matrículas.
class EnrollmentsScreen extends StatelessWidget {
  const EnrollmentsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = SessionScope.of(context).api;
    return AsyncView<List<Enrollment>>(
      load: api.enrollments,
      isEmpty: (l) => l.isEmpty,
      emptyText: 'Aún no registra matrículas.',
      builder: (context, list) => ListView.separated(
        padding: const EdgeInsets.all(12),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (context, i) {
          final e = list[i];
          final active = e.status == 'matriculado';
          return Card(
            child: ListTile(
              leading: CircleAvatar(child: Text(e.semester)),
              title: Text('Periodo ${e.period}'),
              subtitle: Text('Semestre ${e.semester} · Sección ${e.section ?? '-'} · ${capitalize(e.shift ?? '-')}\n'
                  '${e.units} unidades didácticas · ${capitalize(e.type)} · ${date(e.enrolledOn)}'),
              isThreeLine: true,
              trailing: StatusChip(capitalize(e.status), color: active ? Colors.green.shade700 : Colors.grey.shade700),
            ),
          );
        },
      ),
    );
  }
}
