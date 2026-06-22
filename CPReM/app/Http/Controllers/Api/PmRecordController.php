<?php

namespace App\Http\Controllers\Api;

use App\Enums\ConditionStatus;
use App\Enums\EquipmentStatus;
use App\Enums\PerformedStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcknowledgePmRecordRequest;
use App\Http\Requests\StorePmRecordRequest;
use App\Http\Requests\UpdatePmRecordRequest;
use App\Http\Resources\PmRecordResource;
use App\Models\Equipment;
use App\Models\PmRecord;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class PmRecordController extends Controller
{
    /**
     * GET /api/pm-records
     * Returns equipment list with PM summary (for the PM Records index page)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Equipment::with([
            'type:id,name,slug',
            'office:id,name',
            'accountableOfficer:id,name',
        ])
        ->withCount('pmRecords')
        ->with(['pmRecords' => fn ($q) =>
            $q->latest('date_conducted')->limit(1)
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(fn ($q) =>
                $q->where('brand', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('serial_number', 'like', "%{$search}%")
            );
        }

        if ($request->filled('equipment_type_id')) {
            $query->where('equipment_type_id', $request->equipment_type_id);
        }

        $equipment = $query->orderBy('brand')->paginate($request->per_page ?? 15);

        return response()->json([
            'data' => $equipment->getCollection()->map(fn ($e) => [
                'id'               => $e->id,
                'brand'            => $e->brand,
                'model'            => $e->model,
                'serial_number'    => $e->serial_number,
                'type'             => $e->type,
                'office'           => $e->office,
                'pm_records_count' => $e->pm_records_count,
                'last_pm'          => $e->pmRecords->first() ? [
                    'id'               => $e->pmRecords->first()->id,
                    'date_conducted'   => $e->pmRecords->first()->date_conducted->toDateString(),
                    'equipment_status' => [
                        'value' => $e->pmRecords->first()->equipment_status->value,
                        'label' => $e->pmRecords->first()->equipment_status->label(),
                    ],
                    'is_acknowledged'  => $e->pmRecords->first()->is_acknowledged,
                ] : null,
            ]),
            'current_page' => $equipment->currentPage(),
            'last_page'    => $equipment->lastPage(),
            'per_page'     => $equipment->perPage(),
            'total'        => $equipment->total(),
        ]);
    }

    /**
     * GET /api/equipment/{equipment}/pm-records
     * PM history for a specific equipment
     */
    public function byEquipment(Request $request, Equipment $equipment): JsonResponse
    {
        $records = PmRecord::with([
            'performedBy:id,name,position_title',
            'technicalPartner:id,name',
            'acknowledgedBy:id,name',
        ])
        ->where('equipment_id', $equipment->id)
        ->latest('date_conducted')
        ->paginate($request->per_page ?? 15);

        return response()->json([
            'equipment' => [
                'id'            => $equipment->id,
                'brand'         => $equipment->brand,
                'model'         => $equipment->model,
                'serial_number' => $equipment->serial_number,
                'type'          => $equipment->load('type')->type,
                'office'        => $equipment->load('office')->office,
            ],
            'data'         => PmRecordResource::collection($records)->resolve(),
            'current_page' => $records->currentPage(),
            'last_page'    => $records->lastPage(),
            'per_page'     => $records->perPage(),
            'total'        => $records->total(),
        ]);
    }

    /**
     * POST /api/pm-records
     */
    public function store(StorePmRecordRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $pmRecord = DB::transaction(function () use ($validated) {
            $record = PmRecord::create([
                'equipment_id'         => $validated['equipment_id'],
                'performed_by_id'      => $validated['performed_by_id'],
                'technical_partner_id' => $validated['technical_partner_id'] ?? null,
                'date_conducted'       => $validated['date_conducted'],
                'diagnosis'            => $validated['diagnosis'] ?? null,
                'action_taken'         => $validated['action_taken'] ?? null,
                'equipment_status'     => $validated['equipment_status'],
            ]);

            $record->checklistItems()->insert(
                collect($validated['checklist_items'])->map(fn ($item) => [
                    'pm_record_id'          => $record->id,
                    'checklist_template_id' => $item['checklist_template_id'],
                    'performed'             => $item['performed'],
                    'condition'             => $item['condition'],
                    'notes'                 => $item['notes'] ?? null,
                    'created_at'            => now(),
                    'updated_at'            => now(),
                ])->all()
            );

            return $record;
        });

        return (new PmRecordResource(
            $pmRecord->load([
                'equipment.type', 'equipment.office', 'equipment.accountableOfficer',
                'performedBy', 'technicalPartner', 'checklistItems.template',
            ])
        ))->response()->setStatusCode(201);
    }

    /**
     * GET /api/pm-records/{pmRecord}
     */
    public function show(PmRecord $pmRecord): PmRecordResource
    {
        return new PmRecordResource(
            $pmRecord->load([
                'equipment.type', 'equipment.office', 'equipment.accountableOfficer',
                'performedBy', 'technicalPartner', 'acknowledgedBy',
                'checklistItems.template',
            ])
        );
    }

    /**
     * PUT /api/pm-records/{pmRecord}
     */
    public function update(UpdatePmRecordRequest $request, PmRecord $pmRecord): PmRecordResource
    {
        $pmRecord->update($request->validated());

        return new PmRecordResource($pmRecord->load([
            'performedBy', 'technicalPartner', 'checklistItems.template',
        ]));
    }

    /**
     * POST /api/pm-records/{pmRecord}/acknowledge
     */
    public function acknowledge(AcknowledgePmRecordRequest $request, PmRecord $pmRecord): PmRecordResource|JsonResponse
    {
        if ($pmRecord->is_acknowledged)
            return response()->json(['message' => 'Already acknowledged.'], 422);

        $pmRecord->update([
            'acknowledged_by_id' => $request->user()->id,
            'acknowledged_at'    => now(),
        ]);

        return new PmRecordResource($pmRecord->load('acknowledgedBy'));
    }
}