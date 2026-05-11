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

    $ip = gethostbyname($host);
    
    // If it resolves, fine!
    if ($ip !== $host) {
        echo "OK: $host ($ip)\n";
        continue;
    }

    echo "NXDOMAIN: $host\n";

    if (strpos($host, 'www.') === 0) {
        $noWww = substr($host, 4);
        $ipNoWww = gethostbyname($noWww);
        if ($ipNoWww !== $noWww) {
            $newUrl = "$scheme://$noWww" . ($parsed['path'] ?? '');
            echo "  FIXED: $newUrl ($ipNoWww)\n";
            DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
        } else {
            echo "  STILL NXDOMAIN: $noWww\n";
        }
    } else {
        $withWww = 'www.' . $host;
        $ipWithWww = gethostbyname($withWww);
        if ($ipWithWww !== $withWww) {
            $newUrl = "$scheme://$withWww" . ($parsed['path'] ?? '');
            echo "  FIXED: $newUrl ($ipWithWww)\n";
            DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
        } else {
            echo "  STILL NXDOMAIN: $withWww\n";
        }
    }
}
