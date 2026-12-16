<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Institute;
use App\Models\ProcedureRequest;
use App\Support\Tenant;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

/** Seguimiento público por código + clave (formulario para seguimiento por parte del solicitante/denunciante). */
class TrackingController extends Controller
{
    public function form()
    {
        return view('public.tracking');
    }

    private function find(Request $request): Complaint|ProcedureRequest|null
    {
        $data = $request->validate(['code' => 'required|string|max:30', 'token' => 'required|string|max:64']);
        $hash = hash('sha256', $data['token']);

        return app(Tenant::class)->withoutScope(function () use ($data, $hash) {
            $model = str_starts_with(strtoupper($data['code']), 'DEN') ? Complaint::class : ProcedureRequest::class;
            $item = $model::where('code', strtoupper($data['code']))->first();

            return $item && hash_equals($item->tracking_token, $hash) ? $item : null; // comparación en tiempo constante
        });
    }

    public function show(Request $request)
    {
        $item = $this->find($request);
        if (! $item) {
            return back()->withErrors(['code' => 'Código o clave incorrectos.']);
        }
        $item instanceof Complaint
            ? $item->setRelation('followups', $item->followups()->where('visible_to_reporter', true)->latest()->get())
            : $item->load('movements');

        return view('public.tracking', ['item' => $item, 'code' => $request->code, 'token' => $request->token]);
    }

    public function constancia(Request $request)
    {
        $item = $this->find($request) ?? abort(404);
        $view = $item instanceof Complaint ? 'pdf.complaint' : 'pdf.procedure';

        return Pdf::loadView($view, ['c' => $item, 'p' => $item, 'inst' => Institute::find($item->institute_id)])->download("constancia-{$item->code}.pdf");
    }
}
