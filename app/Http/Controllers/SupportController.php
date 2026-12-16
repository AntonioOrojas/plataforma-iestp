<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Services\CodeGenerator;
use Illuminate\Http\Request;

/** TDR 5.1.5: canal de comunicación y soporte (dudas, incidencias, reclamos). SLA de primera respuesta: 24 h (TDR 13). */
class SupportController extends Controller
{
    public function __construct()
    {
        $this->middleware('can:soporte.crear');
    }

    public function index(Request $request)
    {
        $agent = $request->user()->hasPermission('soporte.atender');
        $rows = SupportTicket::with(['user', 'assignee'])->when(! $agent, fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))->latest()->paginate(25)->withQueryString();

        return view('support.index', compact('rows', 'agent'));
    }

    public function store(Request $request, CodeGenerator $codes)
    {
        $data = $request->validate(['category' => 'required|in:consulta,incidencia,reclamo', 'priority' => 'required|in:baja,media,alta,critica',
            'subject' => 'required|string|max:255', 'description' => 'required|string|max:10000']);
        $t = SupportTicket::create($data + ['code' => $codes->sequential(SupportTicket::class, 'TCK'), 'user_id' => $request->user()->id]);

        return redirect()->route('support.show', $t)->with('ok', "Ticket {$t->code} registrado.");
    }

    public function show(Request $request, SupportTicket $ticket)
    {
        $agent = $request->user()->hasPermission('soporte.atender');
        abort_unless($agent || $ticket->user_id === $request->user()->id, 403);

        return view('support.show', ['t' => $ticket->load('messages.user', 'user'), 'agent' => $agent]);
    }

    public function reply(Request $request, SupportTicket $ticket)
    {
        $agent = $request->user()->hasPermission('soporte.atender');
        abort_unless($agent || $ticket->user_id === $request->user()->id, 403);
        $data = $request->validate(['body' => 'required|string|max:10000', 'status' => 'nullable|in:abierto,en_atencion,resuelto,cerrado']);
        $ticket->messages()->create(['user_id' => $request->user()->id, 'body' => $data['body']]);
        $upd = [];
        if ($agent) {
            $upd['assigned_to'] = $ticket->assigned_to ?? $request->user()->id;
            $upd['first_response_at'] = $ticket->first_response_at ?? now();
            $upd['status'] = $data['status'] ?? 'en_atencion';
            $upd['resolved_at'] = in_array($upd['status'], ['resuelto', 'cerrado'], true) ? now() : null;
        } elseif (in_array($ticket->status, ['resuelto', 'cerrado'], true)) {
            $upd['status'] = 'abierto'; // reapertura por el usuario
        }
        $ticket->update($upd);

        return back()->with('ok', 'Mensaje enviado.');
    }
}
