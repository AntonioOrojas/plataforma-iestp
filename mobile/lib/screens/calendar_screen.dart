import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../format.dart';
import '../session.dart';
import '../widgets/async_view.dart';

/// TDR 5.3.6 Calendario académico, agrupado por mes.
class CalendarScreen extends StatelessWidget {
  const CalendarScreen({super.key});

  static IconData _icon(String type) => switch (type) {
        'matricula' => Icons.how_to_reg,
        'evaluacion' => Icons.quiz,
        'feriado' => Icons.beach_access,
        'inicio' || 'fin' => Icons.flag,
        _ => Icons.event,
      };

  @override
  Widget build(BuildContext context) {
    final api = SessionScope.of(context).api;
    final monthFmt = DateFormat('MMMM yyyy', 'es');
    return AsyncView<List<CalendarItem>>(
      load: api.calendar,
      isEmpty: (l) => l.isEmpty,
      emptyText: 'No hay actividades programadas.',
      builder: (context, items) {
        final today = DateUtils.dateOnly(DateTime.now());
        String? lastMonth;
        final children = <Widget>[];
        for (final e in items) {
          final m = capitalize(monthFmt.format(e.startsOn));
          if (m != lastMonth) {
            children.add(Padding(
              padding: const EdgeInsets.fromLTRB(4, 16, 4, 4),
              child: Text(m, style: Theme.of(context).textTheme.titleMedium),
            ));
            lastMonth = m;
          }
          final past = (e.endsOn ?? e.startsOn).isBefore(today);
          children.add(Opacity(
            opacity: past ? .55 : 1,
            child: Card(
              child: ListTile(
                leading: Icon(_icon(e.type)),
                title: Text(e.title),
                subtitle: Text([
                  e.endsOn != null && e.endsOn != e.startsOn ? '${date(e.startsOn)} al ${date(e.endsOn)}' : date(e.startsOn),
                  if (e.description != null && e.description!.isNotEmpty) e.description!,
                ].join('\n')),
                trailing: e.period != null ? Text(e.period!, style: Theme.of(context).textTheme.bodySmall) : null,
              ),
            ),
          ));
        }
        return ListView(padding: const EdgeInsets.all(12), children: children);
      },
    );
  }
}
