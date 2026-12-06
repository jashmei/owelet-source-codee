<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "My profile": the signed-in person edits their own name, email and phone, and sees their last sign-in. */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', [
            'user'        => $request->user(),
            'hasColumns'  => User::hasProfileColumns(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $emailLocked = $user->google_id !== null;   // a Google account's email is its sign-in: it cannot be changed here

        $rules = [
            'name'  => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s]*$/'],
        ];
        if (!$emailLocked) {
            $rules['email'] = ['nullable', 'email:rfc', 'max:190', Rule::unique('users', 'email')->ignore($user->id)];
        }

        $data = $request->validate($rules, [
            'name.required' => 'Please enter your name.',
            'email.email'   => 'Please enter a valid email address.',
            'email.unique'  => 'That email is already used by another account.',
            'phone.regex'   => 'The phone number can only have digits, spaces, + ( ) and -.',
        ]);

        $user->forceFill(['name' => trim($data['name'])]);

        if (!$emailLocked && array_key_exists('email', $data)) {
            $email = trim((string) $data['email']);
            $user->forceFill(['email' => $email !== '' ? strtolower($email) : null]);
        }
        if (User::hasProfileColumns()) {
            $phone = trim((string) ($data['phone'] ?? ''));
            $user->forceFill(['phone' => $phone !== '' ? $phone : null]);
        }
        $user->save();

        return redirect()->route('account.profile')->with('success', 'Your profile was saved.');
    }
}
