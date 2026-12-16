import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../format.dart';
import '../session.dart';
import '../widgets/async_view.dart';

/// TDR 5.3.4 Notas por periodo con detalle por indicador de logro (escala vigesimal).
class GradesScreen extends StatelessWidget {
  const GradesScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = SessionScope.of(context).api;
    return AsyncView<List<PeriodGrades>>(
      load: api.grades,
      isEmpty: (l) => l.isEmpty,
      emptyText: 'Aún no hay notas registradas.',
      builder: (context, periods) => ListView(
        padding: const EdgeInsets.all(12),
        children: [
          for (final p in periods) ...[
            Padding(
              padding: const EdgeInsets.fromLTRB(4, 12, 4, 8),
              child: Row(children: [
                Expanded(child: Text('Periodo ${p.period}', style: Theme.of(context).textTheme.titleMedium)),
                Text('Promedio ponderado: ${p.average == null ? '-' : p.average!.toStringAsFixed(2)}'),
              ]),
            ),
            for (final u in p.units) _UnitGradeCard(u),
          ],
        ],
      ),
    );
  }
}

class _UnitGradeCard extends StatelessWidget {
  final UnitGrade u;
  const _UnitGradeCard(this.u);

  @override
  Widget build(BuildContext context) {
    final Color color = u.finalGrade == null
        ? Colors.grey.shade700
        : (u.approved ?? false)
            ? Colors.blue.shade800
            : Colors.red.shade700;
    return Card(
      child: ExpansionTile(
        title: Text(u.name),
        subtitle: Text(u.finalGrade == null ? 'En curso' : ((u.approved ?? false) ? 'Aprobado' : 'Desaprobado')),
        trailing: Text(grade(u.finalGrade), style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold, color: color)),
        childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        children: u.indicators.isEmpty
            ? [const Align(alignment: Alignment.centerLeft, child: Text('Sin indicadores registrados.'))]
            : [
                for (final i in u.indicators)
                  Row(children: [
                    Expanded(child: Text(i.name)),
                    Text('${i.weight.toStringAsFixed(0)}%  ', style: Theme.of(context).textTheme.bodySmall),
                    SizedBox(width: 32, child: Text(grade(i.score), textAlign: TextAlign.end)),
                  ]),
              ],
      ),
    );
  }
}
