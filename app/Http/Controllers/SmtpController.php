<?php

namespace App\Http\Controllers;

use App\Services\SmtpTester;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SmtpController extends Controller
{
    public function index()
    {
        return view('smtp.index');
    }

    public function test(Request $request, SmtpTester $tester)
    {
        $sending = $request->input('mode') === 'send';

        $data = $request->validate([
            'host' => ['required', 'string', 'max:255'],
            'port' => ['required', 'integer', 'between:1,65535'],
            'encryption' => ['required', Rule::in(['none', 'tls', 'ssl'])],
            'username' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:1000'],
            'timeout' => ['required', 'integer', 'between:1,120'],
            'verify_peer' => ['nullable', 'boolean'],
            'mode' => ['required', Rule::in(['connect', 'send'])],
            'from_address' => [Rule::requiredIf($sending), 'nullable', 'email', 'max:255'],
            'from_name' => ['nullable', 'string', 'max:255'],
            'to_address' => [Rule::requiredIf($sending), 'nullable', 'email', 'max:255'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:10000'],
        ]);
        $data['verify_peer'] = $request->boolean('verify_peer');

        $result = $tester->run($data);

        // The password is never flashed back to the session (sessions live in the DB).
        return redirect()->route('smtp.index')
            ->withInput($request->except('password'))
            ->with('smtp_result', $result);
    }
}
