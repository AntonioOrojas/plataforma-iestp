<?php

namespace App\Http\Controllers;

use App\Mail\SimpleNotice;
use App\Models\Complaint;
use App\Models\Institute;
use App\Models\User;
use App\Services\CodeGenerator;
use App\Services\FileUploadService;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/** TDR 5.2.6: denuncias (formulario, constancia, seguimiento administrativo). */
class ComplaintController extends Controller
{
    public const CATEGORIES = ['hostigamiento_sexual' => 'Hostigamiento sexual', 'acoso' => 'Acoso / bullying', 'discriminacion' => 'Discriminación', 'violencia' => 'Violencia', 'corrupcion' => 'Actos de corrupción', 'otro' => 'Otro'];

    public function __construct(private Tenant $tenant) {}

    // ----- Formulario público / interno -----
    public function create()
    {
        return view('complaints.create', ['institutes' => Institute::where('active', true)->orderBy('name')->get(), 'categories' => self::CATEGORIES]);
    }

    public function store(Request $request, CodeGenerator $codes, FileUploadService $files)
    {
        $data = $request->validate([
            'institute_id' => 'required|integer|exists:institutes,id',
            'anonymous' => 'nullable|boolean', 'reporter_name' => 'nullable|required_unless:anonymous,1|string|max:255',
            'reporter_email' => 'nullable|email|max:255', 'reporter_phone' => 'nullable|string|max:30',
            'category' => 'required|in:'.implode(',', array_keys(self::CATEGORIES)), 'incident_date' => 'nullable|date|before_or_equal:today',
            'incident_place' => 'nullable|string|max:255', 'accused' => 'nullable|string|max:255', 'description' => 'required|string|min:20|max:10000',
            'attachment' => 'nullable|file|max:10240|extensions:pdf,jpg,jpeg,png,docx,mp4',
            'privacy' => 'accepted',
        ]);
        $instId = $request->user()?->institute_id ?? (int) $data['institute_id'];
        [$complaint, $token] = $this->tenant->runAs($instId, function () use ($data, $request, $codes, $files) {
            $token = $codes->token();
            $c = Complaint::create([
                'code' => $codes->sequential(Complaint::class, 'DEN'), 'tracking_token' => hash('sha256', $token),
                'user_id' => $request->boolean('anonymous') ? null : $request->user()?->id, 'anonymous' => $request->boolean('anonymous'),
                'reporter_name' => $request->boolean('anonymous') ? null : $data['reporter_name'], 'reporter_email' => $data['reporter_email'] ?? null,
                'reporter_phone' => $data['reporter_phone'] ?? null, 'category' => $data['category'], 'incident_date' => $data['incident_date'] ?? null,
                'incident_place' => $data['incident_place'] ?? null, 'accused' => $data['accused'] ?? null, 'description' => $data['description'],
                'attachment_path' => $request->hasFile('attachment') ? $files->store($request->file('attachment'), 'denuncias', ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'mp4'])['path'] : null,
            ]);
            $c->followups()->create(['user_id' => $request->user()?->id, 'status' => 'registrada', 'note' => 'Denuncia registrada en la plataforma.']);

            return [$c, $token];
        });
        // Envío de constancia de registro
        $pdf = Pdf::loadView('pdf.complaint', ['c' => $complaint, 'inst' => Institute::find($complaint->institute_id)])->output();
        if ($complaint->reporter_email) {
            try {
                Mail::to($complaint->reporter_email)->send(new SimpleNotice("Constancia de denuncia {$complaint->code}",
                    "Su denuncia fue registrada con el código {$complaint->code}.\nClave de seguimiento: $token\nConsulte el estado en: ".route('public.tracking'), $pdf, "constancia-{$complaint->code}.pdf"));
            } catch (\Throwable $e) {
                Log::warning('No se pudo enviar constancia de denuncia', ['code' => $complaint->code, 'error' => $e->getMessage()]);
            }
        }

        return redirect()->route('public.complaints.done')->with(['code' => $complaint->code, 'token' => $token]);
    }

    public function done()
    {
        abort_unless(session('code'), 404);

        return view('complaints.done', ['code' => session('code'), 'token' => session('token')]);
    }

    // ----- Gestión administrativa -----
    public function index(Request $request)
    {
        $this->authorize('seguimiento.denuncias');
        $rows = Complaint::with('assignee')->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString();

        return view('complaints.index', ['rows' => $rows, 'categories' => self::CATEGORIES]);
    }

    public function show(Complaint $complaint)
    {
        $this->authorize('seguimiento.denuncias');

        return view('complaints.show', ['c' => $complaint->load('followups.user', 'assignee'), 'categories' => self::CATEGORIES,
            'staff' => User::where('institute_id', $this->tenant->id())->whereHas('roles.permissions', fn ($q) => $q->where('slug', 'seguimiento.denuncias'))->get()]);
    }

    public function followup(Request $request, Complaint $complaint)
    {
        $this->authorize('seguimiento.denuncias');
        $data = $request->validate(['status' => 'required|in:registrada,en_investigacion,derivada,resuelta,archivada', 'note' => 'required|string|max:5000',
            'visible_to_reporter' => 'nullable|boolean', 'assigned_to' => 'nullable|integer']);
        if (! empty($data['assigned_to'])) {
            abort_unless(User::where('institute_id', $this->tenant->id())->whereKey($data['assigned_to'])->exists(), 422);
        }
        $complaint->update(['status' => $data['status'], 'assigned_to' => $data['assigned_to'] ?? $complaint->assigned_to]);
        $complaint->followups()->create(['user_id' => $request->user()->id, 'status' => $data['status'], 'note' => $data['note'], 'visible_to_reporter' => $request->boolean('visible_to_reporter')]);

        return back()->with('ok', 'Seguimiento registrado.');
    }

    public function attachment(Complaint $complaint)
    {
        $this->authorize('seguimiento.denuncias');
        abort_unless($complaint->attachment_path && Storage::disk('local')->exists($complaint->attachment_path), 404);

        return Storage::disk('local')->download($complaint->attachment_path);
    }
}
