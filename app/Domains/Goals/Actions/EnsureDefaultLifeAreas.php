<?php

namespace App\Domains\Goals\Actions;

use App\Domains\Goals\Models\LifeArea;
use App\Domains\Identity\Models\Household;

class EnsureDefaultLifeAreas
{
    /**
     * Give a household the default areas once. Areas it renamed, archived or added are left alone.
     */
    public function handle(Household $household): void
    {
        if (LifeArea::query()->forHousehold($household)->exists()) {
            return;
        }

        foreach (LifeArea::DEFAULTS as $position => $area) {
            (new LifeArea([...$area, 'position' => $position]))->household()->associate($household)->save();
        }
    }
}
