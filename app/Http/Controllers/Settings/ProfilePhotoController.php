<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ProfilePhoto;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

/** Upload or remove the profile photo shown in the account circle (Settings → Profile). */
class ProfilePhotoController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            // No SVG or GIF: only photos, re-drawn as WebP by ProfilePhoto.
            'photo' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(4 * 1024)->dimensions(Rule::dimensions()->minWidth(64)->minHeight(64)->maxWidth(6000)->maxHeight(6000))],
        ], [
            'photo.dimensions' => 'Use a photo between 64 and 6000 pixels wide and high.',
        ]);
        /** @var User $user */
        $user = $request->user();
        ProfilePhoto::replace($user, $request->file('photo'));

        return back()->with('status', 'Your profile photo was updated.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        ProfilePhoto::remove($user);

        return back()->with('status', 'Your profile photo was removed.');
    }
}
