<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Scholarship;
use App\Models\ScholarshipMatchScore;
use App\Services\ScholarshipMatchService;
use Illuminate\Http\Request;

/**
 * JSON equivalent of the scholarship-browsing parts of StudentDashboardController
 * (scholarships/show/favorites/toggleFavorite/computeMatchScores) plus the
 * legacy UserApplicationController::index list. Same filtering/caching logic,
 * reused as-is.
 */
class ScholarshipController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('q');
        $categories = $request->get('category');
        $coverages = $request->get('coverage');

        $query = Scholarship::active()
            ->where(function ($q) {
                $q->where('deadline', '>=', now()->startOfDay())
                    ->orWhereNull('deadline');
            })
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title_ar', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%")
                        ->orWhere('university', 'like', "%{$search}%")
                        ->orWhereJsonContains('tags', $search);
                });
            })
            ->when($categories, function ($q) use ($categories) {
                return $q->where(function ($subQuery) use ($categories) {
                    foreach ((array) $categories as $categoryItem) {
                        $subQuery->orWhereJsonContains('categories', $categoryItem);
                    }
                });
            })
            ->when($coverages, function ($q) use ($coverages) {
                return $q->where(function ($subQuery) use ($coverages) {
                    foreach ((array) $coverages as $coverItem) {
                        $subQuery->orWhereJsonContains('coverage', $coverItem);
                    }
                });
            });

        $scholarships = $query->latest()->paginate(12);

        $user = $request->user();
        [$matchScores, $matchMissing] = $this->getCachedMatchScores($user, $scholarships);

        return response()->json([
            'scholarships' => $scholarships->items(),
            'pagination' => [
                'current_page' => $scholarships->currentPage(),
                'last_page' => $scholarships->lastPage(),
                'total' => $scholarships->total(),
            ],
            'match_scores' => $matchScores,
            'match_missing' => $matchMissing,
        ]);
    }

    public function show(Request $request, Scholarship $scholarship)
    {
        if ($scholarship->status !== 'active') {
            abort(404);
        }

        $user = $request->user();

        $hasPaid = Order::paid()
            ->where('user_id', $user->id)
            ->where('scholarship_id', $scholarship->id)
            ->exists();
        $isFavorited = $scholarship->favoritedBy()->where('user_id', $user->id)->exists();

        $matchService = app(ScholarshipMatchService::class);
        $scores = $matchService->getOrComputeScores($user, collect([$scholarship]));
        $matchScore = $scores[$scholarship->id] ?? null;

        return response()->json([
            'scholarship' => $scholarship,
            'has_paid' => $hasPaid,
            'is_favorited' => $isFavorited,
            'match_score' => $matchScore,
        ]);
    }

    public function toggleFavorite(Request $request, Scholarship $scholarship)
    {
        $user = $request->user();

        $exists = $user->favoriteScholarships()->where('scholarship_id', $scholarship->id)->exists();

        if ($exists) {
            $user->favoriteScholarships()->detach($scholarship->id);

            return response()->json(['message' => 'تمت إزالة المنحة من المفضلة', 'favorited' => false]);
        }

        $user->favoriteScholarships()->attach($scholarship->id);

        return response()->json(['message' => 'تمت إضافة المنحة إلى المفضلة', 'favorited' => true]);
    }

    public function favorites(Request $request)
    {
        $user = $request->user();
        $scholarships = $user->favoriteScholarships()->get();

        [$matchScores, $matchMissing] = $this->getCachedMatchScores($user, $scholarships);

        return response()->json([
            'scholarships' => $scholarships,
            'match_scores' => $matchScores,
            'match_missing' => $matchMissing,
        ]);
    }

    public function computeMatchScores(Request $request, ScholarshipMatchService $matchService)
    {
        $validated = $request->validate([
            'scholarship_ids' => 'required|array|max:20',
            'scholarship_ids.*' => 'integer',
        ]);

        $scholarships = Scholarship::active()->whereIn('id', $validated['scholarship_ids'])->get();
        $scores = $matchService->computeBatch($request->user(), $scholarships);

        return response()->json([
            'scores' => collect($scores)->map(fn ($s) => [
                'scholarship_id' => $s->scholarship_id,
                'score' => $s->score,
                'summary' => $s->summary,
            ])->values(),
        ]);
    }

    public function applications(Request $request)
    {
        $applications = $request->user()->scholarshipApplications()->with('scholarship')->latest()->paginate(10);

        return response()->json([
            'applications' => $applications->items(),
            'pagination' => [
                'current_page' => $applications->currentPage(),
                'last_page' => $applications->lastPage(),
                'total' => $applications->total(),
            ],
        ]);
    }

    private function getCachedMatchScores($user, $scholarships): array
    {
        $cachedScores = ScholarshipMatchScore::where('user_id', $user->id)
            ->whereIn('scholarship_id', collect($scholarships)->pluck('id'))
            ->get()
            ->keyBy('scholarship_id');

        $matchScores = [];
        $matchMissing = [];
        foreach ($scholarships as $scholarship) {
            $cached = $cachedScores->get($scholarship->id);
            if ($cached && $cached->isFresh($user, $scholarship)) {
                $matchScores[$scholarship->id] = $cached->score;
            } else {
                $matchMissing[] = $scholarship->id;
            }
        }

        return [$matchScores, $matchMissing];
    }
}
