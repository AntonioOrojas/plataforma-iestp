<?php

namespace App\Http\Controllers;

use App\Models\JobApplication;
use App\Models\JobOffer;
use App\Models\StudentCv;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** TDR 5.2.7 Bolsa laboral. */
class JobBoardController extends Controller
{
    public function board(Request $request)
    {
        $this->authorize('bolsa.postular');
        $student = $request->user()->student ?? abort(403);
        $offers = JobOffer::with('company')->where('status', 'publicada')
            ->where(fn ($q) => $q->whereNull('closes_on')->orWhere('closes_on', '>=', today()))
            ->where(fn ($q) => $q->whereNull('program_id')->orWhere('program_id', $student->program_id))->latest()->get();
        $applied = JobApplication::where('student_id', $student->id)->with('offer.company')->get();

        return view('jobs.board', ['offers' => $offers, 'applied' => $applied, 'cv' => $student->cv]);
    }

    public function saveCv(Request $request, FileUploadService $files)
    {
        $this->authorize('bolsa.postular');
        $student = $request->user()->student ?? abort(403);
        $data = $request->validate(['profile' => 'nullable|string|max:3000', 'experience' => 'nullable|string|max:5000', 'education' => 'nullable|string|max:3000',
            'skills' => 'nullable|string|max:2000', 'linkedin' => 'nullable|url|max:255', 'file' => 'nullable|file|max:5120|extensions:pdf']);
        $cv = StudentCv::firstOrNew(['student_id' => $student->id]);
        $cv->fill(collect($data)->except('file')->all());
        if ($request->hasFile('file')) {
            $cv->file_path = $files->store($request->file('file'), 'cv', ['pdf'])['path'];
        }
        $cv->save();

        return back()->with('ok', 'CV actualizado.');
    }

    public function apply(Request $request, JobOffer $offer)
    {
        $this->authorize('bolsa.postular');
        $student = $request->user()->student ?? abort(403);
        abort_unless($offer->status === 'publicada' && (! $offer->closes_on || $offer->closes_on->gte(today())), 422, 'La oferta no está vigente.');
        if (! $student->cv()->exists()) {
            return back()->withErrors(['cv' => 'Registre su CV antes de postular.']);
        }
        JobApplication::firstOrCreate(['job_offer_id' => $offer->id, 'student_id' => $student->id], ['cover_letter' => $request->validate(['cover_letter' => 'nullable|string|max:3000'])['cover_letter'] ?? null]);

        return back()->with('ok', 'Postulación enviada.');
    }

    public function applications(Request $request)
    {
        $this->authorize('bolsa.gestionar');
        $rows = JobApplication::with(['offer.company', 'student.program', 'student.cv'])
            ->when($request->offer, fn ($q, $o) => $q->where('job_offer_id', $o))->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->latest()->paginate(30)->withQueryString();
        $stats = [
            'ofertas' => JobOffer::count(), 'publicadas' => JobOffer::where('status', 'publicada')->count(),
            'postulaciones' => JobApplication::count(), 'seleccionados' => JobApplication::where('status', 'seleccionado')->count(),
            'empresas' => \App\Models\Company::count(), 'cvs' => StudentCv::count(),
        ];

        return view('jobs.applications', ['rows' => $rows, 'offers' => JobOffer::orderByDesc('id')->get(), 'stats' => $stats]);
    }

    public function updateApplication(Request $request, JobApplication $application)
    {
        $this->authorize('bolsa.gestionar');
        $application->update($request->validate(['status' => 'required|in:postulado,en_revision,entrevista,seleccionado,descartado', 'notes' => 'nullable|string|max:2000']));

        return back()->with('ok', 'Postulación actualizada.');
    }

    public function cvFile(StudentCv $cv)
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('bolsa.gestionar') || $u->student?->id === $cv->student_id, 403);
        abort_unless($cv->file_path && Storage::disk('local')->exists($cv->file_path), 404);

        return Storage::disk('local')->download($cv->file_path, 'CV.pdf');
    }
}
