<?php

namespace App\Crud;

use App\Models\CourseSection;
use App\Models\EnrollmentGroup;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class Hooks
{
    /** TDR 5.2.3.1/5.2.3.2: al registrar docente se crea su cuenta con el correo institucional. */
    public static function teacherAccount(Teacher $t): void
    {
        if ($t->user_id) {
            $t->user->update(['email' => strtolower($t->institutional_email), 'name' => $t->first_name.' '.$t->last_name, 'active' => (bool) ($t->active ?? true), 'dni' => $t->dni]);

            return;
        }
        $user = User::create([
            'institute_id' => $t->institute_id, 'name' => $t->first_name.' '.$t->last_name, 'dni' => $t->dni,
            'email' => strtolower($t->institutional_email), 'password' => Hash::make($t->dni), 'must_change_password' => true, 'active' => (bool) ($t->active ?? true),
        ]);
        $user->roles()->attach(Role::whereNull('institute_id')->where('slug', 'docente')->value('id'));
        $t->update(['user_id' => $user->id]);
        session()->flash('warn', "Se creó la cuenta del docente: {$user->email}. Contraseña inicial: su DNI (se exigirá cambio en el primer ingreso).");
    }

    public static function courseSectionPeriod(CourseSection $cs): void
    {
        $cs->academic_period_id = EnrollmentGroup::findOrFail($cs->enrollment_group_id)->academic_period_id;
    }

    public static function setCreator($model): void
    {
        $model->created_by ??= auth()->id();
    }

    /** Evita cruces de horario del docente y del grupo. */
    public static function scheduleConflicts(Schedule $s): void
    {
        $cs = CourseSection::findOrFail($s->course_section_id);
        $clash = Schedule::query()->where('weekday', $s->weekday)->where('id', '!=', $s->id ?? 0)
            ->where('starts_at', '<', $s->ends_at)->where('ends_at', '>', $s->starts_at)
            ->whereHas('courseSection', fn ($q) => $q->where('academic_period_id', $cs->academic_period_id)
                ->where(fn ($w) => $w->where('enrollment_group_id', $cs->enrollment_group_id)
                    ->when($cs->teacher_id, fn ($x) => $x->orWhere('teacher_id', $cs->teacher_id))))
            ->with('courseSection.unit')->first();
        if ($clash) {
            throw ValidationException::withMessages(['starts_at' => 'Cruce de horario con: '.$clash->courseSection->unit->name." ({$clash->starts_at}-{$clash->ends_at})."]);
        }
    }
}
