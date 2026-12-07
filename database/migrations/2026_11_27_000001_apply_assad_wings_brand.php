<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceSetting('site_name', 'Assad Tour and Trevel', 'Assad Wings Tours and Travel');
        $this->replaceSetting('logo_path', '/brand/assad-wordmark.svg', '/brand/assad-wings-horizontal.png');
        SiteSetting::forgetCache();
    }

    public function down(): void
    {
        $this->replaceSetting('site_name', 'Assad Wings Tours and Travel', 'Assad Tour and Trevel');
        $this->replaceSetting('logo_path', '/brand/assad-wings-horizontal.png', '/brand/assad-wordmark.svg');
        SiteSetting::forgetCache();
    }

    private function replaceSetting(string $key, string $previous, string $new): void
    {
        DB::table('site_settings')->where('key', $key)->where('value', $previous)->update(['value' => $new]);
    }
};
