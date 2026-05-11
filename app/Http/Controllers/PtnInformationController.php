<?php

namespace App\Http\Controllers;

use App\Models\Ptn;
use Illuminate\Http\Request;

class PtnInformationController extends Controller
{
    public function index(Request $request)
    {
        $query = Ptn::query();
        $searchTerm = $request->search;

        if ($searchTerm && $searchTerm != '') {
            $search = strtolower($searchTerm);
            
            // Map common acronyms to full names for better matching
            $acronyms = [
                'ugm' => 'gadjah mada',
                'ui' => 'universitas indonesia',
                'itb' => 'teknologi bandung',
                'ipb' => 'pertanian bogor',
                'its' => 'sepuluh nopember',
                'unpad' => 'padjadjaran',
                'undip' => 'diponegoro',
                'ub' => 'brawijaya',
                'unair' => 'airlangga',
                'uns' => 'sebelas maret',
                'upi' => 'pendidikan indonesia',
                'unhas' => 'hasanuddin',
                'uny' => 'negeri yogyakarta',
                'um' => 'negeri malang',
                'unnes' => 'negeri semarang',
                'unj' => 'negeri jakarta',
                'usu' => 'sumatera utara',
                'unand' => 'andalas',
                'unila' => 'lampung',
                'usk' => 'syiah kuala',
                'unsri' => 'sriwijaya',
                'unmul' => 'mulawarman',
                'unmat' => 'mataram',
                'untirta' => 'tirtayasa',
                'upnvj' => 'pembangunan nasional veteran jakarta',
                'upnvjt' => 'pembangunan nasional veteran jawa timur',
                'upnvy' => 'pembangunan nasional veteran yogyakarta',
            ];

            $expandedSearch = $search;
            foreach ($acronyms as $acro => $full) {
                if (preg_match("/\b{$acro}\b/i", $search)) {
                    $expandedSearch .= " " . $full;
                }
            }
            
            // Handle common typos and variations
            $expandedSearch = str_replace('gajah', 'gadjah', $expandedSearch);
            $expandedSearch = str_replace('padjajaran', 'padjadjaran', $expandedSearch);
            $expandedSearch = str_replace('november', 'nopember', $expandedSearch); // ITS

            $words = array_unique(explode(' ', $expandedSearch));
            $words = array_filter($words, function($w) { return strlen($w) > 1; });

            $query->where(function($q) use ($words) {
                // Each word in the search must be found in either name, province, or city
                foreach ($words as $word) {
                    $q->where(function($sub) use ($word) {
                        $sub->where('name', 'like', "%{$word}%")
                          ->orWhere('province', 'like', "%{$word}%")
                          ->orWhere('city', 'like', "%{$word}%");
                    });
                }
            });
        }

        if ($request->has('province') && $request->province !== 'all') {
            $query->where('province', $request->province);
        }

        if ($request->has('type') && $request->type !== 'all') {
            $query->where('type', $request->type);
        }

        $ptnsData = $query->get();

        if ($searchTerm && $searchTerm != '') {
            // Rank by Relevance in PHP
            $searchWords = explode(' ', strtolower($searchTerm));
            $ptns = $ptnsData->map(function($ptn) use ($searchWords) {
                $name = strtolower($ptn->name);
                $score = 0;
                
                // Exact phrase match bonus
                $fullSearch = implode(' ', $searchWords);
                if (str_contains($name, $fullSearch)) $score += 500;
                
                foreach ($searchWords as $word) {
                    if (str_contains($name, $word)) {
                        $score += 50;
                    } else {
                        // Check for common typo variations in database name
                        $normalizedName = str_replace(['gadjah', 'padjadjaran', 'nopember'], ['gajah', 'padjajaran', 'november'], $name);
                        if (str_contains($normalizedName, $word)) $score += 40;
                    }
                }
                
                // Bonus for match in city or province
                foreach ($searchWords as $word) {
                    if (str_contains(strtolower($ptn->city), $word)) $score += 20;
                    if (str_contains(strtolower($ptn->province), $word)) $score += 20;
                }

                $ptn->search_score = $score;
                return $ptn;
            })
            ->sortByDesc('search_score')
            ->values();
        } else {
            $ptns = $ptnsData->sortBy('name')->values();
        }

        $provinces = Ptn::select('province')->distinct()->orderBy('province')->pluck('province');
        $types = ['Akademi', 'Institut', 'Kedinasan', 'Politeknik', 'Sekolah Tinggi', 'Universitas'];

        return antigravity('Siswa/PtnIndex', [
            'ptns' => $ptns,
            'provinces' => $provinces,
            'types' => $types,
            'currentSearch' => $searchTerm ?? '',
            'currentProvince' => $request->province ?? 'all',
            'currentType' => $request->type ?? 'all'
        ]);
    }

    public function show($slug)
    {
        $ptn = Ptn::with(['faculties.studyPrograms', 'ukms', 'activities'])->where('slug', $slug)->firstOrFail();
        
        return antigravity('Siswa/PtnDetail', [
            'ptn' => $ptn
        ]);
    }
}
