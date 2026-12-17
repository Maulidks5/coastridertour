<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeContentItem;
use App\Models\Tour;
use App\Support\HomePhotoCollage;
use App\Support\WebImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class HomePhotoCollageController extends Controller
{
    public function edit(HomePhotoCollage $collage): Response
    {
        $tours = $collage->tours()->orderBy('title')->get([
            'id', 'title', 'slug', 'experience_type', 'zanzibar_package_key', 'safari_package_key',
        ]);

        return Inertia::render('Admin/Cms/HomePhotoCollage', [
            'photos' => $collage->photos()->get()->map(fn (HomeContentItem $photo): array => [
                'id' => $photo->id,
                'title' => $photo->title,
                'tour_id' => $photo->tour_id,
                'originalTour' => $photo->meta ? $collage->linkedTour($photo, $tours)?->title : null,
                'imagePath' => $photo->image_path,
                'is_active' => $photo->is_active,
            ]),
            'tours' => $tours->map(fn (Tour $tour): array => [
                'id' => $tour->id, 'title' => $tour->title, 'isSafari' => $tour->experience_type === 'safari',
            ]),
        ]);
    }

    public function update(Request $request, HomePhotoCollage $collage, WebImageStorage $images): RedirectResponse
    {
        $data = $request->validate([
            'photos' => ['required', 'list', 'size:5'],
            'photos.*' => ['array:id,title,tour_id,is_active,image'],
            'photos.*.id' => ['required', 'integer', 'distinct'],
            'photos.*.title' => ['required', 'string', 'max:70'],
            'photos.*.tour_id' => ['present', 'nullable', 'integer', 'min:1'],
            'photos.*.is_active' => ['required', 'boolean'],
            'photos.*.image' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        $uploads = [];
        try {
            foreach ($data['photos'] as $index => $item) {
                if (isset($item['image'])) {
                    $uploads[$index] = $images->store($item['image'], 'home-collage', 1200);
                }
            }
            $replaced = DB::transaction(function () use ($data, $collage, $uploads): array {
                $current = $collage->photos()->lockForUpdate()->get()->keyBy('id');
                $tourIds = $collage->tours()->whereIn('id', array_column($data['photos'], 'tour_id'))->pluck('id');
                if ($current->count() !== count($data['photos'])) {
                    throw ValidationException::withMessages(['photos' => 'The collage has changed. Reload the page and try again.']);
                }
                $oldPaths = [];
                foreach ($data['photos'] as $index => $input) {
                    $photo = $current->get($input['id']);
                    if (! $photo) {
                        throw ValidationException::withMessages(['photos' => 'A collage photo could not be found.']);
                    }
                    if ($input['tour_id'] && ! $tourIds->contains($input['tour_id']) && $photo->tour_id != $input['tour_id']) {
                        throw ValidationException::withMessages(["photos.{$index}.tour_id" => 'Choose a published tour or safari.']);
                    }
                    $attributes = Arr::only($input, ['title', 'tour_id', 'is_active']) + ['sort_order' => $index];
                    if (isset($uploads[$index])) {
                        $oldPaths[] = $photo->image_path;
                        $attributes['image_path'] = '/storage/'.$uploads[$index];
                    }
                    $photo->update($attributes);
                }

                return $oldPaths;
            }, 3);
        } catch (Throwable $error) {
            Storage::disk('public')->delete(array_values($uploads));
            throw $error;
        }

        foreach ($replaced as $path) {
            if ($path && str_starts_with($path, '/storage/home-collage/')
                && ! HomeContentItem::query()->where('image_path', $path)->exists()) {
                Storage::disk('public')->delete(substr($path, strlen('/storage/')));
            }
        }

        return back()->with('success', 'Homepage photo collage saved.');
    }
}
