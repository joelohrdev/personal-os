<?php

use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

test('sensitive values are masked in logs', function () {
    $path = storage_path('framework/testing/redaction.log');
    File::delete($path);
    config(['logging.channels.single.path' => $path]);
    Context::add('api_key', 'context-value');

    Log::channel('single')->error('Failed for {password}', [
        'password' => 'hunter2',
        'nested' => ['two_factor_secret' => 'abc123', 'email' => 'kept@example.com'],
    ]);

    expect(File::get($path))
        ->not->toContain('hunter2', 'abc123', 'context-value')
        ->toContain('[redacted]', 'kept@example.com');

    File::delete($path);
});
