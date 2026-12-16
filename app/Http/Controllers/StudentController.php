<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\Student;
use App\Models\StudyPlan;
use App\Services\AcademicRecordService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function __construct(private Tenant $tenant)
    {
        $this->middleware('can:academico.estudiantes');
    }

    public function index(Request $request)
    {
        $rows = Student::with('program')
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('dni', $s)->orWhere('code', $s)->orWhere('last_name', 'like', "%$s%")->orWhere('first_name', 'like', "%$s%")))
            ->when($request->program, fn ($q, $p) => $q->where('program_id', $p))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->orderBy('last_name')->paginate(30)->withQueryString();

        return view('students.index', ['rows' => $rows, 'programs' => Program::orderBy('name')->get()]);
    }

    public function show(Student $student, AcademicRecordService $records)
    {
        $student->load(['program', 'studyPlan', 'user', 'enrollments.period', 'enrollments.group']);

        return view('students.show', ['s' => $student, 'record' => $records->record($student), 'progress' => $records->progress($student), 'avg' => $student->weightedAverage()]);
    }

    public function edit(Student $student)
    {
        return view('students.form', ['s' => $student, 'programs' => Program::orderBy('name')->get(), 'plans' => StudyPlan::with('program')->get()]);
    }

    public function update(Request $request, Student $student)
    {
        $t = $this->tenant->id();
        $data = $request->validate([
            'program_id' => ['required', Rule::exists('programs', 'id')->where('institute_id', $t)],
            'study_plan_id' => ['nullable', Rule::exists('study_plans', 'id')->where('institute_id', $t)->where('program_id', $request->program_id)],
            'first_name' => 'required|string|max:120', 'last_name' => 'required|string|max:120',
            'dni' => ['required', 'digits_between:8,12', Rule::unique('students')->where('institute_id', $t)->ignore($student->id)],
            'sex' => 'nullable|in:M,F', 'birth_date' => 'nullable|date|before:today', 'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30', 'address' => 'nullable|string|max:255', 'ubigeo' => 'nullable|digits:6',
            'status' => 'required|in:activo,retirado,egresado,licencia',
        ]);
        $student->update($data);
        $student->user?->update(['active' => in_array($data['status'], ['activo', 'egresado', 'licencia'], true)]);

        return redirect()->route('students.show', $student)->with('ok', 'Datos actualizados.');
    }
}
