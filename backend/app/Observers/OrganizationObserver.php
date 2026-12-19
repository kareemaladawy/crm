<?php

namespace App\Observers;

use App\Models\Organization;
use Database\Seeders\DefaultPipelineSeeder;

class OrganizationObserver
{
    public function created(Organization $organization): void
    {
        DefaultPipelineSeeder::createFor($organization);
    }
}
