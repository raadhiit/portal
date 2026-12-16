<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\Entity;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class AnnouncementController extends Controller
{
    public function index(Request $request)
    {
        $pt = $request->integer('pt') ?: null;

        $announcements = Announcement::published()->with('entity')
            // Announcements for "Semua PT" (null entity) apply to every PT.
            ->when($pt, fn ($q) => $q->where(fn ($w) => $w->where('entity_id', $pt)->orWhereNull('entity_id')))
            ->orderByDesc('published_at')->orderByDesc('id')
            ->paginate(15)->withQueryString()
            ->through(fn (Announcement $a) => $a->card());

        return view('announcements.index', [
            'site' => SiteSetting::view(),
            'announcements' => $announcements,
            'entities' => Entity::orderBy('sort_order')->orderBy('id')->get(['id', 'name'])->all(),
            'pt' => $pt,
        ]);
    }

    public function show(int $id, string $slug)
    {
        $a = Announcement::published()->with(['entity', 'attachments'])->findOrFail($id);

        return view('announcements.show', [
            'site' => SiteSetting::view(),
            'announcement' => $a->card() + [
                'body' => $a->body,
                'attachments' => $a->attachments->map(fn ($f) => [
                    'name' => $f->original_name,
                    'size' => $f->size,
                    'mime' => $f->mime,
                    'url' => route('files.attachment', $f),
                ])->all(),
            ],
        ]);
    }
}
