double _d(dynamic v) => v == null ? 0 : (v as num).toDouble();
double? _dn(dynamic v) => v == null ? null : (v as num).toDouble();
DateTime? _date(dynamic v) => v == null ? null : DateTime.tryParse(v as String);

class Profile {
  final int id;
  final String name, email;
  final String? institute, code, dni, program, status;

  Profile.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        name = j['name'] as String,
        email = j['email'] as String,
        institute = j['institute'] as String?,
        code = (j['student'] as Map?)?['code'] as String?,
        dni = (j['student'] as Map?)?['dni'] as String?,
        program = (j['student'] as Map?)?['program'] as String?,
        status = (j['student'] as Map?)?['status'] as String?;
}

class Enrollment {
  final int id, units;
  final String period, semester, type, status;
  final String? section, shift;
  final DateTime? enrolledOn;

  Enrollment.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        units = (j['units'] ?? 0) as int,
        period = j['period'] as String,
        semester = '${j['semester']}',
        type = '${j['type']}',
        status = '${j['status']}',
        section = j['section'] as String?,
        shift = j['shift'] as String?,
        enrolledOn = _date(j['enrolled_on']);
}

class ScheduleSlot {
  final int weekday;
  final String start, end;
  final String? room;

  ScheduleSlot.fromJson(Map<String, dynamic> j)
      : weekday = (j['weekday'] as num).toInt(),
        start = j['start'] as String,
        end = j['end'] as String,
        room = j['room'] as String?;

  static const days = ['', 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];
  String get dayName => weekday >= 1 && weekday <= 7 ? days[weekday] : '-';
}

class Unit {
  final int id;
  final String code, name, status;
  final double credits;
  final String? teacher;
  final List<ScheduleSlot> schedule;

  Unit.fromJson(Map<String, dynamic> j)
      : id = j['id'] as int,
        code = '${j['code']}',
        name = j['name'] as String,
        status = '${j['status']}',
        credits = _d(j['credits']),
        teacher = j['teacher'] as String?,
        schedule = ((j['schedule'] ?? []) as List).map((e) => ScheduleSlot.fromJson(e as Map<String, dynamic>)).toList();
}

class IndicatorGrade {
  final String name;
  final double weight;
  final double? score;

  IndicatorGrade.fromJson(Map<String, dynamic> j)
      : name = j['name'] as String,
        weight = _d(j['weight']),
        score = _dn(j['score']);
}

class UnitGrade {
  final String name, status;
  final double credits;
  final int? finalGrade;
  final bool? approved;
  final List<IndicatorGrade> indicators;

  UnitGrade.fromJson(Map<String, dynamic> j)
      : name = j['name'] as String,
        status = '${j['status']}',
        credits = _d(j['credits']),
        finalGrade = (j['final'] as num?)?.toInt(),
        approved = j['approved'] as bool?,
        indicators = ((j['indicators'] ?? []) as List).map((e) => IndicatorGrade.fromJson(e as Map<String, dynamic>)).toList();
}

class PeriodGrades {
  final String period;
  final double? average;
  final List<UnitGrade> units;

  PeriodGrades.fromJson(Map<String, dynamic> j)
      : period = j['period'] as String,
        average = _dn(j['average']),
        units = ((j['units'] ?? []) as List).map((e) => UnitGrade.fromJson(e as Map<String, dynamic>)).toList();
}

class Debt {
  final String description, status;
  final double amount, balance;
  final DateTime? dueOn;

  Debt.fromJson(Map<String, dynamic> j)
      : description = j['description'] as String,
        status = '${j['status']}',
        amount = _d(j['amount']),
        balance = _d(j['balance']),
        dueOn = _date(j['due_on']);

  bool get overdue => balance > 0 && dueOn != null && dueOn!.isBefore(DateTime.now());
}

class Payment {
  final String number, status;
  final DateTime? date;
  final double total;
  final List<({String description, double amount})> items;

  Payment.fromJson(Map<String, dynamic> j)
      : number = j['number'] as String,
        status = '${j['status']}',
        date = _date(j['date']),
        total = _d(j['total']),
        items = ((j['items'] ?? []) as List)
            .map((e) => (description: (e as Map)['description'] as String, amount: _d(e['amount'])))
            .toList();
}

class Statement {
  final double totalDebt, overdue, totalPaid;
  final List<Debt> debts;
  final List<Payment> payments;

  Statement.fromJson(Map<String, dynamic> j)
      : totalDebt = _d(j['total_debt']),
        overdue = _d(j['overdue']),
        totalPaid = _d(j['total_paid']),
        debts = ((j['debts'] ?? []) as List).map((e) => Debt.fromJson(e as Map<String, dynamic>)).toList(),
        payments = ((j['payments'] ?? []) as List).map((e) => Payment.fromJson(e as Map<String, dynamic>)).toList();
}

class CalendarItem {
  final String title, type;
  final DateTime startsOn;
  final DateTime? endsOn;
  final String? period, description;

  CalendarItem.fromJson(Map<String, dynamic> j)
      : title = j['title'] as String,
        type = '${j['type']}',
        startsOn = DateTime.parse(j['starts_on'] as String),
        endsOn = _date(j['ends_on']),
        period = j['period'] as String?,
        description = j['description'] as String?;
}
