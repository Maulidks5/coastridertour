<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MIKUMI = '/images/tours/mikumi-day-safari/';
    private const MIKUMI_TWO = '/images/tours/mikumi-two-day-safari/';
    private const NYERERE = '/images/tours/nyerere-three-day-safari/';
    private const NORTHERN = '/images/tours/northern-circuit-safari/';

    public function up(): void
    {
        DB::transaction(function (): void {
            $this->replaceImage('mikumi-day-safari-zanzibar', self::MIKUMI.'cover.webp', self::MIKUMI.'gallery/mikumi-landscape.webp');
            $this->replaceImage('mikumi-day-safari-zanzibar', self::MIKUMI.'gallery/mikumi-landscape.webp', self::MIKUMI_TWO.'gallery/mikumi-giraffe.webp', 'Giraffe in Mikumi National Park');
            $this->replaceImage('mikumi-safari-zanzibar', self::MIKUMI_TWO.'gallery/game-drive.webp', self::MIKUMI.'gallery/mikumi-zebra.webp', 'Zebras in Mikumi National Park');
            $this->replaceImage('nyerere-day-safari-zanzibar', self::NYERERE.'gallery/river-elephants.webp', self::NYERERE.'gallery/lion-cubs.webp', 'Lion cubs in Tanzania');
            $this->replaceImage('nyerere-safari-zanzibar', self::NYERERE.'gallery/giraffe-game-drive.webp', self::NYERERE.'gallery/hippos.webp');
            $this->replaceImage('nyerere-safari-zanzibar', self::NYERERE.'gallery/hippos.webp', self::NYERERE.'cover.webp', 'Elephants bathing in a Tanzanian river');
            $this->replaceImage('nyerere-safari-zanzibar', self::NYERERE.'gallery/river-elephants.webp', self::NYERERE.'gallery/lion-cubs.webp', 'Lion cubs in Tanzania');
            $this->replaceImage('tanzania-budget-safari-arusha', self::NORTHERN.'gallery/manyara-flamingos.webp', self::NORTHERN.'gallery/manyara-zebras.webp', 'Zebras and flamingos at Lake Manyara');

            $this->expandDay('mikumi-day-safari-zanzibar', 'Mikumi',
                'Fly from Zanzibar to Mikumi, subject to availability. Spend the day on a guided game drive with a lunch break, then return to Zanzibar and transfer to your hotel.');
            $this->expandDay('nyerere-day-safari-zanzibar', 'Nyerere',
                'Fly from Zanzibar to Nyerere, subject to availability. Explore the park by 4x4 with a lunch stop, then return to Zanzibar and transfer to your hotel.');
        });
    }

    private function replaceImage(string $package, string $original, string $replacement, ?string $alt = null): void
    {
        $tour = DB::table('tours')->where('safari_package_key', $package);
        if ($alt === null) {
            $tour->where('cover_image_path', $original)->update(['cover_image_path' => $replacement]);
            return;
        }

        $id = $tour->value('id');
        if ($id && ! DB::table('tour_images')->where('tour_id', $id)->where('path', $replacement)->exists()) {
            DB::table('tour_images')->where('tour_id', $id)->where('path', $original)
                ->update(['path' => $replacement, 'alt_text' => $alt]);
        }
    }

    private function expandDay(string $package, string $park, string $original): void
    {
        $id = DB::table('tours')->where('safari_package_key', $package)->value('id');
        if (! $id) {
            return;
        }

        $itinerary = DB::table('tour_itinerary_items')->where('tour_id', $id)->get();
        $entry = $itinerary->first();
        if ($itinerary->count() !== 1 || $entry->time_label !== 'Day 1' || $entry->title !== "$park game drive" || $entry->description !== $original) {
            return;
        }

        $stages = [
            ['Morning', 'Depart from Zanzibar', "Transfer from your hotel for the domestic flight to $park, subject to availability."],
            ['Arrival', "Meet your guide in $park", 'Meet your safari guide at the airstrip and continue by 4x4.'],
            ['Game drive', "Explore $park National Park", 'Follow your guide through the park, with the route shaped by wildlife activity and conditions.'],
            ['Lunch', 'Pause for lunch', 'Take a break for the included lunch and drinking water during the safari.'],
            ['Return', 'Fly back to Zanzibar', 'Transfer to the airstrip for your return flight, subject to availability, then continue back to your hotel.'],
        ];

        foreach ($stages as $order => [$label, $title, $description]) {
            $values = ['time_label' => $label, 'title' => $title, 'description' => $description, 'sort_order' => $order, 'updated_at' => now()];
            if ($order === 0) {
                DB::table('tour_itinerary_items')->where('id', $entry->id)->update($values);
            } else {
                DB::table('tour_itinerary_items')->insert($values + ['tour_id' => $id, 'created_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Catalogue content remains editable after the migration.
    }
};
