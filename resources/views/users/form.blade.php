@extends('layouts.app')

@section('content')
    <div class="card" style="max-width:520px">
        <h1>{{ $user->exists ? 'Edit user' : 'Add user' }}</h1>
        <form method="POST" action="{{ $user->exists ? route('users.update', $user) : route('users.store') }}">
            @csrf
            @if ($user->exists)
                @method('PUT')
            @endif

            <div class="field">
                <label for="name">Name</label>
                <input id="name" name="name" value="{{ old('name', $user->name) }}" required>
                @error('name') <small>{{ $message }}</small> @enderror
            </div>
            <div class="field">
                <label for="email">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required>
                @error('email') <small>{{ $message }}</small> @enderror
            </div>

            <div class="actions">
                <button class="btn">{{ $user->exists ? 'Save' : 'Create' }}</button>
                <a href="{{ route('users.index') }}" class="btn btn-light">Cancel</a>
            </div>
        </form>
    </div>
@endsection
