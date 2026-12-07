<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HeroSlide;
use App\Support\WebImageStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;
use Inertia\Inertia;
use Inertia\Response;

class HeroSlideController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Cms/HeroSlides', [
            'slides' => HeroSlide::query()->orderBy('sort_order')->orderBy('id')->get()->map(fn (HeroSlide $slide): array => [
                'id' => $slide->id,
                'eyebrow' => $slide->eyebrow ?? '',
                'title' => $slide->title,
                'description' => $slide->description ?? '',
                'imagePath' => $slide->image_path,
                'imageAlt' => $slide->image_alt ?? '',
                'imagePosition' => $slide->image_position,
                'primaryLabel' => $slide->primary_label,
                'primaryUrl' => $slide->primary_url,
                'secondaryLabel' => $slide->secondary_label ?? '',
                'secondaryUrl' => $slide->secondary_url ?? '',
                'sortOrder' => $slide->sort_order,
                'isActive' => $slide->is_active,
            ]),
        ]);
    }

    public function store(Request $request, WebImageStorage $images): RedirectResponse
    {
        $validated = $this->validated($request, true);
        $path = $images->store($request->file('image'), 'hero-slides', 2200);
        unset($validated['image']);

        try {
            $slide = HeroSlide::query()->create($validated + ['image_path' => '/storage/'.$path]);
        } catch (Throwable $error) {
            Storage::disk('public')->delete($path);
            throw $error;
        }

        return to_route('admin.cms.hero-slides.index', ['slide' => $slide->id])
            ->with('success', 'Hero slide created.');
    }

    public function update(Request $request, HeroSlide $slide, WebImageStorage $images): RedirectResponse
    {
        $validated = $this->validated($request, false);
        $path = $request->hasFile('image')
            ? $images->store($request->file('image'), 'hero-slides', 2200)
            : null;
        unset($validated['image']);

        try {
            $oldPath = DB::transaction(function () use ($slide, $path, $validated): ?string {
                $active = HeroSlide::query()->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
                $current = $active->find($slide->id) ?? HeroSlide::query()->lockForUpdate()->findOrFail($slide->id);

                if ($current->is_active && ! $validated['is_active'] && $active->count() === 1) {
                    throw ValidationException::withMessages(['is_active' => 'Keep at least one active hero slide.']);
                }

                $oldPath = $current->image_path;
                $current->update($path ? $validated + ['image_path' => '/storage/'.$path] : $validated);

                return $path ? $oldPath : null;
            }, 3);
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('public')->delete($path);
            }
            throw $error;
        }

        $this->removeUnusedUpload($oldPath);

        return back()->with('success', 'Hero slide updated.');
    }

    public function destroy(HeroSlide $slide): RedirectResponse
    {
        $oldPath = DB::transaction(function () use ($slide): string {
            $active = HeroSlide::query()->where('is_active', true)->orderBy('id')->lockForUpdate()->get();
            $current = $active->find($slide->id) ?? HeroSlide::query()->lockForUpdate()->findOrFail($slide->id);

            if ($current->is_active && $active->count() === 1) {
                throw ValidationException::withMessages(['hero' => 'Keep at least one active hero slide.']);
            }

            $current->delete();

            return $current->image_path;
        }, 3);

        $this->removeUnusedUpload($oldPath);

        return back()->with('success', 'Hero slide removed.');
    }

    private function removeUnusedUpload(?string $path): void
    {
        if ($path && str_starts_with($path, '/storage/hero-slides/') && ! HeroSlide::query()->where('image_path', $path)->exists()) {
            Storage::disk('public')->delete(Str::after($path, '/storage/'));
        }
    }

    private function validated(Request $request, bool $imageRequired): array
    {
        $validated = $request->validate([
            'eyebrow' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:500'],
            'image_alt' => ['nullable', 'string', 'max:180'],
            'image_position' => ['nullable', 'in:center,left,right,top,bottom'],
            'primary_label' => ['required', 'string', 'max:60'],
            'primary_url' => ['required', 'string', 'max:255', 'regex:~^(?:/(?![/\\\\])|https?://)~i'],
            'secondary_label' => ['nullable', 'string', 'max:60'],
            'secondary_url' => ['nullable', 'string', 'max:500'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:999'],
            'is_active' => ['required', 'boolean'],
            'image' => [$imageRequired ? 'required' : 'nullable', 'image', 'mimes:jpeg,png,webp', 'max:8192'],
        ]);

        $validated['image_position'] ??= 'center';

        return $validated;
    }
}
