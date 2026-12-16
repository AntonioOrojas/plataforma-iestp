<?php

namespace App\Services;

use App\Models\Debt;
use App\Models\Enrollment;
use App\Models\Institute;
use App\Models\PaymentDocument;
use App\Models\PaymentSchedule;
use App\Models\Student;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** TDR 5.2.5: cronograma de pagos, deudas, estados de cuenta, emisión y anulación de documentos. */
class TreasuryService
{
    /** Genera deudas del cronograma para los matriculados del periodo (idempotente). */
    public function generateDebts(PaymentSchedule $schedule): int
    {
        $count = 0;
        Enrollment::query()->where('academic_period_id', $schedule->academic_period_id)->where('status', 'matriculado')
            ->when($schedule->program_id, fn ($q) => $q->whereHas('student', fn ($s) => $s->where('program_id', $schedule->program_id)))
            ->with('student')->chunkById(200, function ($enrollments) use ($schedule, &$count) {
                foreach ($enrollments as $e) {
                    $debt = Debt::firstOrCreate(
                        ['student_id' => $e->student_id, 'payment_schedule_id' => $schedule->id],
                        ['payment_concept_id' => $schedule->payment_concept_id, 'academic_period_id' => $schedule->academic_period_id,
                            'description' => $schedule->concept->name.' - '.$schedule->installment, 'amount' => $schedule->amount,
                            'balance' => $schedule->amount, 'due_on' => $schedule->due_on, 'status' => 'pendiente']
                    );
                    $count += $debt->wasRecentlyCreated ? 1 : 0;
                }
            });
        $schedule->update(['generated' => true]);

        return $count;
    }

    /**
     * @param  array<int, array{debt_id?:int, payment_concept_id:int, description:string, amount:float, quantity?:int}>  $items
     */
    public function issue(?Student $student, array $data, array $items, int $userId): PaymentDocument
    {
        if (empty($items)) {
            throw ValidationException::withMessages(['items' => 'Debe incluir al menos un concepto.']);
        }

        return DB::transaction(function () use ($student, $data, $items, $userId) {
            $inst = Institute::findOrFail(app(\App\Support\Tenant::class)->id());
            $series = $data['series'] ?? $inst->setting('receipt_series');
            $number = (int) PaymentDocument::where('series', $series)->lockForUpdate()->max('number') + 1;
            $total = 0;
            $doc = PaymentDocument::create([
                'type' => $data['type'] ?? 'recibo', 'series' => $series, 'number' => $number,
                'student_id' => $student?->id, 'payer_name' => $student?->full_name ?? $data['payer_name'],
                'payer_document' => $student?->dni ?? ($data['payer_document'] ?? null), 'issued_on' => now()->toDateString(),
                'total' => 0, 'payment_method' => $data['payment_method'] ?? 'efectivo',
                'operation_number' => $data['operation_number'] ?? null, 'issued_by' => $userId,
            ]);
            foreach ($items as $it) {
                $amount = round((float) $it['amount'], 2);
                if ($amount <= 0) {
                    throw ValidationException::withMessages(['items' => 'Montos deben ser mayores a 0.']);
                }
                if (! empty($it['debt_id'])) {
                    $debt = Debt::lockForUpdate()->findOrFail($it['debt_id']);
                    if ($student && $debt->student_id !== $student->id) {
                        throw ValidationException::withMessages(['items' => 'La deuda no corresponde al estudiante.']);
                    }
                    if ($amount > (float) $debt->balance) {
                        throw ValidationException::withMessages(['items' => "El monto excede el saldo de: {$debt->description}"]);
                    }
                    $newBalance = round($debt->balance - $amount, 2);
                    $debt->update(['balance' => $newBalance, 'status' => $newBalance <= 0 ? 'pagado' : 'parcial']);
                }
                $doc->items()->create([
                    'payment_concept_id' => $it['payment_concept_id'], 'debt_id' => $it['debt_id'] ?? null,
                    'description' => ! empty($it['debt_id']) ? $it['description'] : (\App\Models\PaymentConcept::find($it['payment_concept_id'])?->name ?? $it['description']), 'quantity' => $it['quantity'] ?? 1, 'amount' => $amount,
                ]);
                $total += $amount * ($it['quantity'] ?? 1);
            }
            $doc->update(['total' => $total]);

            return $doc;
        });
    }

    /** Anulación: revierte saldos de deudas asociadas; el documento se conserva (no se elimina) por trazabilidad. */
    public function void(PaymentDocument $doc, string $reason, int $userId): void
    {
        if ($doc->status === 'anulado') {
            throw ValidationException::withMessages(['doc' => 'El documento ya está anulado.']);
        }
        DB::transaction(function () use ($doc, $reason, $userId) {
            foreach ($doc->items()->whereNotNull('debt_id')->get() as $item) {
                $debt = Debt::lockForUpdate()->find($item->debt_id);
                if ($debt) {
                    $bal = min((float) $debt->amount, round($debt->balance + $item->amount * $item->quantity, 2));
                    $debt->update(['balance' => $bal, 'status' => $bal >= $debt->amount ? 'pendiente' : 'parcial']);
                }
            }
            $doc->update(['status' => 'anulado', 'void_reason' => $reason, 'voided_at' => now(), 'voided_by' => $userId]);
        });
    }

    public function statement(Student $student): array
    {
        $debts = $student->debts()->orderBy('due_on')->get();
        $docs = PaymentDocument::with('items')->where('student_id', $student->id)->orderByDesc('issued_on')->get();

        return [
            'debts' => $debts,
            'documents' => $docs,
            'total_debt' => (float) $debts->whereIn('status', ['pendiente', 'parcial'])->sum('balance'),
            'overdue' => (float) $debts->whereIn('status', ['pendiente', 'parcial'])->filter(fn ($d) => $d->due_on && $d->due_on->isPast())->sum('balance'),
            'total_paid' => (float) $docs->where('status', 'emitido')->sum('total'),
        ];
    }
}
