<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const SETTINGS = [
        'site_name' => ['Assad Wings Tours and Travel', 'Coast Rider Tour Company Limited'],
        'logo_path' => ['/brand/assad-wings-horizontal.png', '/brand/coast-rider-horizontal.png'],
    ];

    public function up(): void
    {
        $this->updateSettings(0, 1);
    }

    public function down(): void
    {
        $this->updateSettings(1, 0);
    }

    private function updateSettings(int $from, int $to): void
    {
        foreach (self::SETTINGS as $key => $values) {
            DB::table('site_settings')
                ->where('key', $key)
                ->where('value', $values[$from])
                ->update(['value' => $values[$to]]);
        }

        SiteSetting::forgetCache();
    }
};
