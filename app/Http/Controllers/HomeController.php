<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\DocumentCategory;
use App\Models\PortalApp;
use App\Models\SiteSetting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

class HomeController extends Controller
{
    /** Forgotten by AuditObserver whenever any audited model changes. */
    public const CACHE_KEY = 'home.data';

    public function __invoke()
    {
        // The cache store has serializable_classes=false: only arrays and scalars may be cached
        // (objects come back as __PHP_Incomplete_Class). Dates are cached as ISO 8601 strings and
        // turned back into Carbon here, so cached and uncached requests give views the same shape.
        $data = Cache::remember(self::CACHE_KEY, now()->addMinutes(config('portal.home_cache_minutes')), fn () => $this->data());

        foreach (['featured', 'latest'] as $key) {
            $data[$key] = array_map(fn (array $c) => ['date' => Carbon::parse($c['date'])] + $c, $data[$key]);
        }

        return view('home', $data);
    }

    private function data(): array
    {
        $live = fn () => Announcement::published()->notExpired()->with('entity');

        return [
            'site' => SiteSetting::view(),
            'featured' => $live()->where('is_featured', true)->orderByDesc('published_at')->orderByDesc('id')
                ->limit(3)->get()->map(self::cacheable(...))->all(),
            'apps' => PortalApp::active()->orderBy('sort_order')->orderBy('id')->get()
                ->map(fn (PortalApp $a) => [
                    'id' => $a->id,
                    'name' => $a->name,
                    'url' => $a->url,
                    'description' => $a->description,
                    'icon_url' => $a->iconUrl(),
                    'initials' => $a->initials(),
                ])->all(),
            'latest' => $live()->orderByDesc('published_at')->orderByDesc('id')
                ->limit(5)->get()->map(self::cacheable(...))->all(),
            'categories' => self::categories(),
        ];
    }

    private static function cacheable(Announcement $a): array
    {
        $card = $a->card();
        $card['date'] = $card['date']->toIso8601String();

        return $card;
    }

    /** Categories with the count of documents visible on the public site. */
    public static function categories(): array
    {
        return DocumentCategory::query()
            ->withCount(['documents' => fn ($q) => $q->visible()])
            ->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn ($c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
                'icon_key' => $c->icon_key,
                'documents_count' => $c->documents_count,
            ])->all();
    }
}
