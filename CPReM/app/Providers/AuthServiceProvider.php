<?php

namespace App\Providers;

use App\Models\Equipment;
use App\Models\PmRecord;
use App\Policies\EquipmentPolicy;
use App\Policies\PmRecordPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        Equipment::class => EquipmentPolicy::class,
        PmRecord::class  => PmRecordPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();
    }
}