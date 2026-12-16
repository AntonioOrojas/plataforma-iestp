import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../session.dart';

/// Cambio de contraseña obligatorio en el primer acceso (la clave inicial es el DNI).
class ChangePasswordScreen extends StatefulWidget {
  final bool forced;
  const ChangePasswordScreen({super.key, this.forced = true});

  @override
  State<ChangePasswordScreen> createState() => _ChangePasswordScreenState();
}

class _ChangePasswordScreenState extends State<ChangePasswordScreen> {
  final _form = GlobalKey<FormState>();
  final _current = TextEditingController(), _new = TextEditingController(), _confirm = TextEditingController();
  bool _busy = false;
  String? _error;
  Map<String, List<String>> _fieldErrors = {};

  @override
  void dispose() {
    _current.dispose();
    _new.dispose();
    _confirm.dispose();
    super.dispose();
  }

  // Mismo criterio que el backend (Password::defaults): >=10, mayúsculas, minúsculas y números.
  String? _strong(String? v) {
    if (v == null || v.length < 10) return 'Mínimo 10 caracteres';
    if (!RegExp(r'[A-Z]').hasMatch(v) || !RegExp(r'[a-z]').hasMatch(v)) return 'Use mayúsculas y minúsculas';
    if (!RegExp(r'\d').hasMatch(v)) return 'Incluya al menos un número';
    return null;
  }

  Future<void> _submit() async {
    if (!_form.currentState!.validate()) return;
    setState(() {
      _busy = true;
      _error = null;
      _fieldErrors = {};
    });
    final session = SessionScope.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final nav = Navigator.of(context);
    try {
      await session.changePassword(_current.text, _new.text, _confirm.text);
      messenger.showSnackBar(const SnackBar(content: Text('Contraseña actualizada.')));
      if (!widget.forced && nav.canPop()) nav.pop();
    } on ApiException catch (e) {
      setState(() {
        _error = e.message;
        _fieldErrors = e.fieldErrors;
      });
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  InputDecoration _dec(String label, String field) => InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
        errorText: _fieldErrors[field]?.join('\n'),
      );

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Cambiar contraseña'),
        automaticallyImplyLeading: !widget.forced,
        actions: [
          if (widget.forced)
            IconButton(tooltip: 'Cerrar sesión', icon: const Icon(Icons.logout), onPressed: () => SessionScope.of(context).logout()),
        ],
      ),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(24),
        child: Form(
          key: _form,
          child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [
            if (widget.forced)
              const Card(
                child: ListTile(
                  leading: Icon(Icons.info_outline),
                  title: Text('Por seguridad debe cambiar su contraseña inicial antes de continuar.'),
                ),
              ),
            const SizedBox(height: 16),
            TextFormField(controller: _current, obscureText: true, decoration: _dec('Contraseña actual', 'current_password'),
                validator: (v) => (v == null || v.isEmpty) ? 'Requerido' : null),
            const SizedBox(height: 16),
            TextFormField(controller: _new, obscureText: true, decoration: _dec('Nueva contraseña', 'password'), validator: _strong),
            const SizedBox(height: 16),
            TextFormField(controller: _confirm, obscureText: true, decoration: _dec('Confirmar nueva contraseña', 'password_confirmation'),
                validator: (v) => v != _new.text ? 'No coincide' : null),
            if (_error != null && _fieldErrors.isEmpty) ...[
              const SizedBox(height: 12),
              Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ],
            const SizedBox(height: 24),
            FilledButton(onPressed: _busy ? null : _submit, child: const Padding(padding: EdgeInsets.all(12), child: Text('Guardar'))),
          ]),
        ),
      ),
    );
  }
}
