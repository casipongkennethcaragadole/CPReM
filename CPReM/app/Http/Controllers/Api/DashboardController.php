<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\PmRecord;
use App\Enums\EquipmentStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * GET /api/dashboard
     * Returns all stats needed for the dashboard overview.
     */
    public function index(): JsonResponse
    {
        // ── Equipment counts ──────────────────────────────────────────────────
        $totalEquipment = Equipment::count();

        $equipmentByType = Equipment::select('equipment_type_id', DB::raw('count(*) as total'))
            ->with('type:id,name,slug')
            ->groupBy('equipment_type_id')
            ->get()
            ->map(fn ($row) => [
                'type'  => $row->type->name,
                'slug'  => $row->type->slug,
                'total' => $row->total,
            ]);

        // ── PM record counts (only for existing equipment) ────────────────────
        $totalPmRecords = PmRecord::whereHas('equipment')->count();

        $pendingAcknowledgement = PmRecord::whereHas('equipment')
            ->whereNull('acknowledged_at')
            ->count();

        $pmThisMonth = PmRecord::whereHas('equipment')
            ->whereMonth('date_conducted', now()->month)
            ->whereYear('date_conducted', now()->year)
            ->count();

        // ── Equipment status breakdown ─────────────────────────────────────────
        $statusBreakdown = PmRecord::select('equipment_status', DB::raw('count(*) as total'))
            ->groupBy('equipment_status')
            ->get()
            ->map(fn ($row) => [
                'status' => $row->equipment_status->value,
                'label'  => $row->equipment_status->label(),
                'total'  => $row->total,
            ]);

        // ── Equipment with issues (latest PM is not serviceable) ───────────────
        $equipmentWithIssues = Equipment::with([
            'type:id,name',
            'office:id,name',
            'accountableOfficer:id,name',
        ])
        ->whereHas('pmRecords', fn ($q) =>
            $q->whereIn('equipment_status', [
                EquipmentStatus::ForRepair->value,
                EquipmentStatus::ForPartsReplacement->value,
                EquipmentStatus::Unserviceable->value,
            ])
            ->latest('date_conducted')
            ->limit(1)
        )
        ->limit(5)
        ->get()
        ->map(fn ($e) => [
            'id'             => $e->id,
            'brand'          => $e->brand,
            'model'          => $e->model,
            'serial_number'  => $e->serial_number,
            'type'           => $e->type?->name,
            'office'         => $e->office?->name,
            'officer'        => $e->accountableOfficer?->name ?? '—',
        ]);

        // ── Recent PM records (existing equipment only) ───────────────────────
        $recentPm = PmRecord::with([
            'equipment:id,brand,model,serial_number,equipment_type_id',
            'equipment.type:id,name',
            'performedBy:id,name',
        ])
        ->whereHas('equipment')
        ->latest('date_conducted')
        ->limit(5)
        ->get()
        ->map(fn ($r) => [
            'id'               => $r->id,
            'date_conducted'   => $r->date_conducted->toDateString(),
            'equipment'        => "{$r->equipment->brand} {$r->equipment->model}",
            'type'             => $r->equipment?->type?->name ?? '—',
            'performed_by'     => $r->performedBy?->name ?? '—',
            'equipment_status' => [
                'value' => $r->equipment_status->value,
                'label' => $r->equipment_status->label(),
            ],
            'is_acknowledged'  => $r->is_acknowledged,
        ]);

        // ── PM per quarter (existing equipment only) ──────────────────────────
        $pmPerMonth = PmRecord::select(
                DB::raw('YEAR(date_conducted) as year'),
                DB::raw('QUARTER(date_conducted) as quarter'),
                DB::raw('count(*) as total')
            )
            ->whereHas('equipment')
            ->where('date_conducted', '>=', now()->subMonths(12)->startOfMonth())
            ->groupBy('year', 'quarter')
            ->orderBy('year')
            ->orderBy('quarter')
            ->get()
            ->map(fn ($row) => [
                'month' => 'Q' . $row->quarter . ' ' . $row->year,
                'total' => $row->total,
            ]);

        // ── Due for PM ────────────────────────────────────────────────────────
        // Equipment whose next_due_date (last PM + type interval) is overdue or within 30 days.
        // We compute this in PHP since next_due_date is a model accessor.
        $dueForPm = Equipment::with([
                'type:id,name,slug,pm_interval_months',
                'office:id,name',
                'accountableOfficer:id,name',
            ])
            ->get()
            ->map(function ($e) {
                $status      = $e->pm_status;
                $nextDueDate = $e->next_due_date;
                return [
                    'id'            => $e->id,
                    'brand'         => $e->brand,
                    'model'         => $e->model,
                    'type'          => $e->type?->name,
                    'office'        => $e->office?->name,
                    'officer'       => $e->accountableOfficer?->name ?? '—',
                    'pm_status'     => $status,
                    'next_due_date' => $nextDueDate?->toDateString(),
                ];
            })
            ->filter(fn ($e) => in_array($e['pm_status'], ['overdue', 'due_soon', 'never_serviced']))
            ->sortBy(fn ($e) => match($e['pm_status']) {
                'overdue'         => 0,
                'never_serviced'  => 1,
                'due_soon'        => 2,
                default           => 3,
            })
            ->values()
            ->take(10);

        $overdueCount      = $dueForPm->where('pm_status', 'overdue')->count();
        $dueSoonCount      = $dueForPm->where('pm_status', 'due_soon')->count();
        $neverServicedCount = $dueForPm->where('pm_status', 'never_serviced')->count();

        return response()->json([
            'equipment' => [
                'total'      => $totalEquipment,
                'by_type'    => $equipmentByType,
            ],
            'pm_records' => [
                'total'                  => $totalPmRecords,
                'this_month'             => $pmThisMonth,
                'pending_acknowledgement' => $pendingAcknowledgement,
                'per_month'              => $pmPerMonth,
                'status_breakdown'       => $statusBreakdown,
            ],
            'equipment_with_issues' => $equipmentWithIssues,
            'recent_pm'             => $recentPm,
            'due_for_pm' => [
                'overdue'         => $overdueCount,
                'due_soon'        => $dueSoonCount,
                'never_serviced'  => $neverServicedCount,
                'items'           => $dueForPm,
            ],
        ]);
    }
}