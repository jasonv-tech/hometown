<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\V2;

use App\Http\Controllers\Controller;
use App\Support\Typed;
use App\Support\ValidInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('profiles/edit', [
            'user' => $this->actor($request)->only(['id', 'first_name', 'last_name', 'email', 'phone', 'language']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:20'],
            'language' => ['nullable', 'string', 'max:10'],
        ]);
        $this->actor($request)->update($data);

        return back()->with('success', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = ValidInput::of($request->all(), [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $this->actor($request)->update([
            'password' => Hash::make(Typed::string($data['password'] ?? null)),
        ]);

        return back()->with('success', 'Password updated.');
    }
}
