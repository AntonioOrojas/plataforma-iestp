<?php

namespace App\Http\Controllers;

use App\Models\Institute;
use App\Models\PaymentConcept;
use App\Models\PaymentDocument;
use App\Models\PaymentDocumentItem;
use App\Models\PaymentSchedule;
use App\Models\Student;
use App\Services\RegistraService;
use App\Services\TreasuryService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** TDR 5.2.5 Módulo de tesorería. */
class TreasuryController extends Controller
{
    public function __construct(private TreasuryService $svc)
    {
        $this->middleware('can:tesoreria.gestionar')->except(['reports', 'pdf']);
        $this->middleware('can:tesoreria.reportes')->only('reports');
    }

    public function index(Request $request)
    {
        $student = $request->q ? Student::where('code', $request->q)->orWhere('dni', $request->q)->first() : null;
        if ($student) {
            return redirect()->route('treasury.student', $student);
        }
        $docs = PaymentDocument::with('issuer')->latest('id')->paginate(25);
        $debtors = Student::query()->whereHas('debts', fn ($q) => $q->whereIn('status', ['pendiente', 'parcial'])->where('due_on', '<', today()))
            ->withSum(['debts as overdue' => fn ($q) => $q->whereIn('status', ['pendiente', 'parcial'])->where('due_on', '<', today())], 'balance')
            ->orderByDesc('overdue')->limit(15)->get();

        return view('treasury.index', ['docs' => $docs, 'debtors' => $debtors, 'concepts' => PaymentConcept::where('active', true)->orderBy('name')->get(), 'notFound' => (bool) $request->q]);
    }

    public function student(Student $student)
    {
        return view('treasury.student', ['s' => $student->load('program'), 'concepts' => PaymentConcept::where('active', true)->orderBy('name')->get()] + $this->svc->statement($student));
    }

    public function issue(Request $request)
    {
        $t = app(\App\Support\Tenant::class)->id();
        $data = $request->validate([
            'student_id' => ['nullable', Rule::exists('students', 'id')->where('institute_id', $t)],
            'payer_name' => 'required_without:student_id|nullable|string|max:255', 'payer_document' => 'nullable|string|max:15',
            'payment_method' => 'required|in:efectivo,deposito,transferencia,yape,plin,tarjeta', 'operation_number' => 'nullable|string|max:50',
            'items' => 'required|array|min:1',
            'items.*.selected' => 'nullable|boolean',
            'items.*.debt_id' => ['nullable', Rule::exists('debts', 'id')->where('institute_id', $t)],
            'items.*.payment_concept_id' => ['required', Rule::exists('payment_concepts', 'id')->where('institute_id', $t)],
            'items.*.description' => 'required|string|max:255', 'items.*.amount' => 'required|numeric|min:0', 'items.*.quantity' => 'nullable|integer|min:1|max:100',
        ]);
        $items = array_values(array_filter($data['items'], fn ($i) => ! empty($i['selected']) && (float) $i['amount'] > 0));
        $student = isset($data['student_id']) ? Student::find($data['student_id']) : null;
        $doc = $this->svc->issue($student, $data, $items, $request->user()->id);

        return redirect()->route($student ? 'treasury.student' : 'treasury.index', $student ? [$student] : [])->with('ok', "Documento {$doc->series}-{$doc->number} emitido por S/ ".number_format($doc->total, 2))->with('print', $doc->id);
    }

    public function void(Request $request, PaymentDocument $document)
    {
        $this->svc->void($document, $request->validate(['reason' => 'required|string|min:5|max:255'])['reason'], $request->user()->id);

        return back()->with('ok', 'Documento anulado y saldos revertidos.');
    }

    public function pdf(PaymentDocument $document)
    {
        $u = auth()->user();
        abort_unless($u->hasPermission('tesoreria.gestionar') || $u->hasPermission('tesoreria.reportes') || ($u->student && $u->student->id === $document->student_id), 403);

        return Pdf::loadView('pdf.receipt', ['d' => $document->load('items', 'issuer'), 'inst' => Institute::find($document->institute_id)])
            ->setPaper([0, 0, 420, 595])->stream("{$document->series}-{$document->number}.pdf");
    }

    public function generate(PaymentSchedule $schedule)
    {
        $n = $this->svc->generateDebts($schedule);

        return back()->with('ok', "$n deuda(s) generada(s) para los matriculados.");
    }

    /** Reportes diarios, semanales, por ítem (concepto), por rango y por cajero. */
    public function reports(Request $request, RegistraService $xls)
    {
        $mode = $request->query('mode', 'diario');
        $from = $request->date('from') ?? ($mode === 'semanal' ? today()->startOfWeek() : today());
        $to = $request->date('to') ?? ($mode === 'semanal' ? today()->endOfWeek() : today());
        $docs = PaymentDocument::query()->whereBetween('issued_on', [$from->toDateString(), $to->toDateString()]);
        $byConcept = PaymentDocumentItem::query()->join('payment_documents', 'payment_documents.id', '=', 'payment_document_items.payment_document_id')
            ->join('payment_concepts', 'payment_concepts.id', '=', 'payment_document_items.payment_concept_id')
            ->where('payment_documents.institute_id', app(\App\Support\Tenant::class)->id())->where('payment_documents.status', 'emitido')
            ->whereBetween('payment_documents.issued_on', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('payment_concepts.code, payment_concepts.name, SUM(payment_document_items.quantity) qty, SUM(payment_document_items.amount * payment_document_items.quantity) total')
            ->groupBy('payment_concepts.code', 'payment_concepts.name')->orderByDesc('total')->get();
        $byDay = (clone $docs)->where('status', 'emitido')->selectRaw('issued_on, COUNT(*) n, SUM(total) total')->groupBy('issued_on')->orderBy('issued_on')->get();
        $byMethod = (clone $docs)->where('status', 'emitido')->selectRaw('payment_method, SUM(total) total')->groupBy('payment_method')->pluck('total', 'payment_method');
        $list = (clone $docs)->with('issuer')->orderBy('series')->orderBy('number')->get();
        if ($request->query('export') === 'xlsx') {
            $rows = $list->map(fn ($d) => [$d->issued_on->format('d/m/Y'), $d->series.'-'.str_pad((string) $d->number, 6, '0', STR_PAD_LEFT), $d->payer_document, $d->payer_name, $d->payment_method, (float) $d->total, $d->status, $d->void_reason, $d->issuer->name]);

            return $xls->download($xls->sheet('CAJA', ['FECHA', 'DOCUMENTO', 'DOC. PAGADOR', 'PAGADOR', 'MEDIO', 'TOTAL', 'ESTADO', 'MOTIVO ANULACION', 'CAJERO'], $rows->all()), "caja-{$from->format('Ymd')}-{$to->format('Ymd')}.xlsx");
        }

        return view('treasury.reports', compact('mode', 'from', 'to', 'byConcept', 'byDay', 'byMethod', 'list'));
    }
}
