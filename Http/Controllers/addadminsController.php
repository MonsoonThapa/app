<?php

namespace App\Http\Controllers;

use App\Models\User;
use Hash;
use Illuminate\Http\Request;

class addadminsController extends Controller
{
    public function viewadmins(){
        $users= User::latest()->paginate(30);
        return view('addadmins',compact('users'));
    }

       public function adminstore(Request $request)
    {
        // Validate form input
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|string|in:admin,superadmin', // allowed roles
        ]);

        // Create user in database
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'login_attempts' => 0,
            'attempt_flag' => 0,
            'blocked_at' => null,
        ]);

        // Redirect back with success message
        return redirect()->back()->with('success', 'User created successfully as ' . $request->role . '.');
    }


        public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        // Validate input
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,
            'password' => 'nullable|string|min:8|confirmed', // optional
            'role' => 'required|string|in:admin,superadmin',
        ]);

        // Update user
        $user->name = $request->name;
        $user->email = $request->email;
        if ($request->password) {
            $user->password = Hash::make($request->password);
        }
        $user->role = $request->role;
        $user->save();

        return redirect()->back()->with('success', 'User updated successfully.');
    }


        public function destroy($id)
    {
        $user = User::findOrFail($id);

        // Prevent deleting self
        if ($user->id === auth()->id()) {
            return redirect()->back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->back()->with('success', 'User deleted successfully.');
    }
}
