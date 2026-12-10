<?php

return [
    'url' => env('BLOCKCHAIN_SERVICE_URL', 'http://127.0.0.1:3001'),
    'api_key' => env('BLOCKCHAIN_SERVICE_API_KEY', ''),
    'timeout' => (int) env('BLOCKCHAIN_SERVICE_TIMEOUT', 15),
];
