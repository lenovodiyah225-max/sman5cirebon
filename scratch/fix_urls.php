<?php

require __DIR__.'/../vendor/autoload.php';
$app = require_once __DIR__.'/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

$ptns = DB::table('ptns')->get();

foreach ($ptns as $ptn) {
    $url = $ptn->website;
    if (!$url) continue;

    $parsed = parse_url($url);
    $host = $parsed['host'] ?? '';
    $scheme = $parsed['scheme'] ?? 'https';
    
    if (!$host) {
        $host = $url;
        $scheme = 'https';
        $url = "$scheme://$host";
    }

    $checkUrl = function($testUrl) {
        $ch = curl_init($testUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 5); 
        curl_setopt($ch, CURLOPT_NOBODY, false); 
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
        curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_errno($ch);
        curl_close($ch);
        
        return $err === 0 && $httpCode < 400 && $httpCode > 0;
    };

    if ($checkUrl($url)) {
        echo "OK: $url\n";
        continue;
    }

    echo "FAIL: $url\n";
    
    $fixedUrl = null;

    if (strpos($host, 'www.') === 0) {
        $newHost = substr($host, 4);
        
        $variations = [
            "https://$newHost" . ($parsed['path'] ?? ''),
            "http://$newHost" . ($parsed['path'] ?? ''),
            "http://$host" . ($parsed['path'] ?? ''),
        ];
    } else {
        $newHost = 'www.' . $host;
        $variations = [
            "https://$newHost" . ($parsed['path'] ?? ''),
            "http://$newHost" . ($parsed['path'] ?? ''),
            "http://$host" . ($parsed['path'] ?? ''),
        ];
    }

    foreach ($variations as $varUrl) {
        if ($checkUrl($varUrl)) {
            $fixedUrl = $varUrl;
            break;
        }
    }

    if ($fixedUrl) {
        echo "  FIXED: $fixedUrl\n";
        DB::table('ptns')->where('id', $ptn->id)->update(['website' => $fixedUrl]);
    } else {
        echo "  COULD NOT FIX: $url\n";
    }
}
