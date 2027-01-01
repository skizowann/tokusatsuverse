<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Video;
use App\Models\Series;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class VideoController extends Controller
{
    public function index()
    {
        $videos = Video::with('series')->latest()->get();

        return view('Admin.videos.index', compact('videos'));
    }

    public function create()
    {
        return view('Admin.videos.create', ['series' => Series::orderBy('title')->get()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'series_id' => ['required', 'exists:series,id'],
            'title' => ['required', 'string', 'max:255'],
            'video_url' => ['required', 'url', 'max:2048'],
        ]);

        $validated['slug'] = $this->makeUniqueSlug($validated['title']);
        Video::create($validated);

        return redirect()->route('admin.videos.index')->with('success', 'Episode video berhasil ditambahkan!');
    }

    public function edit(Video $video)
    {
        return view('Admin.videos.edit', [
            'video' => $video,
            'series' => Series::orderBy('title')->get(),
        ]);
    }

    public function update(Request $request, Video $video)
    {
        $validated = $request->validate([
            'series_id' => ['required', 'exists:series,id'],
            'title' => ['required', 'string', 'max:255'],
            'video_url' => ['required', 'url', 'max:2048'],
        ]);

        $validated['slug'] = $this->makeUniqueSlug($validated['title'], $video->id);
        $video->update($validated);

        return redirect()->route('admin.videos.index')->with('success', 'Episode video berhasil diperbarui!');
    }

    public function destroy(Video $video)
    {
        $video->delete();

        return redirect()->route('admin.videos.index')->with('success', 'Episode video berhasil dihapus!');
    }

    private function makeUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'episode';
        $slug = $base;
        $counter = 1;

        while (Video::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
