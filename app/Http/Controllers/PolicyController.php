<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class PolicyController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        // '!' is the LIKE escape char: works on both MariaDB and SQLite.
        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q).'%';

        $documents = Document::visible()->with(['category', 'entity', 'currentVersion'])
            ->when($kategori !== '', fn ($d) => $d->whereHas('category', fn ($c) => $c->where('slug', $kategori)))
            ->when($q !== '', fn ($d) => $d->where(fn ($w) => $w
                ->whereRaw("title LIKE ? ESCAPE '!'", [$like])
                ->orWhereHas('category', fn ($c) => $c->whereRaw("name LIKE ? ESCAPE '!'", [$like]))))
            ->orderBy('title')->get()
            ->map(fn (Document $d) => [
                'title' => $d->title,
                'category' => $d->category->name,
                'entity' => $d->entity?->name,
                'effective_date' => $d->currentVersion->effective_date,
                'version_id' => $d->currentVersion->id,
                'size' => $d->currentVersion->size,
            ])->all();

        return view('policies.index', [
            'site' => SiteSetting::view(),
            'categories' => HomeController::categories(),
            'documents' => $documents,
            'q' => $q,
            'kategori' => $kategori,
        ]);
    }
}
