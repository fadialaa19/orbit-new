<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\SupportTicket;
use App\Models\Scholarship;

class SearchController extends Controller
{
    public function globalSearch(Request $request)
    {
        $q = trim((string) $request->input('q'));

        $results = [
            'students' => [],
            'tickets' => [],
            'scholarships' => [],
        ];

        if ($q !== '') {
            // بيقبل البحث بالمعرف بأي صيغة: 233 أو ORB-233 أو #ORB-233
            $possibleId = preg_replace('/^#?orb-?/i', '', $q);
            $studentId = ctype_digit($possibleId) ? (int) $possibleId : null;

            $results['students'] = User::where('role', 'student')
                ->where(function ($query) use ($q, $studentId) {
                    $query->where('name', 'LIKE', "%{$q}%")
                        ->orWhere('email', 'LIKE', "%{$q}%");

                    if ($studentId !== null) {
                        $query->orWhere('id', $studentId);
                    }
                })
                ->take(10)->get();

            $results['tickets'] = SupportTicket::with('user')
                ->where('subject', 'LIKE', "%{$q}%")
                ->take(10)->get();

            $results['scholarships'] = Scholarship::where('title_ar', 'LIKE', "%{$q}%")
                ->orWhere('title_en', 'LIKE', "%{$q}%")
                ->take(10)->get();
        }

        return view('admin.search-results', compact('results', 'q'));
    }
}