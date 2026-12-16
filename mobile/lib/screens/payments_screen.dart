import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../format.dart';
import '../session.dart';
import '../widgets/async_view.dart';

/// TDR 5.3.5 Estado de cuenta: deudas pendientes y pagos realizados.
class PaymentsScreen extends StatelessWidget {
  const PaymentsScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final api = SessionScope.of(context).api;
    final red = Colors.red.shade700;
    return AsyncView<Statement>(
      load: api.payments,
      builder: (context, st) {
        final pending = st.debts.where((d) => d.balance > 0).toList();
        return ListView(
          padding: const EdgeInsets.all(12),
          children: [
            Row(children: [
              _Total('Deuda total', money(st.totalDebt), st.totalDebt > 0 ? red : null),
              _Total('Vencido', money(st.overdue), st.overdue > 0 ? red : null),
              _Total('Pagado', money(st.totalPaid), Colors.green.shade700),
            ]),
            const SizedBox(height: 12),
            Text('Deudas pendientes', style: Theme.of(context).textTheme.titleMedium),
            if (pending.isEmpty) const Padding(padding: EdgeInsets.all(12), child: Text('No tiene deudas pendientes.')),
            for (final d in pending)
              Card(
                child: ListTile(
                  title: Text(d.description),
                  subtitle: Text('Vence: ${date(d.dueOn)}${d.balance < d.amount ? ' · Monto original ${money(d.amount)}' : ''}'),
                  trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Text(money(d.balance), style: const TextStyle(fontWeight: FontWeight.bold)),
                    if (d.overdue) StatusChip('Vencida', color: red),
                  ]),
                ),
              ),
            const SizedBox(height: 12),
            Text('Pagos realizados', style: Theme.of(context).textTheme.titleMedium),
            if (st.payments.isEmpty) const Padding(padding: EdgeInsets.all(12), child: Text('No registra pagos.')),
            for (final p in st.payments)
              Card(
                child: ExpansionTile(
                  title: Text('Recibo ${p.number}'),
                  subtitle: Text(date(p.date)),
                  trailing: Column(mainAxisAlignment: MainAxisAlignment.center, crossAxisAlignment: CrossAxisAlignment.end, children: [
                    Text(money(p.total), style: const TextStyle(fontWeight: FontWeight.bold)),
                    if (p.status == 'anulado') StatusChip('Anulado', color: red),
                  ]),
                  childrenPadding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
                  children: [
                    for (final i in p.items) Row(children: [Expanded(child: Text(i.description)), Text(money(i.amount))]),
                  ],
                ),
              ),
            const SizedBox(height: 8),
            Text('Los pagos se realizan en la tesorería del instituto o por los canales que este habilite.',
                style: Theme.of(context).textTheme.bodySmall, textAlign: TextAlign.center),
          ],
        );
      },
    );
  }
}

class _Total extends StatelessWidget {
  final String label, value;
  final Color? color;
  const _Total(this.label, this.value, this.color);

  @override
  Widget build(BuildContext context) => Expanded(
        child: Card(
          child: Padding(
            padding: const EdgeInsets.all(12),
            child: Column(children: [
              Text(label, style: Theme.of(context).textTheme.bodySmall),
              const SizedBox(height: 4),
              FittedBox(child: Text(value, style: TextStyle(fontWeight: FontWeight.bold, color: color))),
            ]),
          ),
        ),
      );
}
