<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\SecretsManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(SecretsManager $secrets)
    {
        return view('users.index', [
            'users' => User::latest()->paginate(15),
            'secrets' => $secrets,
            'db' => config('database.connections.'.DB::getDefaultConnection()),
        ]);
    }

    public function create()
    {
        return view('users.form', ['user' => new User]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        // Login is not part of this app; the column is required, so store a random value (hashed by the model cast).
        $data['password'] = Str::random(32);

        User::create($data);

        return redirect()->route('users.index')->with('status', 'User created.');
    }

    public function edit(User $user)
    {
        return view('users.form', ['user' => $user]);
    }

    public function update(Request $request, User $user)
    {
        $user->update($this->validated($request, $user));

        return redirect()->route('users.index')->with('status', 'User updated.');
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('users.index')->with('status', 'User deleted.');
    }

    public function refreshSecret(SecretsManager $secrets)
    {
        $secrets->forget();

        return redirect()->route('users.index')->with('status', 'Secret cache cleared, re-fetched from AWS on this page load.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
        ]);
    }
}
