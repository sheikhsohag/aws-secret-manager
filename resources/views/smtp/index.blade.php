@extends('layouts.app')

@section('content')
    <style>
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0 16px; }
        .check { display: flex; align-items: center; gap: 8px; font-weight: 400; }
        .check input { width: auto; margin: 0; }
        .modes { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 16px; }
        .hint { color: #6b7280; font-size: 13px; margin: -8px 0 16px; }
        .result-ok { background: #dcfce7; color: #166534; padding: 10px 14px; border-radius: 6px; font-size: 14px; word-break: break-word; }
        pre.log { background: #111827; color: #e5e7eb; padding: 12px; border-radius: 6px; font-size: 12px; max-height: 360px; overflow: auto; white-space: pre-wrap; word-break: break-all; margin: 12px 0 0; }
        h2 { font-size: 16px; margin: 8px 0 12px; }
        #send-fields[hidden] { display: none; }
    </style>

    @php
        $result = session('smtp_result');
        $presets = [
            'gmail' => ['smtp.gmail.com', 587, 'tls'],
            'outlook' => ['smtp.office365.com', 587, 'tls'],
            'ses' => ['email-smtp.ap-southeast-2.amazonaws.com', 587, 'tls'],
            'sendgrid' => ['smtp.sendgrid.net', 587, 'tls'],
            'mailgun' => ['smtp.mailgun.org', 587, 'tls'],
            'mailpit' => ['127.0.0.1', 1025, 'none'],
        ];
        $mode = old('mode', 'connect');
    @endphp

    <div class="card">
        <div class="row" style="margin-bottom:12px">
            <h1 style="margin:0">SMTP credential checker</h1>
            <select id="preset" style="width:auto;margin:0" aria-label="Preset">
                <option value="">Fill from preset…</option>
                @foreach ($presets as $name => $p)
                    <option value="{{ $name }}" data-host="{{ $p[0] }}" data-port="{{ $p[1] }}" data-enc="{{ $p[2] }}">{{ ucfirst($name) }}</option>
                @endforeach
            </select>
        </div>

        <form method="POST" action="{{ route('smtp.test') }}" id="smtp-form">
            @csrf

            <h2>Server</h2>
            <div class="grid">
                <div class="field">
                    <label for="host">Host</label>
                    <input id="host" name="host" value="{{ old('host') }}" placeholder="smtp.example.com" required>
                    @error('host') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="port">Port</label>
                    <input id="port" type="number" name="port" value="{{ old('port', 587) }}" min="1" max="65535" required>
                    @error('port') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="encryption">Encryption</label>
                    <select id="encryption" name="encryption">
                        @foreach (['tls' => 'STARTTLS (587)', 'ssl' => 'SSL / TLS (465)', 'none' => 'None (25 / 1025)'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('encryption', 'tls') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('encryption') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="timeout">Timeout (seconds)</label>
                    <input id="timeout" type="number" name="timeout" value="{{ old('timeout', 15) }}" min="1" max="120" required>
                    @error('timeout') <small>{{ $message }}</small> @enderror
                </div>
            </div>
            <div class="field">
                <label class="check">
                    <input type="hidden" name="verify_peer" value="0">
                    <input type="checkbox" name="verify_peer" value="1" @checked(old('verify_peer', '1') === '1')>
                    Verify the server's TLS certificate (untick for self-signed certs)
                </label>
            </div>

            <h2>Credentials</h2>
            <div class="grid">
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" value="{{ old('username') }}" autocomplete="off" placeholder="Leave empty for no AUTH">
                    @error('username') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="password">Password / app password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password">
                    @error('password') <small>{{ $message }}</small> @enderror
                </div>
            </div>
            <p class="hint">Credentials are only used for this one check. They are not saved, and the password is hidden in the log below.</p>

            <h2>What to check</h2>
            <div class="modes">
                <label class="check"><input type="radio" name="mode" value="connect" @checked($mode === 'connect')> Connect &amp; log in only (no email sent)</label>
                <label class="check"><input type="radio" name="mode" value="send" @checked($mode === 'send')> Log in &amp; send a test email</label>
            </div>

            <div id="send-fields" @if ($mode !== 'send') hidden @endif>
                <div class="grid">
                    <div class="field">
                        <label for="from_address">From email</label>
                        <input id="from_address" type="email" name="from_address" value="{{ old('from_address') }}" placeholder="noreply@example.com">
                        @error('from_address') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="from_name">From name</label>
                        <input id="from_name" name="from_name" value="{{ old('from_name') }}" placeholder="Optional">
                        @error('from_name') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="to_address">To email</label>
                        <input id="to_address" type="email" name="to_address" value="{{ old('to_address') }}" placeholder="you@example.com">
                        @error('to_address') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
                <div class="field">
                    <label for="subject">Subject</label>
                    <input id="subject" name="subject" value="{{ old('subject') }}" placeholder="SMTP test email">
                    @error('subject') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="body">Message</label>
                    <textarea id="body" name="body" placeholder="Leave empty for a default test message">{{ old('body') }}</textarea>
                    @error('body') <small>{{ $message }}</small> @enderror
                </div>
            </div>

            <div class="actions">
                <button class="btn" id="submit-btn">Run check</button>
                <a href="{{ route('smtp.index') }}" class="btn btn-light">Reset</a>
            </div>
        </form>
    </div>

    @if ($result)
        <div class="card" id="result">
            <div class="row">
                <h1 style="margin:0">{{ $result['ok'] ? 'Success' : 'Error' }}</h1>
                <span class="badge {{ $result['ok'] ? 'b-aws' : 'b-error' }}">{{ $result['duration_ms'] }} ms</span>
            </div>
            <div class="{{ $result['ok'] ? 'result-ok' : 'error' }}" style="margin-top:12px">{{ $result['message'] }}</div>
            @if (! $result['ok'] && $result['debug'] !== '')
                <pre class="log">{{ $result['debug'] }}</pre>
            @endif
        </div>
    @endif

    <script>
        (() => {
            const form = document.getElementById('smtp-form');
            const sendFields = document.getElementById('send-fields');
            const toggle = () => {
                const sending = form.mode.value === 'send';
                sendFields.hidden = !sending;
                form.from_address.required = sending;
                form.to_address.required = sending;
            };
            form.querySelectorAll('input[name=mode]').forEach(r => r.addEventListener('change', toggle));
            toggle();

            document.getElementById('result')?.scrollIntoView({ behavior: 'smooth' });

            document.getElementById('preset').addEventListener('change', e => {
                const o = e.target.selectedOptions[0];
                if (!o.value) return;
                form.host.value = o.dataset.host;
                form.port.value = o.dataset.port;
                form.encryption.value = o.dataset.enc;
                e.target.value = '';
            });

            // Keep the default port in step with the encryption choice unless the user typed their own.
            const defaults = { tls: '587', ssl: '465', none: '25' };
            form.encryption.addEventListener('change', () => {
                if (Object.values(defaults).includes(form.port.value)) form.port.value = defaults[form.encryption.value];
            });

            form.addEventListener('submit', () => {
                const btn = document.getElementById('submit-btn');
                btn.disabled = true;
                btn.textContent = 'Checking…';
            });
        })();
    </script>
@endsection
