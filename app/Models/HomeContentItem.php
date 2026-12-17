<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomeContentItem extends Model
{
    public const ABOUT_TITLES = ['Experienced Local Guides', 'Reliable Private Transport', 'Personalized Experiences', 'Fast WhatsApp Support'];

    protected $fillable = ['section', 'title', 'description', 'meta', 'icon', 'sort_order', 'is_active', 'image_path', 'tour_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'tour_id' => 'integer'];
    }
}
