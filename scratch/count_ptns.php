<?php
$jsonPath = __DIR__ . '/pt.json';
$content = file_get_contents($jsonPath);
$data = json_decode($content, true);

if ($data === null) {
    echo "JSON decode failed: " . json_last_error_msg() . "\n";
    exit;
}

$ptns = array_filter($data, function($item) {
    $isPtn = ($item['kelompokKoordinator'] ?? '') === 'PTN';
    $isPoltekkes = strpos($item['nama'], 'Politeknik Kesehatan') !== false || strpos($item['nama'], 'Poltekkes') !== false;
    return $isPtn || $isPoltekkes;
});

echo "Total PTN/Poltekkes found: " . count($ptns) . "\n";
foreach (array_slice($ptns, 0, 10) as $p) {
    echo $p['nama'] . " (" . $p['kelompokKoordinator'] . ")\n";
}
