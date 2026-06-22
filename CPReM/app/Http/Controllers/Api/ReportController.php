<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Office;
use App\Models\PmRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'period_type' => 'required|in:monthly,quarterly,yearly',
            'year'        => 'required|integer|min:2020|max:2099',
            'office_id'   => 'nullable|exists:offices,id',
        ]);

        $periodType = $validated['period_type'];
        $year       = $validated['year'];
        $officeId   = $validated['office_id'] ?? null;

        // ── Base query ──────────────────────────────────────────────────────
        $query = PmRecord::with([
            'equipment:id,brand,model,serial_number,equipment_type_id,office_id',
            'equipment.type:id,name',
            'equipment.office:id,name,division',
        ])
        ->whereYear('date_conducted', $year)
        ->whereHas('equipment', fn ($q) =>
            $officeId ? $q->where('office_id', $officeId) : $q
        );

        // ── Summary stats ───────────────────────────────────────────────────
        $total               = (clone $query)->count();
        $acknowledged        = (clone $query)->whereNotNull('acknowledged_at')->count();
        $pending             = $total - $acknowledged;
        $serviceable         = (clone $query)->where('equipment_status', 'serviceable')->count();
        $forRepair           = (clone $query)->where('equipment_status', 'for_repair')->count();
        $forParts            = (clone $query)->where('equipment_status', 'for_parts_replacement')->count();
        $unserviceable       = (clone $query)->where('equipment_status', 'unserviceable')->count();

        // ── Period breakdown ────────────────────────────────────────────────
        if ($periodType === 'monthly') {
            $breakdown = (clone $query)
                ->select(DB::raw('MONTH(date_conducted) as period'), DB::raw('count(*) as total'),
                    DB::raw("SUM(CASE WHEN equipment_status = 'serviceable' THEN 1 ELSE 0 END) as serviceable"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'for_repair' THEN 1 ELSE 0 END) as for_repair"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                    DB::raw("SUM(CASE WHEN acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
                )
                ->groupBy(DB::raw('MONTH(date_conducted)'))
                ->orderBy(DB::raw('MONTH(date_conducted)'))
                ->get()
                ->map(fn ($r) => [
                    'label'        => date('F', mktime(0,0,0,$r->period,1)),
                    'total'        => $r->total,
                    'serviceable'  => $r->serviceable,
                    'for_repair'   => $r->for_repair,
                    'for_parts'    => $r->for_parts,
                    'unserviceable'=> $r->unserviceable,
                    'acknowledged' => $r->acknowledged,
                ]);
        } elseif ($periodType === 'quarterly') {
            $breakdown = (clone $query)
                ->select(DB::raw('QUARTER(date_conducted) as period'), DB::raw('count(*) as total'),
                    DB::raw("SUM(CASE WHEN equipment_status = 'serviceable' THEN 1 ELSE 0 END) as serviceable"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'for_repair' THEN 1 ELSE 0 END) as for_repair"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                    DB::raw("SUM(CASE WHEN equipment_status = 'unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                    DB::raw("SUM(CASE WHEN acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
                )
                ->groupBy(DB::raw('QUARTER(date_conducted)'))
                ->orderBy(DB::raw('QUARTER(date_conducted)'))
                ->get()
                ->map(fn ($r) => [
                    'label'        => 'Q' . $r->period,
                    'total'        => $r->total,
                    'serviceable'  => $r->serviceable,
                    'for_repair'   => $r->for_repair,
                    'for_parts'    => $r->for_parts,
                    'unserviceable'=> $r->unserviceable,
                    'acknowledged' => $r->acknowledged,
                ]);
        } else {
            // yearly — single row
            $breakdown = collect([[
                'label'        => (string) $year,
                'total'        => $total,
                'serviceable'  => $serviceable,
                'for_repair'   => $forRepair,
                'for_parts'    => $forParts,
                'unserviceable'=> $unserviceable,
                'acknowledged' => $acknowledged,
            ]]);
        }

        // ── Per-office breakdown ─────────────────────────────────────────────
        $byOffice = PmRecord::select(
                'offices.id as office_id',
                'offices.name as office_name',
                'offices.division',
                DB::raw('count(*) as total'),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status = 'serviceable' THEN 1 ELSE 0 END) as serviceable"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status = 'for_repair' THEN 1 ELSE 0 END) as for_repair"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status = 'for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status = 'unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                DB::raw("SUM(CASE WHEN pm_records.acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
            )
            ->join('equipment', 'pm_records.equipment_id', '=', 'equipment.id')
            ->join('offices', 'equipment.office_id', '=', 'offices.id')
            ->whereYear('pm_records.date_conducted', $year)
            ->when($officeId, fn ($q) => $q->where('offices.id', $officeId))
            ->groupBy('offices.id', 'offices.name', 'offices.division')
            ->orderBy('offices.name')
            ->get();

        // ── Office info ──────────────────────────────────────────────────────
        $office = $officeId ? Office::find($officeId) : null;

        return response()->json([
            'meta' => [
                'period_type' => $periodType,
                'year'        => $year,
                'office'      => $office ? ['id' => $office->id, 'name' => $office->name, 'division' => $office->division] : null,
                'generated_at'=> now()->toDateTimeString(),
            ],
            'summary' => [
                'total'        => $total,
                'acknowledged' => $acknowledged,
                'pending'      => $pending,
                'serviceable'  => $serviceable,
                'for_repair'   => $forRepair,
                'for_parts'    => $forParts,
                'unserviceable'=> $unserviceable,
            ],
            'breakdown' => $breakdown,
            'by_office'  => $byOffice,
        ]);
    }
}