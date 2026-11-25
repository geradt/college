<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\ReadsSourceData;
use Illuminate\Database\Seeder;

/** Sectors, regions, counties, fields, credentials, outlooks and strength metrics. */
class LookupSeeder extends Seeder
{
    use ReadsSourceData;

    public function run(): void
    {
        $this->sync('sectors', $this->source('sectors.json', 'sectors'));
        $this->sync('regions', $this->source('regions.json', 'regions'));
        $this->sync('counties', $this->source('counties.json', 'counties'));
        $this->sync('fields', $this->source('fields.json', 'fields'));
        $this->sync('credentials', $this->source('credentials.json', 'credentials'), 'code');
        $this->sync('outlooks', $this->source('outlooks.json', 'outlooks'));
        $this->sync('strength_metrics', $this->source('strength-metrics.json', 'strength_metrics'));
    }
}
