<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RentalVehicle extends Model
{
    public $timestamps = false;

    protected $fillable = ['name', 'passengers', 'image_path', 'currency', 'self_drive_rate', 'with_driver_rate'];

    public function rateFor(string $mode): ?float
    {
        $rate = match ($mode) {
            'self-drive' => $this->self_drive_rate,
            'with-driver' => $this->with_driver_rate,
            default => null,
        };

        return $rate === null ? null : (float) $rate;
    }

    public function card(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'passengers' => $this->passengers,
            'image' => $this->image_path,
            'isIllustration' => str_starts_with($this->image_path, '/images/experiences/'),
            'currency' => $this->currency,
            'selfDriveRate' => $this->rateFor('self-drive'),
            'withDriverRate' => $this->rateFor('with-driver'),
        ];
    }
}
