<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Scholarship;
use Illuminate\Http\Request;

/**
 * JSON equivalent of StudentDashboardController::student(). Task/badge links
 * use short action keys instead of route() URLs since the mobile app
 * navigates to native screens, not web routes.
 */
class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $student = $request->user();

        $announcements = Announcement::active()->ordered()->get();
        $profileCompletion = $student->calculateProfileCompletion();

        $favoritesCount = $student->favoriteScholarships()->count();
        $applicationsCount = $student->orders()->where('status', 'pending')->count();
        $completedCount = $student->orders()->where('status', 'paid')->count();
        $reviewCount = $student->orders()->where('status', 'pending_review')->count();

        $stats = [
            'favorites' => $favoritesCount,
            'applications' => $applicationsCount,
            'completed' => $completedCount,
            'review' => $reviewCount,
        ];

        $recommendedScholarships = Scholarship::active()
            ->whereDoesntHave('favoritedBy', function ($query) use ($student) {
                $query->where('user_id', $student->id);
            })
            ->inRandomOrder()
            ->take(3)
            ->get();

        $activities = $student->orders()
            ->with('scholarship')
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($order) {
                return [
                    'type' => $order->status === 'paid' ? 'completed' : 'application',
                    'title' => $order->scholarship->title_ar ?? 'المنحة',
                    'time' => $order->created_at->diffForHumans(),
                ];
            });

        $uploadedDocCategories = $student->documents()->pluck('category');
        $requiredDocsComplete = collect(['passport', 'national_id', 'high_school_cert', 'birth_cert', 'cv'])
            ->every(fn ($key) => $uploadedDocCategories->contains($key));
        $hasApplication = ($applicationsCount + $completedCount) > 0;

        $tasks = [
            ['title' => 'إكمال الملف الشخصي', 'completed' => $profileCompletion >= 100, 'action' => 'profile'],
            ['title' => 'رفع المستندات المطلوبة', 'completed' => $requiredDocsComplete, 'action' => 'profile'],
            ['title' => 'حفظ أول منحة في المفضلة', 'completed' => $favoritesCount > 0, 'action' => 'scholarships'],
            ['title' => 'تقديم أول طلب منحة', 'completed' => $hasApplication, 'action' => 'scholarships'],
        ];

        $hasLanguageCert = $uploadedDocCategories->contains('language_cert');
        $currentLevel = (int) floor(($student->xp ?? 0) / 1000) + 1;

        $badges = [
            ['icon' => '🏆', 'name' => 'البداية القوية', 'description' => 'إنشاء الحساب وتأكيد البريد الإلكتروني', 'unlocked' => true],
            ['icon' => '⭐', 'name' => 'الملف الذهبي', 'description' => 'إكمال ملفك الشخصي بنسبة 100%', 'unlocked' => $profileCompletion >= 100],
            ['icon' => '🎓', 'name' => 'المثقف الأديب', 'description' => 'رفع شهادة لغة معتمدة بالملف', 'unlocked' => $hasLanguageCert],
            ['icon' => '⚡', 'name' => 'التقديم الأول', 'description' => 'إرسال أول طلب منحة دراسية بنجاح', 'unlocked' => $hasApplication],
            ['icon' => '💎', 'name' => 'المفضلة', 'description' => 'حفظ أول منحة في قائمة المفضلة', 'unlocked' => $favoritesCount > 0],
            ['icon' => '🚀', 'name' => 'طموح لا ينتهي', 'description' => 'الوصول إلى المستوى الخامس في المنصة', 'unlocked' => $currentLevel >= 5],
        ];

        return response()->json([
            'profile_completion' => $profileCompletion,
            'stats' => $stats,
            'announcements' => $announcements,
            'recommended_scholarships' => $recommendedScholarships,
            'activities' => $activities,
            'tasks' => $tasks,
            'badges' => $badges,
        ]);
    }
}
