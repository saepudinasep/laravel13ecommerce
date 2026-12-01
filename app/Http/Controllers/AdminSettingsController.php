<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdminProfileUpdateRequest;
use App\Models\StoreSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSettingsController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.setting', [
            'user' => $request->user(),
            'settings' => StoreSetting::current(),
            'tab' => in_array($request->query('tab'), ['profile', 'security', 'store'], true) ? $request->query('tab') : 'profile',
        ]);
    }

    public function updateProfile(AdminProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validated();
        $oldAvatar = $user->avatar_path;
        $newAvatar = null;
        if ($request->hasFile('avatar')) {
            $newAvatar = $request->file('avatar')->store('admin-avatars', 'local');
            if ($newAvatar === false) {
                throw new RuntimeException('Unable to store the profile image.');
            }
        }

        $saved = false;
        try {
            $user->fill(collect($data)->only(['name', 'email', 'mobile'])->all());
            if ($user->isDirty('email')) {
                $user->email_verified_at = null;
            }
            if ($newAvatar !== null) {
                $user->avatar_path = $newAvatar;
            }
            $user->save();
            $saved = true;
        } finally {
            if (! $saved && $newAvatar !== null && ! Storage::disk('local')->delete($newAvatar)) {
                report(new RuntimeException('Unable to remove an unsaved profile image.'));
            }
        }
        if ($newAvatar !== null && $oldAvatar !== null && ! Storage::disk('local')->delete($oldAvatar)) {
            report(new RuntimeException('Unable to remove the previous profile image.'));
        }

        return redirect()->route('admin.settings', ['tab' => 'profile'])->with('status', 'Profile updated.');
    }

    public function avatar(Request $request): StreamedResponse
    {
        $path = $request->user()->avatar_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path);
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_online' => ['required', 'boolean'],
            'order_notification_email' => ['nullable', 'email', 'max:255'],
        ]);

        $settings = StoreSetting::current();
        $settings->name = $data['name'];
        $settings->is_online = $data['is_online'];
        $settings->order_notification_email = $data['order_notification_email'] ?? null;
        $settings->save();

        return redirect()->route('admin.settings', ['tab' => 'store'])->with('status', 'Store settings updated.');
    }
}
