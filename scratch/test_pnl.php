<?php
$urls = ['https://pnl.ac.id', 'https://www.pnl.ac.id', 'http://pnl.ac.id', 'http://www.pnl.ac.id'];

foreach ($urls as $url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_NOBODY, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    $output = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);
    
    echo "$url -> HTTP $httpCode, Err: $err\n";
    if (strpos($output, '502 Bad Gateway') !== false || strpos($output, 'cloudflare') !== false) {
        echo "  Cloudflare error detected\n";
    }
}
