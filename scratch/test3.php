<?php
$urls = [
    'https://pnc.ac.id',
    'https://isi-ska.ac.id',
    'https://www.isi-ska.ac.id',
    'https://untidar.ac.id',
    'https://www.untidar.ac.id'
];

foreach ($urls as $url) {
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
    curl_exec($ch);
    echo "$url: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
    curl_close($ch);
}
