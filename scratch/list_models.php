<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Http;

$apiKey = env('GEMINI_API_KEY');
if (!$apiKey) {
    echo "API Key not found in .env\n";
    exit;
}

$response = Http::get("https://generativelanguage.googleapis.com/v1beta/models?key={$apiKey}");

if ($response->successful()) {
    print_r($response->json());
} else {
    echo "Error: " . $response->status() . "\n";
    echo $response->body() . "\n";
}
