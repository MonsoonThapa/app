<?php

namespace App\Http\Controllers;

use Hash;
use Illuminate\Http\Request;
use App\Models\User;

class profileController extends Controller
{
    public function send()
    {
        $user = auth()->user(); // Get the currently authenticated user

        return view('profile', compact('user'));
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required',
            'new_password' => [
                'required',
                'string',
                'min:8',
                'regex:/[a-z]/',      // one lowercase
                'regex:/[A-Z]/',      // one uppercase
                'regex:/[0-9]/',      // one digit
                'regex:/[@$!%*#?&]/', // one special char
                'confirmed'           // matches confirmation field
            ]
        ]);

        $admin = auth()->user();

        if (!Hash::check($request->current_password, $admin->password)) {
            return back()->withErrors(['current_password' => 'Current password is incorrect']);
        }

        $admin->password = Hash::make($request->new_password);
        $admin->save();

        return back()->with('success', 'Password updated successfully');
    }

    /**
     * Update profile
     */
    public function updateProfile(Request $request)
    {
        $admin = auth()->user();

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $admin->id,
            
        ]);

        $admin->name = $request->name;
        $admin->email = $request->email;
     
        $admin->save();

        return back()->with('success', 'Profile updated successfully!');
    }

}
