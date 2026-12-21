<?php

namespace Database\Seeders;

use App\Models\DocumentCategory;
use App\Models\Entity;
use App\Models\PortalApp;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PortalDataSeeder extends Seeder
{
    public function run(): void
    {
        $input = Storage::disk('private')->json('portal.json');
        $data = Validator::make(['portal' => $input], [
            'portal' => 'required|array:entities,categories,apps',
            'portal.entities' => 'list',
            'portal.entities.*' => 'required|string|max:60|distinct:ignore_case',
            'portal.categories' => 'list',
            'portal.categories.*.name' => 'required|string|max:60|distinct:ignore_case',
            'portal.categories.*.icon' => ['sometimes', Rule::in(DocumentCategory::ICONS)],
            'portal.apps' => 'list',
            'portal.apps.*.name' => 'required|string|max:60|distinct:ignore_case',
            'portal.apps.*.url' => 'required|url:http,https|max:2048',
        ])->validate()['portal'];

        foreach ($data['entities'] ?? [] as $i => $name) {
            Entity::firstOrCreate(['name' => $name], ['sort_order' => $i]);
        }
        foreach ($data['categories'] ?? [] as $i => $category) {
            DocumentCategory::firstOrCreate(['slug' => Str::slug($category['name'])], [
                'name' => $category['name'], 'icon_key' => $category['icon'] ?? 'file', 'sort_order' => $i,
            ]);
        }
        foreach ($data['apps'] ?? [] as $i => $app) {
            PortalApp::firstOrCreate(['name' => $app['name']], [
                'url' => $app['url'], 'sort_order' => $i, 'is_active' => true,
            ]);
        }
    }
}
