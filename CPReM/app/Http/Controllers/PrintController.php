<?php

namespace App\Http\Controllers;

use App\Models\Office;
use App\Models\PmRecord;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PrintController extends Controller
{
    public function pmRecord(Request $request, int $id)
    {
        $token = $request->query('token');
        if (!$token) abort(401, 'Unauthorized');

        $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if (!$pat) abort(401, 'Invalid token');

        $record = PmRecord::with([
            'equipment.type',
            'equipment.office',
            'equipment.accountableOfficer',
            'performedBy',
            'technicalPartner',
            'acknowledgedBy',
            'checklistItems.template',
        ])->findOrFail($id);

        $sections = $record->checklistItems
            ->groupBy(fn ($item) => $item->template?->section ?? 'Other');

        return view('print.pm-record', compact('record', 'sections'));
    }

    public function report(Request $request)
    {
        $token = $request->query('token');
        if (!$token) abort(401, 'Unauthorized');

        $pat = \Laravel\Sanctum\PersonalAccessToken::findToken($token);
        if (!$pat) abort(401, 'Invalid token');

        $periodType = $request->query('period_type', 'quarterly');
        $year       = (int) $request->query('year', date('Y'));
        $officeId   = $request->query('office_id');

        $base = PmRecord::whereYear('date_conducted', $year)
            ->whereHas('equipment', fn ($q) =>
                $officeId ? $q->where('office_id', $officeId) : $q
            );

        $total         = (clone $base)->count();
        $acknowledged  = (clone $base)->whereNotNull('acknowledged_at')->count();
        $pending       = $total - $acknowledged;
        $serviceable   = (clone $base)->where('equipment_status', 'serviceable')->count();
        $forRepair     = (clone $base)->where('equipment_status', 'for_repair')->count();
        $forParts      = (clone $base)->where('equipment_status', 'for_parts_replacement')->count();
        $unserviceable = (clone $base)->where('equipment_status', 'unserviceable')->count();

        if ($periodType === 'monthly') {
            $breakdown = (clone $base)
                ->select(
                    DB::raw('MONTH(date_conducted) as period'),
                    DB::raw('count(*) as total'),
                    DB::raw("SUM(CASE WHEN equipment_status='serviceable' THEN 1 ELSE 0 END) as serviceable"),
                    DB::raw("SUM(CASE WHEN equipment_status='for_repair' THEN 1 ELSE 0 END) as for_repair"),
                    DB::raw("SUM(CASE WHEN equipment_status='for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                    DB::raw("SUM(CASE WHEN equipment_status='unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                    DB::raw("SUM(CASE WHEN acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
                )
                ->groupBy(DB::raw('MONTH(date_conducted)'))
                ->orderBy(DB::raw('MONTH(date_conducted)'))
                ->get()
                ->map(fn ($r) => [
                    'label'         => date('F', mktime(0,0,0,$r->period,1)),
                    'total'         => $r->total,
                    'serviceable'   => $r->serviceable,
                    'for_repair'    => $r->for_repair,
                    'for_parts'     => $r->for_parts,
                    'unserviceable' => $r->unserviceable,
                    'acknowledged'  => $r->acknowledged,
                ]);
        } elseif ($periodType === 'quarterly') {
            $breakdown = (clone $base)
                ->select(
                    DB::raw('QUARTER(date_conducted) as period'),
                    DB::raw('count(*) as total'),
                    DB::raw("SUM(CASE WHEN equipment_status='serviceable' THEN 1 ELSE 0 END) as serviceable"),
                    DB::raw("SUM(CASE WHEN equipment_status='for_repair' THEN 1 ELSE 0 END) as for_repair"),
                    DB::raw("SUM(CASE WHEN equipment_status='for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                    DB::raw("SUM(CASE WHEN equipment_status='unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                    DB::raw("SUM(CASE WHEN acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
                )
                ->groupBy(DB::raw('QUARTER(date_conducted)'))
                ->orderBy(DB::raw('QUARTER(date_conducted)'))
                ->get()
                ->map(fn ($r) => [
                    'label'         => 'Q' . $r->period,
                    'total'         => $r->total,
                    'serviceable'   => $r->serviceable,
                    'for_repair'    => $r->for_repair,
                    'for_parts'     => $r->for_parts,
                    'unserviceable' => $r->unserviceable,
                    'acknowledged'  => $r->acknowledged,
                ]);
        } else {
            $breakdown = collect([[
                'label'         => (string) $year,
                'total'         => $total,
                'serviceable'   => $serviceable,
                'for_repair'    => $forRepair,
                'for_parts'     => $forParts,
                'unserviceable' => $unserviceable,
                'acknowledged'  => $acknowledged,
            ]]);
        }

        $byOffice = PmRecord::select(
                'offices.id as office_id',
                'offices.name as office_name',
                'offices.division',
                DB::raw('count(*) as total'),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status='serviceable' THEN 1 ELSE 0 END) as serviceable"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status='for_repair' THEN 1 ELSE 0 END) as for_repair"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status='for_parts_replacement' THEN 1 ELSE 0 END) as for_parts"),
                DB::raw("SUM(CASE WHEN pm_records.equipment_status='unserviceable' THEN 1 ELSE 0 END) as unserviceable"),
                DB::raw("SUM(CASE WHEN pm_records.acknowledged_at IS NOT NULL THEN 1 ELSE 0 END) as acknowledged")
            )
            ->join('equipment', 'pm_records.equipment_id', '=', 'equipment.id')
            ->join('offices', 'equipment.office_id', '=', 'offices.id')
            ->whereYear('pm_records.date_conducted', $year)
            ->when($officeId, fn ($q) => $q->where('offices.id', $officeId))
            ->groupBy('offices.id', 'offices.name', 'offices.division')
            ->orderBy('offices.name')
            ->get();

        $office      = $officeId ? Office::find($officeId) : null;
        $generatedAt = now()->format('F d, Y h:i A');
        $periodLabel = ucfirst($periodType);
        $summary     = compact('total', 'acknowledged', 'pending', 'serviceable', 'forRepair', 'forParts', 'unserviceable');

        return view('print.report', compact(
            'summary', 'breakdown', 'byOffice',
            'office', 'year', 'periodType', 'periodLabel', 'generatedAt'
        ));
    }
}