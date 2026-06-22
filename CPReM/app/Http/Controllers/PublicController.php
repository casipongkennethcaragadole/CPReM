<?php

namespace App\Http\Controllers;

use App\Models\Equipment;

class PublicController extends Controller
{
    public function equipmentQr(int $id)
    {
        $equipment = Equipment::with([
            'type',
            'office',
            'accountableOfficer',
            'pmRecords' => fn ($q) => $q->with('performedBy')->latest('date_conducted')->limit(10),
        ])->findOrFail($id);

        return view('public.equipment-qr', compact('equipment'));
    }
}