<?php
$ch = curl_init('https://pnc.ac.id');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
$output = curl_exec($ch);
echo "pnc.ac.id HTTP: " . curl_getinfo($ch, CURLINFO_HTTP_CODE) . "\n";
echo "Content length: " . strlen($output) . "\n";
echo substr($output, 0, 500);
curl_close($ch);
