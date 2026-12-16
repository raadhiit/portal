<?php

namespace Tests\Feature;

use App\Http\Controllers\HomeController;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Production uses the file cache with serializable_classes=false; the default test store
 * (array) hides objects that cannot be unserialized.
 */
class FileCacheTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'file', 'permission.cache.store' => 'default']);
        Cache::store('file')->flush();
        app()->forgetInstance(PermissionRegistrar::class);
    }

    protected function tearDown(): void
    {
        Cache::store('file')->flush();
        parent::tearDown();
    }

    private function seedHome(): void
    {
        $this->announcement(['title' => 'Unggulan', 'is_featured' => true]);
        $this->announcement(['title' => 'Biasa']);
    }

    public function test_cached_home_keeps_the_same_data_shape_on_every_request(): void
    {
        $this->seedHome();

        foreach ([1, 2, 3] as $i) {
            $r = $this->get(route('home'))->assertOk();
            $this->assertInstanceOf(Carbon::class, $r->viewData('featured')[0]['date'], "request $i");
            $this->assertInstanceOf(Carbon::class, $r->viewData('latest')[0]['date'], "request $i");
        }
        $this->assertTrue(Cache::has(HomeController::CACHE_KEY));
    }

    public function test_cached_home_contains_only_arrays_and_scalars(): void
    {
        $this->seedHome();
        $this->get(route('home'));

        $walk = function ($v) use (&$walk) {
            $this->assertFalse(is_object($v), 'objects cannot survive serializable_classes=false');
            if (is_array($v)) {
                array_map($walk, $v);
            }
        };
        $walk(Cache::get(HomeController::CACHE_KEY));
    }

    public function test_home_renders_with_the_real_frontend_views_on_consecutive_requests(): void
    {
        if (! file_exists(resource_path('views/home.blade.php'))) {
            $this->markTestSkipped('FE views not present in this branch; runs after BE+FE merge.');
        }
        $this->seedHome();

        $this->get(route('home'))->assertOk()->assertSee('Unggulan');
        $this->get(route('home'))->assertOk()->assertSee('Unggulan'); // served from cache
    }

    public function test_permissions_survive_the_file_cache(): void
    {
        $hr = $this->user('hr_editor');
        $this->assertTrue($hr->can('announcements.update')); // warms the permission cache

        app()->forgetInstance(PermissionRegistrar::class); // next read comes from the file cache
        $hr = $hr->fresh();

        $this->assertTrue($hr->can('announcements.update'));
        $this->assertFalse($hr->can('users.view'));
        $this->assertTrue($this->user('superadmin')->hasRole('superadmin'));
    }
}
