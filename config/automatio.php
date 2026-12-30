<?php

return [

    // An API key of your Automatio account, with agent runs switched on:
    // https://automatio.ai/integrations?tab=api-keys
    'key' => env('AUTOMATIO_API_KEY'),

    // The queue connection and queue that follow the tasks. Null uses the ones of your app.
    'connection' => env('AUTOMATIO_QUEUE_CONNECTION'),
    'queue' => env('AUTOMATIO_QUEUE'),

    // Seconds between two looks at a running task, and after how many minutes your app stops looking.
    'poll' => 15,
    'give_up_after' => 120,

];
