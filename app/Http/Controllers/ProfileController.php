<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $previousAvatar = $request->user()->avatar;
        $request->user()->fill($request->safe()->except('avatar'));
        if ($request->hasFile('avatar')) {
            $request->user()->avatar = $request->file('avatar')->store('avatars', 'local');
            abort_unless($request->user()->avatar, 500);
        }

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();
        if ($previousAvatar && $request->user()->wasChanged('avatar')) {
            Storage::disk('local')->delete($previousAvatar);
        }

        return Redirect::route('profile.edit')->with('status', 'profile-updated');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $files = $user->posts()->where('feature_image', 'like', 'covers/%')->pluck('feature_image')->push($user->avatar)->filter();
        $user->delete();
        if ($files->isNotEmpty()) {
            Storage::disk('local')->delete($files->all());
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
