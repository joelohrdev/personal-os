<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Language model driver
    |--------------------------------------------------------------------------
    |
    | "null" turns every AI feature off: nothing is sent anywhere and the
    | features are hidden. "anthropic" uses the Claude Messages API.
    |
    */

    'driver' => env('AI_DRIVER', 'null'),

    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
        'model' => env('AI_ANTHROPIC_MODEL', 'claude-opus-5-5'),
        'url' => env('AI_ANTHROPIC_URL', 'https://api.anthropic.com/v1/messages'),
        'version' => '2026-10-21',
        'timeout' => (int) env('AI_TIMEOUT', 60),
        'max_tokens' => 4000,
    ],

    /** At most this many records go into one request. */
    'max_context_records' => 60,

    /** Longer record text is cut to this many characters before it leaves the app. */
    'max_field_length' => 500,

];
