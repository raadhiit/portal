<?php

namespace Tests\Feature;

use App\Models\Entity;
use App\Models\PortalApp;
use Tests\TestCase;

class PublicQueriesTest extends TestCase
{
    public function test_home_only_contains_published_unexpired_active_items(): void
    {
        $this->announcement(['title' => 'Terbit', 'is_featured' => true]);
        $this->announcement(['title' => 'Draf', 'is_published' => false, 'is_featured' => true]);
        $this->announcement(['title' => 'Kedaluwarsa', 'expires_at' => now()->subHour(), 'is_featured' => true]);
        $this->announcement(['title' => 'Belum waktunya', 'published_at' => now()->addDay()]);
        PortalApp::create(['name' => 'Aktif Satu', 'url' => 'https://a.test', 'is_active' => true]);
        PortalApp::create(['name' => 'Nonaktif', 'url' => 'https://b.test', 'is_active' => false]);

        $r = $this->get(route('home'))->assertOk();

        $this->assertSame(['Terbit'], array_column($r->viewData('featured'), 'title'));
        $this->assertSame(['Terbit'], array_column($r->viewData('latest'), 'title'));
        $apps = $r->viewData('apps');
        $this->assertSame(['Aktif Satu'], array_column($apps, 'name'));
        $this->assertSame('AS', $apps[0]['initials']);
        $this->assertNull($apps[0]['icon_url']);
    }

    public function test_home_shows_at_most_3_featured_and_5_latest_and_does_not_exclude_featured(): void
    {
        foreach (range(1, 4) as $i) {
            $this->announcement(['title' => "F$i", 'is_featured' => true, 'published_at' => now()->subMinutes($i)]);
        }
        foreach (range(1, 4) as $i) {
            $this->announcement(['title' => "N$i", 'published_at' => now()->subHours($i)]);
        }

        $r = $this->get(route('home'));

        $this->assertCount(3, $r->viewData('featured'));
        $this->assertCount(5, $r->viewData('latest'));
        $this->assertContains('F1', array_column($r->viewData('latest'), 'title'));
    }

    public function test_home_is_cached_and_cleared_when_content_changes(): void
    {
        $a = $this->announcement(['title' => 'Lama']);
        $this->get(route('home'));

        $a->update(['title' => 'Baru']); // observer clears the cache

        $this->assertSame('Baru', $this->get(route('home'))->viewData('latest')[0]['title']);
    }

    public function test_home_category_counts_only_visible_documents(): void
    {
        $this->document(['title' => 'Terlihat']);
        $this->document(['title' => 'Privat', 'is_public' => false]);
        $this->document(['title' => 'Draf', 'is_published' => false]);
        $this->document(['title' => 'Tanpa versi berlaku'], current: false);
        $this->document(['title' => 'SOP', 'type' => 'sop']);

        $this->assertSame(1, $this->get(route('home'))->viewData('categories')[0]['documents_count']);
    }

    public function test_announcement_archive_keeps_expired_but_not_unpublished(): void
    {
        $this->announcement(['title' => 'Kedaluwarsa', 'expires_at' => now()->subDay()]);
        $this->announcement(['title' => 'Draf', 'is_published' => false]);

        $r = $this->get(route('announcements.index'))->assertOk();

        $this->assertSame(['Kedaluwarsa'], array_column($r->viewData('announcements')->items(), 'title'));
    }

    public function test_announcement_archive_filters_by_entity_id_and_keeps_all_pt_items(): void
    {
        $a = Entity::create(['name' => 'PT A']);
        $b = Entity::create(['name' => 'PT B']);
        $this->announcement(['title' => 'Untuk A', 'entity_id' => $a->id]);
        $this->announcement(['title' => 'Untuk B', 'entity_id' => $b->id]);
        $this->announcement(['title' => 'Semua']);

        $r = $this->get(route('announcements.index', ['pt' => $a->id]));

        $titles = array_column($r->viewData('announcements')->items(), 'title');
        sort($titles);
        $this->assertSame(['Semua', 'Untuk A'], $titles);
        $this->assertSame('PT A', collect($r->viewData('announcements')->items())->firstWhere('title', 'Untuk A')['entity']);
        $this->assertEquals([['id' => $a->id, 'name' => 'PT A'], ['id' => $b->id, 'name' => 'PT B']],
            collect($r->viewData('entities'))->map->only(['id', 'name'])->all());
    }

    public function test_announcement_detail_url_and_visibility(): void
    {
        $a = $this->announcement(['title' => 'Cuti Bersama', 'body' => "baris 1\nbaris 2"]);
        $draft = $this->announcement(['title' => 'Draf', 'is_published' => false]);

        $card = $this->get(route('home'))->viewData('latest')[0];
        $this->assertSame(url("/pengumuman/{$a->id}-cuti-bersama"), $card['url']);

        $r = $this->get($card['url'])->assertOk();
        $this->assertSame("baris 1\nbaris 2", $r->viewData('announcement')['body']);
        $this->assertSame([], $r->viewData('announcement')['attachments']);

        $this->get("/pengumuman/{$draft->id}-draf")->assertNotFound();
    }

    public function test_policies_list_only_public_published_current_hr_policy(): void
    {
        $this->document(['title' => 'Cuti Tahunan']);
        $this->document(['title' => 'Privat', 'is_public' => false]);
        $this->document(['title' => 'Draf', 'is_published' => false]);
        $this->document(['title' => 'Lama saja'], current: false);
        $this->document(['title' => 'SOP', 'type' => 'sop']);

        $r = $this->get(route('policies.index'))->assertOk();

        $docs = $r->viewData('documents');
        $this->assertSame(['Cuti Tahunan'], array_column($docs, 'title'));
        $this->assertSame(['title', 'category', 'entity', 'effective_date', 'version_id', 'size'], array_keys($docs[0]));
    }

    public function test_policy_search_matches_title_or_category_and_escapes_wildcards(): void
    {
        $this->document(['title' => 'Cuti Tahunan']);
        $this->document(['title' => 'Lembur 100%']);

        $title = fn (string $q) => array_column($this->get(route('policies.index', ['q' => $q]))->viewData('documents'), 'title');

        $this->assertSame(['Cuti Tahunan'], $title('tahunan'));
        $this->assertCount(2, $title('cuti & izin')); // category name
        $this->assertSame(['Lembur 100%'], $title('100%'));
        $this->assertSame(['Lembur 100%'], $title('%')); // literal, not "match everything"
        $this->assertSame([], $title('_'));
        $this->assertSame([], $title('tidak ada'));
    }
}
