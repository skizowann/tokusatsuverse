<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Series;
use App\Models\Franchise;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SeriesController extends Controller
{
    public function index()
    {
        $series = Series::with('franchise')->latest()->get();

        return view('Admin.series.index', compact('series'));
    }

    public function create()
    {
        return view('Admin.series.create', [
            'franchises' => Franchise::orderBy('name')->get(),
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'franchise_id' => ['required', 'exists:franchises,id'],
            'release_year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'synopsis' => ['nullable', 'string'],
            'poster' => ['required', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'genres' => ['sometimes', 'array'],
            'genres.*' => ['integer', 'distinct', 'exists:genres,id'],
        ]);

        $posterPath = $request->file('poster')->store('posters', 'public');

        $series = Series::create([
            'title' => $validated['title'],
            'slug' => $this->makeUniqueSlug($validated['title']),
            'franchise_id' => $validated['franchise_id'],
            'poster' => $posterPath,
            'release_year' => $validated['release_year'],
            'synopsis' => $validated['synopsis'] ?? null,
        ]);

        $series->genres()->sync($validated['genres'] ?? []);

        return redirect()->route('series.index')->with('success', 'Series baru berhasil disimpan!');
    }

    public function edit(Series $series)
    {
        return view('Admin.series.edit', [
            'series' => $series->load('genres'),
            'franchises' => Franchise::orderBy('name')->get(),
            'genres' => Genre::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Series $series)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'franchise_id' => ['required', 'exists:franchises,id'],
            'release_year' => ['required', 'integer', 'min:1900', 'max:' . (date('Y') + 1)],
            'synopsis' => ['nullable', 'string'],
            'poster' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'genres' => ['sometimes', 'array'],
            'genres.*' => ['integer', 'distinct', 'exists:genres,id'],
        ]);

        $posterPath = $series->poster;

        if ($request->hasFile('poster')) {
            $posterPath = $request->file('poster')->store('posters', 'public');
            if ($series->poster) {
                Storage::disk('public')->delete($series->poster);
            }
        }

        $series->update([
            'title' => $validated['title'],
            'slug' => $this->makeUniqueSlug($validated['title'], $series->id),
            'franchise_id' => $validated['franchise_id'],
            'poster' => $posterPath,
            'release_year' => $validated['release_year'],
            'synopsis' => $validated['synopsis'] ?? null,
        ]);

        $series->genres()->sync($validated['genres'] ?? []);

        return redirect()->route('series.index')->with('success', 'Series berhasil diperbarui!');
    }

    public function destroy(Series $series)
    {
        if ($series->poster) {
            Storage::disk('public')->delete($series->poster);
        }

        // The videos table is created before series; cascade is handled here.
        $series->videos()->delete();
        $series->genres()->detach();
        $series->delete();

        return redirect()->route('series.index')->with('success', 'Series berhasil dihapus!');
    }

    private function makeUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'series';
        $slug = $base;
        $counter = 1;

        while (Series::where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base . '-' . $counter++;
        }

        return $slug;
    }
}
