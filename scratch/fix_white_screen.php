<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\AcademicRecord;

$deleted = AcademicRecord::where('created_at', '>=', now()->subMinutes(30))->delete();
echo "Deleted $deleted corrupted records.\n";
