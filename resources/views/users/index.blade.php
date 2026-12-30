@extends('layouts.app')

@section('content')
    @php
        $mask = fn ($v) => $v === null || $v === '' ? '(empty)' : substr((string) $v, 0, 2).str_repeat('•', 6);
        $labels = [
            'aws' => 'Loaded from AWS',
            'cache' => 'From AWS (cached)',
            'env' => 'Using .env (AWS disabled)',
            'error' => 'AWS failed, using .env',
        ];
    @endphp

    <div class="card">
        <div class="row">
            <h1 style="margin:0">Secret status</h1>
            <span class="badge b-{{ $secrets->source }}">{{ $labels[$secrets->source] }}</span>
        </div>
        <dl class="kv">
            <dt>Secret ID</dt><dd>{{ config('aws_secrets.secret_id') ?: '(not set)' }}</dd>
            <dt>Region</dt><dd>{{ config('aws_secrets.region') }}</dd>
            <dt>Fetched at</dt><dd>{{ $secrets->fetchedAt ?? '-' }}</dd>
            <dt>Secret keys</dt><dd>{{ $secrets->values ? implode(', ', array_keys($secrets->values)) : '-' }}</dd>
            <dt>DB host</dt><dd>{{ $db['host'] ?? '-' }}:{{ $db['port'] ?? '' }}</dd>
            <dt>DB name</dt><dd>{{ $db['database'] ?? '-' }}</dd>
            <dt>DB user</dt><dd>{{ $db['username'] ?? '-' }}</dd>
            <dt>DB password</dt><dd>{{ $mask($db['password'] ?? null) }}</dd>
        </dl>
        @if ($secrets->error)
            <div class="error">{{ $secrets->error }}</div>
        @endif
        @if (config('aws_secrets.enabled'))
            <form method="POST" action="{{ route('secret.refresh') }}" style="margin-top:14px">
                @csrf
                <button class="btn btn-light btn-sm">Clear cache &amp; re-fetch secret</button>
            </form>
        @endif
    </div>

    <div class="card">
        <div class="row" style="margin-bottom:12px">
            <h1 style="margin:0">Users ({{ $users->total() }})</h1>
            <a href="{{ route('users.create') }}" class="btn">+ Add user</a>
        </div>
        <table>
            <thead>
                <tr><th>#</th><th>Name</th><th>Email</th><th>Created</th><th></th></tr>
            </thead>
            <tbody>
            @forelse ($users as $user)
                <tr>
                    <td>{{ $user->id }}</td>
                    <td>{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->created_at?->format('Y-m-d H:i') }}</td>
                    <td>
                        <div class="actions">
                            <a href="{{ route('users.edit', $user) }}" class="btn btn-light btn-sm">Edit</a>
                            <form method="POST" action="{{ route('users.destroy', $user) }}" onsubmit="return confirm('Delete this user?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger btn-sm">Delete</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" style="color:#6b7280">No users yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        @if ($users->hasPages())
            <div style="margin-top:12px">{{ $users->links('pagination::simple-default') }}</div>
        @endif
    </div>
@endsection
