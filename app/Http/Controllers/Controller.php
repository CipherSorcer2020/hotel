<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

abstract class Controller
{
    /**
     * Record a staff action for the audit trail.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    protected function audit(
        Request $request,
        string $action,
        string $entityType,
        ?int $entityId,
        string $description,
        array $oldValues = [],
        array $newValues = []
    ): void {
        AuditLog::create([
            'user_id' => $request->user()?->id,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues ?: null,
            'new_values' => $newValues ?: null,
            'ip_address' => $request->ip(),
        ]);
    }

    /**
     * Generate the next human-friendly reference such as RES-1025.
     */
    protected function nextReference(string $prefix, string $table, string $column, int $start = 1001): string
    {
        $last = DB::table($table)->max($column);

        $sequence = $last === null ? $start : (int) Str::afterLast((string) $last, '-') + 1;

        return $prefix.'-'.$sequence;
    }

    /**
     * Recalculate an invoice from its completed payments.
     */
    protected function refreshInvoice(Invoice $invoice): void
    {
        $paid = (float) $invoice->payments()->where('status', 'completed')->sum('amount');
        $total = (float) $invoice->total;

        $status = match (true) {
            $paid <= 0 => 'issued',
            $paid >= $total => 'paid',
            default => 'partially_paid',
        };

        $invoice->update([
            'amount_paid' => $paid,
            'amount_due' => max(0, $total - $paid),
            'status' => $status,
        ]);
    }
}
