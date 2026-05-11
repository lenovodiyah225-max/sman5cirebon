<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FixPtnUrls extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ptn:fix-urls';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically resolve and fix PTN website URLs that cause DNS/NXDOMAIN errors';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info("Starting HTTP checks for PTN URLs...");
        $ptns = DB::table('ptns')->get();
        $fixedCount = 0;

        $checkHttp = function($url) {
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3); // 3 sec max to speed up
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0');
            // Try HEAD first
            curl_setopt($ch, CURLOPT_NOBODY, true);
            curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err = curl_errno($ch);
            
            // If HEAD fails or gives error, try GET
            if ($httpCode >= 400 || $err) {
                curl_setopt($ch, CURLOPT_NOBODY, false);
                curl_exec($ch);
                $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $err = curl_errno($ch);
            }
            curl_close($ch);
            
            return [
                'code' => $httpCode,
                // Cloudflare 502 or 521 etc are also failures
                'success' => $err === 0 && $httpCode >= 200 && $httpCode < 400
            ];
        };

        foreach ($ptns as $ptn) {
            $url = $ptn->website;
            if (!$url) continue;

            $parsed = parse_url($url);
            $host = $parsed['host'] ?? '';
            
            if (!$host) {
                $host = $url;
            }
            
            $baseHost = str_replace('www.', '', $host);

            $this->info("Checking: $url");
            $res = $checkHttp($url);
            
            if ($res['success']) {
                continue; // Working fine
            }
            
            $this->warn("FAILED ({$res['code']}). Trying alternatives...");

            $variations = [
                "https://$baseHost",
                "https://www.$baseHost",
                "http://$baseHost",
                "http://www.$baseHost"
            ];

            $found = false;
            foreach ($variations as $testUrl) {
                if ($testUrl === $url) continue;
                
                $testRes = $checkHttp($testUrl);
                if ($testRes['success']) {
                    $this->info("  -> FIXED with $testUrl ({$testRes['code']})");
                    DB::table('ptns')->where('id', $ptn->id)->update(['website' => $testUrl]);
                    $fixedCount++;
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $this->error("  -> ALL ALTERNATIVES FAILED.");
                // If all alternatives failed, but the current URL has www, try stripping it as a last resort
                if (strpos($url, 'www.') !== false) {
                    $newUrl = str_replace('www.', '', $url);
                    $this->info("  -> STRIPPING WWW AS FALLBACK: $newUrl");
                    DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
                    $fixedCount++;
                }
            }
            
            // Manual fixes for specific known typos
            if (strpos($url, 'htpp://') !== false) {
                 $newUrl = str_replace('htpp://', 'https://', $url);
                 DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
                 $fixedCount++;
            }
            if (strpos($url, 'poltekessorong') !== false) {
                 $newUrl = str_replace('poltekessorong', 'poltekkessorong', $url);
                 DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
                 $fixedCount++;
            }
            if (strpos($url, 'poltekesbphcirebon') !== false) {
                 $newUrl = str_replace('poltekesbphcirebon', 'poltekesbph', $url);
                 DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
                 $fixedCount++;
            }
            if (strpos($url, 'politeknikcilacap') !== false) {
                 $newUrl = str_replace('politeknikcilacap', 'pnc', $url);
                 DB::table('ptns')->where('id', $ptn->id)->update(['website' => $newUrl]);
                 $fixedCount++;
            }
        }
        
        $this->info("Done! Fixed $fixedCount URLs using HTTP checks.");
    }
}

