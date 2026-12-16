<?php

namespace App\Http\Controllers;

use App\Mail\SimpleNotice;
use App\Models\Institute;
use App\Models\ProcedureRequest;
use App\Models\User;
use App\Services\CodeGenerator;
use App\Services\FileUploadService;
use App\Support\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

/** TDR 5.2.10 Mesa de partes virtual: ingreso (FUT, cartas, solicitudes), derivación y seguimiento. */
class ProcedureController extends Controller
{
    public const TYPES = ['FUT' => 'FUT (Formulario Único de Trámite)', 'solicitud' => 'Solicitud', 'carta' => 'Carta', 'oficio' => 'Oficio', 'otro' => 'Otro'];

    public function __construct(private Tenant $tenant) {}

    public function create(Request $request)
    {
        return view('procedures.create', ['institutes' => Institute::where('active', true)->orderBy('name')->get(), 'types' => self::TYPES, 'user' => $request->user()]);
    }

    public function store(Request $request, CodeGenerator $codes, FileUploadService $files)
    {
        $u = $request->user();
        $data = $request->validate([
            'institute_id' => $u ? 'nullable' : 'required|integer|exists:institutes,id',
            'requester_name' => 'required|string|max:255', 'requester_document' => 'required|string|max:15',
            'requester_email' => 'required|email|max:255', 'requester_phone' => 'nullable|string|max:30',
            'type' => 'required|in:'.implode(',', array_keys(self::TYPES)), 'subject' => 'required|string|max:255',
            'body' => 'required|string|max:10000', 'folios' => 'required|integer|min:1|max:500',
            'attachment' => 'nullable|file|max:10240|extensions:pdf,jpg,jpeg,png,docx',
            'privacy' => 'accepted',
        ]);
        $instId = $u?->institute_id ?? (int) $data['institute_id'];
        [$p, $token] = $this->tenant->runAs($instId, function () use ($data, $u, $codes, $files, $request) {
            $token = $codes->token();
            $p = ProcedureRequest::create(collect($data)->except(['institute_id', 'attachment', 'privacy'])->all() + [
                'code' => $codes->sequential(ProcedureRequest::class, 'EXP'), 'tracking_token' => hash('sha256', $token), 'user_id' => $u?->id,
                'attachment_path' => $request->hasFile('attachment') ? $files->store($request->file('attachment'), 'mesa', ['pdf', 'jpg', 'jpeg', 'png', 'docx'])['path'] : null,
            ]);
            $p->movements()->create(['from_user_id' => $u?->id, 'action' => 'registro', 'note' => 'Trámite ingresado por mesa de partes virtual.']);

            return [$p, $token];
        });
        try {
            Mail::to($p->requester_email)->send(new SimpleNotice("Cargo de recepción {$p->code}",
                "Su trámite \"{$p->subject}\" fue recibido con el expediente {$p->code} el ".$p->created_at->format('d/m/Y H:i').".\nClave de seguimiento: $token\nConsulte: ".route('public.tracking')));
        } catch (\Throwable $e) {
            Log::warning('No se pudo enviar cargo de mesa de partes', ['code' => $p->code, 'error' => $e->getMessage()]);
        }

        return $u ? redirect()->route('procedures.show', $p)->with('warn', "Expediente {$p->code} registrado. Clave de seguimiento: $token")
            : redirect()->route('public.procedures.done')->with(['code' => $p->code, 'token' => $token]);
    }

    public function done()
    {
        abort_unless(session('code'), 404);

        return view('procedures.done', ['code' => session('code'), 'token' => session('token')]);
    }

    /** Bandeja: gestores ven todo; usuarios ven lo propio y lo derivado a ellos. */
    public function index(Request $request)
    {
        $this->authorize('mesa.registrar');
        $u = $request->user();
        $rows = ProcedureRequest::with('currentUser')
            ->when(! $u->hasPermission('mesa.gestionar'), fn ($q) => $q->where(fn ($w) => $w->where('user_id', $u->id)->orWhere('current_user_id', $u->id)))
            ->when($request->box === 'mios', fn ($q) => $q->where('current_user_id', $u->id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $s) => $q->where(fn ($w) => $w->where('code', $s)->orWhere('subject', 'like', "%$s%")->orWhere('requester_document', $s)))
            ->latest()->paginate(25)->withQueryString();

        return view('procedures.index', ['rows' => $rows, 'types' => self::TYPES]);
    }

    private function canSee(ProcedureRequest $p): void
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('mesa.gestionar') || $p->user_id === $u->id || $p->current_user_id === $u->id
            || $p->movements()->where('to_user_id', $u->id)->exists(), 403);
    }

    public function show(ProcedureRequest $procedure)
    {
        $this->canSee($procedure);

        return view('procedures.show', ['p' => $procedure->load('movements.fromUser', 'movements.toUser', 'currentUser'), 'types' => self::TYPES,
            'users' => User::where('institute_id', $this->tenant->id())->where('active', true)->whereHas('roles', fn ($q) => $q->whereNotIn('slug', ['estudiante']))->orderBy('name')->get()]);
    }

    /** Formulario de derivación / atención / observación / archivo. */
    public function move(Request $request, ProcedureRequest $procedure, FileUploadService $files)
    {
        $u = $request->user();
        abort_unless($u->hasPermission('mesa.gestionar') || $procedure->current_user_id === $u->id, 403);
        $data = $request->validate([
            'action' => 'required|in:derivacion,observacion,atencion,archivo', 'note' => 'required|string|max:5000',
            'to_user_id' => 'nullable|required_if:action,derivacion|integer', 'attachment' => 'nullable|file|max:10240|extensions:pdf,docx,jpg,png',
        ]);
        if ($data['action'] === 'derivacion') {
            abort_unless(User::where('institute_id', $this->tenant->id())->whereKey($data['to_user_id'])->exists(), 422);
        }
        $status = ['derivacion' => 'derivado', 'observacion' => 'observado', 'atencion' => 'atendido', 'archivo' => 'archivado'][$data['action']];
        $procedure->movements()->create(['from_user_id' => $u->id, 'to_user_id' => $data['to_user_id'] ?? null, 'action' => $data['action'], 'note' => $data['note'],
            'attachment_path' => $request->hasFile('attachment') ? $files->store($request->file('attachment'), 'mesa', ['pdf', 'docx', 'jpg', 'png'])['path'] : null]);
        $procedure->update(['status' => $status, 'current_user_id' => $data['action'] === 'derivacion' ? $data['to_user_id'] : $procedure->current_user_id,
            'attended_at' => $data['action'] === 'atencion' ? now() : $procedure->attended_at]);
        if (in_array($data['action'], ['atencion', 'observacion'], true)) {
            try {
                Mail::to($procedure->requester_email)->send(new SimpleNotice("Expediente {$procedure->code}: $status", "Su trámite \"{$procedure->subject}\" cambió a estado: $status.\n\n{$data['note']}"));
            } catch (\Throwable $e) {
                Log::warning('Mail mesa de partes', ['e' => $e->getMessage()]);
            }
        }

        return back()->with('ok', 'Movimiento registrado.');
    }

    public function attachment(ProcedureRequest $procedure, ?int $movement = null)
    {
        $this->canSee($procedure);
        $path = $movement ? $procedure->movements()->findOrFail($movement)->attachment_path : $procedure->attachment_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->download($path);
    }
}
