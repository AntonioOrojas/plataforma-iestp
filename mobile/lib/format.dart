import 'package:intl/intl.dart';

final _money = NumberFormat.currency(locale: 'es_PE', symbol: 'S/ ', decimalDigits: 2);
final _date = DateFormat('dd/MM/yyyy');

String money(num v) => _money.format(v);
String date(DateTime? d) => d == null ? '-' : _date.format(d);
String grade(num? v) => v == null ? '-' : v.toStringAsFixed(v == v.roundToDouble() ? 0 : 1).padLeft(2, '0');
String capitalize(String s) => s.isEmpty ? s : s[0].toUpperCase() + s.substring(1);
