<?php

namespace App\Console\Commands;

use Database\Seeders\CoastRiderZanzibarExcursionsSeeder;
use Illuminate\Console\Command;

class ImportZanzibarCatalogue extends Command
{
    protected $signature = 'zanzibar:catalogue
        {--refresh-photos : Replace the existing catalogue covers and galleries only}
        {--publish : Publish after operator verification and archive superseded Zanzibar excursions}
        {--operator-verified : Confirm that admissions, inclusions, imagery, pickup zones and traveler policies were reviewed}';

    protected $description = 'Import the Coast Rider Zanzibar catalogue as drafts or publish the reviewed catalogue';

    public function handle(CoastRiderZanzibarExcursionsSeeder $seeder): int
    {
        if ($this->option('refresh-photos')) {
            if (! app()->environment('local', 'testing') || $this->option('publish')) {
                $this->error('Refresh photos on their own in the local review catalogue.');

                return self::FAILURE;
            }

            $count = $seeder->refreshPhotos();
            $this->info("Updated covers and galleries for {$count} excursions.");

            return self::SUCCESS;
        }

        $publish = (bool) $this->option('publish');
        if ($publish && app()->isProduction() && ! $this->option('operator-verified')) {
            $this->error('Confirm package facts with your operators before publishing.');

            return self::FAILURE;
        }

        $seeder->run($publish);
        $this->info($publish ? 'Zanzibar catalogue published. Superseded packages were archived.' : 'Zanzibar catalogue drafts are ready for review.');

        return self::SUCCESS;
    }
}
