<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$ptns = DB::table('ptns')->get();

$checkHttp = function($url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5); // 5 sec max
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)');
    // Just fetch headers to be fast, but some servers reject HEAD
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_errno($ch);
    
    // If HEAD fails (e.g. 405 Method Not Allowed), try GET
    if ($httpCode >= 400 || $err) {
        curl_setopt($ch, CURLOPT_NOBODY, false);
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_errno($ch);
    }
    
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'success' => $err === 0 && $httpCode >= 200 && $httpCode < 400
    ];
};

$fixedCount = 0;

foreach ($ptns as $ptn) {
    $url = $ptn->website;
    if (!$url) continue;

    $parsed = parse_url($url);
    $host = $parsed['host'] ?? '';
    
    if (!$host) {
        $host = $url;
    }
    
    // Strip www. to get base host
    $baseHost = str_replace('www.', '', $host);

    echo "Checking: $url... ";
    $res = $checkHttp($url);
    
    if ($res['success']) {
        echo "OK ({$res['code']})\n";
        continue;
    }
    
    echo "FAILED ({$res['code']}). Trying alternatives...\n";

    $variations = [
        "https://$baseHost",
        "https://www.$baseHost",
        "http://$baseHost",
        "http://www.$baseHost"
    ];

    $found = false;
    foreach ($variations as $testUrl) {
        if ($testUrl === $url) continue; // Already tested
        
        $testRes = $checkHttp($testUrl);
        if ($testRes['success']) {
            echo "  -> FIXED with $testUrl ({$testRes['code']})\n";
            DB::table('ptns')->where('id', $ptn->id)->update(['website' => $testUrl]);
            $fixedCount++;
            $found = true;
            break;
        }
    }

    if (!$found) {
        echo "  -> ALL ALTERNATIVES FAILED.\n";
    }
}

echo "Total fixed: $fixedCount\n";
