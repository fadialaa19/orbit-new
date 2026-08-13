<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use App\Models\Scholarship;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * JSON equivalent of GuestController (app/Http/Controllers/GuestController.php),
 * used for the Flutter app's unauthenticated / browse-before-login experience.
 * Read-only, no user context.
 */
class GuestController extends Controller
{
    public function home()
    {
        $stats = [
            'students' => User::where('role', 'student')->count(),
            'scholarships' => Scholarship::active()->count(),
            'success_stories' => Testimonial::where('status', 'approved')->count(),
            'countries' => Scholarship::whereNotNull('country')->distinct('country')->count('country'),
        ];

        return response()->json([
            'stats' => $stats,
            'testimonials' => Testimonial::active()->latest()->take(3)->get(),
            'featured_scholarships' => Scholarship::active()->latest('id')->take(6)->get(),
        ]);
    }

    public function scholarships(Request $request)
    {
        $search = $request->get('q');
        $category = $request->get('category');

        $scholarships = Scholarship::active()
            ->when($search, function ($query, $search) {
                return $query->where(function ($q) use ($search) {
                    $q->where('title_ar', 'like', "%{$search}%")
                        ->orWhere('title_en', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%")
                        ->orWhere('university', 'like', "%{$search}%");
                });
            })
            ->when($category, function ($query, $category) {
                return $query->whereJsonContains('categories', $category);
            })
            ->latest('id')
            ->paginate(12);

        return response()->json([
            'scholarships' => $scholarships->items(),
            'pagination' => [
                'current_page' => $scholarships->currentPage(),
                'last_page' => $scholarships->lastPage(),
                'total' => $scholarships->total(),
            ],
        ]);
    }

    public function scholarshipShow(Scholarship $scholarship)
    {
        if ($scholarship->status !== 'active') {
            abort(404);
        }

        return response()->json(['scholarship' => $scholarship]);
    }

    public function about()
    {
        return response()->json([
            'students_count' => User::where('role', 'student')->count(),
            'scholarships_count' => Scholarship::active()->count(),
            'universities_count' => Scholarship::select('university')->distinct()->count('university'),
            'team_members' => User::admins()->where('status', 'active')->where('show_on_team', true)->where('is_hidden', false)->get([
                'id', 'name', 'avatar', 'role', 'job_title', 'team_bio',
                'instagram_url', 'facebook_url', 'telegram_url', 'twitter_url', 'linkedin_url', 'whatsapp_url',
            ])->map(function ($member) {
                $roleLabels = [
                    'super_admin' => 'مؤسس ومدير تنفيذي',
                    'scholarship_admin' => 'خبير منح دراسية',
                    'support_admin' => 'مدير دعم فني',
                ];
                $roleBios = [
                    'super_admin' => 'يقود المنصة نحو تمكين آلاف الطلاب من تحقيق أحلامهم الدراسية حول العالم.',
                    'scholarship_admin' => 'خبير في مجال المنح الدولية وشراكات الجامعات العالمية ودعم الطلاب.',
                    'support_admin' => 'مختص في تطوير حلول الدعم الفني وتحسين تجربة المستخدم على المنصة.',
                ];

                return [
                    'id' => $member->id,
                    'name' => $member->name,
                    'avatar' => $member->avatar,
                    'job_title' => $member->job_title ?: ($roleLabels[$member->role] ?? 'عضو فريق'),
                    'bio' => $member->team_bio ?: ($roleBios[$member->role] ?? 'خبير في إدارة المنح الدراسية ودعم الطلاب لتحقيق طموحاتهم الأكاديمية.'),
                    // Cast to object so an empty result still serializes as `{}`, not `[]` -
                    // array_filter() resets keys, and json_encode() would otherwise emit a
                    // JSON array for a fully-empty filtered result, breaking typed clients.
                    'socials' => (object) array_filter([
                        'instagram' => $member->instagram_url,
                        'facebook' => $member->facebook_url,
                        'telegram' => $member->telegram_url,
                        'twitter' => $member->twitter_url,
                        'linkedin' => $member->linkedin_url,
                        'whatsapp' => $member->whatsapp_url,
                    ]),
                ];
            }),
        ]);
    }

    public function services()
    {
        return response()->json([
            'students_count' => User::where('role', 'student')->count(),
            'testimonials' => Testimonial::active()->get(),
        ]);
    }

    public function contact()
    {
        return response()->json([
            'email' => Setting::get('contact_email', 'orbit.ships@gmail.com'),
            'phone' => Setting::get('contact_phone', '+970 59 270 4945'),
        ]);
    }

    public function submitContact(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:3000',
        ]);

        $contactMessage = ContactMessage::create($validated);

        try {
            User::admins()->get()->each->notify(new \App\Notifications\NewContactMessageNotification($contactMessage));
        } catch (\Exception $e) {
            \Log::warning('Failed to notify admins of new contact message: '.$e->getMessage());
        }

        return response()->json(['message' => 'تم إرسال رسالتك بنجاح! فريقنا رح يتواصل معك بأقرب وقت.']);
    }
}
