<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$apiKey = env('GEMINI_API_KEY');
$models = ['gemini-1.5-flash', 'gemini-1.5-flash-latest', 'gemini-pro', 'gemini-1.0-pro'];

foreach ($models as $model) {
    try {
        $response = Illuminate\Support\Facades\Http::post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
            'contents' => [
                ['role' => 'user', 'parts' => [['text' => 'Hello']]]
            ]
        ]);
        echo "Model: $model - Status: " . $response->status() . " Body: " . substr($response->body(), 0, 100) . "\n";
    } catch (\Exception $e) {
        echo "Model: $model - Error: " . $e->getMessage() . "\n";
    }
}
