<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->replaceBrand(
            'Zola Tours & Safaris',
            'Assad Tour and Trevel',
            '/brand/zola-tours-logo.jpeg',
            '/brand/assad-wordmark.svg',
        );
    }

    public function down(): void
    {
        $this->replaceBrand(
            'Assad Tour and Trevel',
            'Zola Tours & Safaris',
            '/brand/assad-wordmark.svg',
            '/brand/zola-tours-logo.jpeg',
        );
    }

    private function replaceBrand(string $oldName, string $newName, string $oldLogo, string $newLogo): void
    {
        DB::table('site_settings')->where('key', 'site_name')->where('value', $oldName)->update(['value' => $newName]);
        DB::table('site_settings')->where('key', 'logo_path')->where('value', $oldLogo)->update(['value' => $newLogo]);

        $suffix = ' | '.$oldName;
        DB::table('tours')->select('id', 'meta_title')->where('meta_title', 'like', '%'.$suffix)
            ->eachById(function (object $tour) use ($suffix, $newName): void {
                if (str_ends_with($tour->meta_title, $suffix)) {
                    $title = substr($tour->meta_title, 0, -strlen($suffix));
                    DB::table('tours')->where('id', $tour->id)->update(['meta_title' => $title.' | '.$newName]);
                }
            });
    }
};
