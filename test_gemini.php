<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$apiKey = env('GEMINI_API_KEY');
if (!$apiKey) {
    echo "API KEY MISSING\n";
    exit;
}

$response = Illuminate\Support\Facades\Http::withoutVerifying()->post("https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key={$apiKey}", [
    'contents' => [
        ['role' => 'user', 'parts' => [['text' => 'Hi']]]
    ]
]);

if ($response->failed()) {
    echo "ERROR: " . $response->status() . "\n";
    echo $response->body() . "\n";
} else {
    echo "SUCCESS:\n";
    echo $response->body() . "\n";
}

