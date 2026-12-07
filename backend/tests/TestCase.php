<?php

namespace Tests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Primer dia laborable (dilluns a divendres) en què un client pot demanar cita: respecta l'antelació mínima configurada. */
    protected function firstBookableDay(): CarbonImmutable
    {
        $date = CarbonImmutable::today()->addDays((int) config('taller.min_days_ahead'));
        while ($date->isWeekend()) {
            $date = $date->addDay();
        }

        return $date;
    }
}
