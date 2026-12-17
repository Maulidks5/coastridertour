<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeContentItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HomeContentController extends Controller
{
    private const ICONS = ['users', 'car', 'message', 'award', 'sparkles', 'heart', 'shield'];

    public function edit(): Response
    {
        $items = HomeContentItem::query()->where('section', 'why')
            ->whereIn('title', HomeContentItem::ABOUT_TITLES)->orderBy('sort_order')->get()->keyBy('title');

        return Inertia::render('Admin/Cms/HomeContent', [
            'highlights' => collect(HomeContentItem::ABOUT_TITLES)->map(fn (string $title): array => [
                'title' => $title,
                'description' => $items->get($title)?->description ?? '',
                'icon' => in_array($items->get($title)?->icon, self::ICONS, true) ? $items->get($title)->icon : 'sparkles',
                'is_active' => $items->get($title)?->is_active ?? false,
            ])->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sections.why' => ['required', 'array', 'max:4'],
            'sections.why.*.title' => ['required', 'distinct', Rule::in(HomeContentItem::ABOUT_TITLES)],
            'sections.why.*.description' => ['nullable', 'string', 'max:1000'],
            'sections.why.*.icon' => ['required', Rule::in(self::ICONS)],
            'sections.why.*.is_active' => ['required', 'boolean'],
        ]);

        DB::transaction(function () use ($validated): void {
            foreach ($validated['sections']['why'] as $order => $item) {
                HomeContentItem::query()->updateOrCreate(
                    ['section' => 'why', 'title' => $item['title']],
                    [...$item, 'sort_order' => $order],
                );
            }
        });

        return back()->with('success', 'About page highlights saved.');
    }
}
