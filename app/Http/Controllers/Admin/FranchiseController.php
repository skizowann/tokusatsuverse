<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Franchise;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FranchiseController extends Controller
{
    public function index()
    {
        $franchises = Franchise::latest()->get();

        return view('Admin.franchises.index', compact('franchises'));
    }

    public function create()
    {
        return view('Admin.franchises.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:franchises,name'],
        ]);

        Franchise::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return redirect()->route('franchises.index')->with('success', 'Franchise berhasil ditambahkan!');
    }

    public function edit($id)
    {
        $franchise = Franchise::findOrFail($id);

        return view('Admin.franchises.edit', compact('franchise'));
    }

    public function update(Request $request, $id)
    {
        $franchise = Franchise::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:franchises,name,' . $id],
        ]);

        $franchise->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
        ]);

        return redirect()->route('franchises.index')->with('success', 'Franchise berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $franchise = Franchise::with('series')->findOrFail($id);

        foreach ($franchise->series as $series) {
            if ($series->poster) {
                Storage::disk('public')->delete($series->poster);
            }

            // The videos table has no database cascade in fresh installations.
            $series->videos()->delete();
            $series->delete();
        }

        $franchise->delete();

        return redirect()->route('franchises.index')->with('success', 'Franchise berhasil dihapus!');
    }
}
