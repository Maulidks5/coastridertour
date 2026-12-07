<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class InstagramFeed
{
    private const CACHE_KEY = 'instagram.homepage-posts';

    public function posts(): array
    {
        return Cache::get(self::CACHE_KEY, []);
    }

    public function refresh(string $token): int
    {
        $posts = [];
        $cursor = null;
        $seenCursors = [];

        for ($page = 0; $page < 4; $page++) {
            $query = [
                'fields' => 'id,caption,media_type,media_url,permalink,children{media_type,media_url}',
                'limit' => 25,
            ];
            if ($cursor !== null) {
                $query['after'] = $cursor;
            }

            $response = Http::withToken($token)->acceptJson()->timeout(10)
                ->get('https://graph.instagram.com/v27.0/me/media', $query);

            $media = $response->json('data');
            if (! $response->successful() || ! is_array($media)) {
                throw new \RuntimeException('Instagram media could not be refreshed.');
            }

            foreach ($media as $item) {
                $post = $this->poster($item);
                if ($post !== null) {
                    $posts[$post['id']] = $post;
                }
                if (count($posts) === 3) {
                    break 2;
                }
            }

            $cursor = $response->json('paging.cursors.after');
            if (! $response->json('paging.next') || ! is_string($cursor) || $cursor === '' || isset($seenCursors[$cursor])) {
                break;
            }
            $seenCursors[$cursor] = true;
        }

        Cache::forever(self::CACHE_KEY, array_values($posts));

        return count($posts);
    }

    private function poster(array $item): ?array
    {
        $caption = $item['caption'] ?? '';
        if (! preg_match('/(?<![\pL\pN_])#CoastRiderUpdates(?![\pL\pN_])/iu', $caption)) {
            return null;
        }

        $type = $item['media_type'] ?? null;
        $image = $type === 'IMAGE' ? ($item['media_url'] ?? null) : null;
        if ($type === 'CAROUSEL_ALBUM') {
            foreach ($item['children']['data'] ?? [] as $child) {
                if (($child['media_type'] ?? null) === 'IMAGE' && ! empty($child['media_url'])) {
                    $image = $child['media_url'];
                    break;
                }
            }
        }

        $link = $item['permalink'] ?? '';
        if (! is_string($image) || ! filter_var($image, FILTER_VALIDATE_URL) || parse_url($image, PHP_URL_SCHEME) !== 'https'
            || parse_url($link, PHP_URL_SCHEME) !== 'https'
            || ! in_array(parse_url($link, PHP_URL_HOST), ['instagram.com', 'www.instagram.com'], true)
            || empty($item['id'])) {
            return null;
        }

        return ['id' => (string) $item['id'], 'image' => $image, 'url' => $link, 'caption' => str($caption)->limit(140)->toString()];
    }
}
