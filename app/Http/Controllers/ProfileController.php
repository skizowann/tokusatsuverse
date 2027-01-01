<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $watched = $user->watched_count ?? 0;

        $rank = 'Novice Rider';
        $progressPercent = 0;

        if ($watched >= 20) {
            $rank = 'Ohma Zi-O';
            $progressPercent = 100;
        } elseif ($watched >= 10) {
            $rank = 'Heisei Legend';
            $progressPercent = min(100, (int) (($watched / 20) * 100));
        } elseif ($watched >= 5) {
            $rank = 'S.H.Figuarts Collector';
            $progressPercent = min(100, (int) (($watched / 10) * 100));
        } elseif ($watched >= 1) {
            $rank = 'Active Henshin Fighter';
            $progressPercent = min(100, (int) (($watched / 5) * 100));
        }

        return view('profile.index', compact('user', 'rank', 'progressPercent'));
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:500'],
            'favorite_genres' => ['nullable', 'string', 'max:255'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $user->name = $validated['name'];
        $user->bio = $validated['bio'] ?? null;
        $user->favorite_rider = $validated['favorite_genres'] ?? null;

        if ($request->hasFile('avatar')) {
            $directory = public_path('uploads/avatars');

            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new \RuntimeException('Folder upload avatar tidak dapat dibuat.');
            }

            $file = $request->file('avatar');
            $filename = $file->hashName();
            $file->move($directory, $filename);

            $oldAvatar = $user->avatar;
            $user->avatar = $filename;

            if ($oldAvatar && $oldAvatar !== $filename) {
                $oldPath = $directory . DIRECTORY_SEPARATOR . basename($oldAvatar);
                if (is_file($oldPath)) {
                    @unlink($oldPath);
                }
            }
        }

        $user->save();

        return redirect()->route('profile.index')->with('success', 'Rider Card berhasil di-update!');
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();
        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
