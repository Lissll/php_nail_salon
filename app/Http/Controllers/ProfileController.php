<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfileController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        return view('profile.index', compact('user'));
    }

    public function master(User $master)
    {
        abort_unless($master->isMaster(), 404);

        $master->loadCount([
            'appointmentsAsMaster as completed_appointments_count' => fn ($query) => $query->where('status', 'completed'),
        ]);

        return view('profile.master', compact('master'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'current_password' => ['nullable', 'required_with:new_password'],
            'new_password' => ['nullable', 'min:8', 'confirmed'],
        ];

        if ($user->isMaster()) {
            $rules += [
                'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
                'specialization' => ['nullable', 'string', 'max:150'],
                'experience_years' => ['nullable', 'integer', 'min:0', 'max:60'],
                'bio' => ['nullable', 'string', 'max:2000'],
                'education' => ['nullable', 'string', 'max:1500'],
                'achievements' => ['nullable', 'string', 'max:1500'],
                'work_style' => ['nullable', 'string', 'max:1500'],
                'services_description' => ['nullable', 'string', 'max:1500'],
            ];
        }

        $data = $request->validate($rules);

        if (!empty($data['new_password'])) {
            if (!Hash::check($data['current_password'], $user->password)) {
                return back()
                    ->withErrors(['current_password' => 'Текущий пароль неверен'])
                    ->withInput();
            }

            $user->password = $data['new_password'];
        }

        $user->fill(collect($data)->only([
            'name',
            'email',
            'phone',
            'specialization',
            'experience_years',
            'bio',
            'education',
            'achievements',
            'work_style',
            'services_description',
        ])->all());

        $oldAvatar = null;

        if ($user->isMaster() && $request->hasFile('avatar')) {
            $oldAvatar = $user->avatar;
            $user->avatar = $request->file('avatar')->store('avatars', 'public');
        }

        $user->save();

        if ($oldAvatar) {
            Storage::disk('public')->delete($oldAvatar);
        }

        return redirect()
            ->route('profile.index')
            ->with('success', 'Профиль успешно обновлён');
    }
}