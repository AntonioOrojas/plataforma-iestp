import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../format.dart';
import '../session.dart';
import '../widgets/async_view.dart';

/// TDR 5.3.3 Unidades didácticas de la matrícula vigente, con docente y horario.
class UnitsScreen extends StatelessWidget {
  const UnitsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = SessionScope.of(context).api;
    return AsyncView<List<Unit>>(
      load: api.units,
      isEmpty: (l) => l.isEmpty,
      emptyText: 'No tiene unidades didácticas en su matrícula vigente.',
      builder: (context, list) => ListView(
        padding: const EdgeInsets.all(12),
        children: [
          for (final u in list)
            Card(
              child: ExpansionTile(
                title: Text(u.name),
                subtitle: Text('${u.code} · ${u.credits.toStringAsFixed(u.credits % 1 == 0 ? 0 : 1)} créditos · ${u.teacher ?? 'Docente por asignar'}'),
                trailing: StatusChip(capitalize(u.status)),
                childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                expandedCrossAxisAlignment: CrossAxisAlignment.start,
                children: u.schedule.isEmpty
                    ? [const Text('Horario no publicado.')]
                    : [
                        for (final s in u.schedule)
                          Padding(
                            padding: const EdgeInsets.symmetric(vertical: 2),
                            child: Row(children: [
                              const Icon(Icons.schedule, size: 16),
                              const SizedBox(width: 8),
                              Expanded(child: Text('${s.dayName} ${s.start}–${s.end}${s.room != null ? ' · Aula ${s.room}' : ''}')),
                            ]),
                          ),
                      ],
              ),
            ),
        ],
      ),
    );
  }
}
