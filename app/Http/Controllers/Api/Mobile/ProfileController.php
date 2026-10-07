<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Services\XpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * JSON equivalent of StudentDashboardController::profile/updateProfile/updateSettings
 * (web only, that controller renders Blade views) - same validation rules and
 * side effects (profile_completion recompute, referral reward check), split
 * into REST-shaped endpoints instead of one multiplexed form_type field.
 */
class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user->fresh(),
            'profile_completion' => $user->calculateProfileCompletion(),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $rules = [
            'name' => 'required|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'gender' => 'nullable|in:male,female',
            'phone' => 'nullable|string|max:20',
            'birthdate' => 'nullable|date',
            'country' => 'nullable|string|max:100',
            'city' => 'nullable|string|max:100',
            'national_id' => 'nullable|string|max:50',
            'passport_number' => 'nullable|string|max:50',
            'passport_expiry' => 'nullable|date',
            'passport_country' => 'nullable|string|max:100',
            'high_school_name' => 'nullable|string|max:200',
            'high_school_country' => 'nullable|string|max:100',
            'high_school_year' => 'nullable|integer|min:1950|max:2030',
            'high_school_gpa' => 'nullable|numeric|min:0|max:100',
            'high_school_branch' => 'nullable|string|max:100',
            'diploma_institute' => 'nullable|string|max:200',
            'diploma_country' => 'nullable|string|max:100',
            'diploma_year' => 'nullable|integer|min:1950|max:2030',
            'diploma_degree' => 'nullable|string|max:200',
            'diploma_gpa' => 'nullable|numeric|min:0|max:100',
            'bachelor_university' => 'nullable|string|max:200',
            'bachelor_country' => 'nullable|string|max:100',
            'bachelor_year' => 'nullable|integer|min:1950|max:2030',
            'bachelor_degree' => 'nullable|string|max:200',
            'bachelor_gpa' => 'nullable|numeric|min:0|max:100',
            'master_university' => 'nullable|string|max:200',
            'master_country' => 'nullable|string|max:100',
            'master_year' => 'nullable|integer|min:1950|max:2030',
            'master_degree' => 'nullable|string|max:200',
            'master_gpa' => 'nullable|numeric|min:0|max:100',
            'languages' => 'nullable|array',
            'languages.*.name' => 'nullable|string|max:50',
            'languages.*.level' => 'nullable|string|max:100',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:3072',
        ];

        $validated = $request->validate($rules);

        if ($request->hasFile('avatar')) {
            if ($user->getRawOriginal('avatar')) {
                try {
                    Storage::disk('public')->delete($user->getRawOriginal('avatar'));
                } catch (\Throwable $e) {
                }
            }
            $user->avatar = \App\Services\ImageOptimizer::store($request->file('avatar'), 'avatars', 500);
        }
        unset($validated['avatar']);

        if (isset($validated['languages'])) {
            $validated['languages'] = array_values(array_filter(
                $validated['languages'],
                fn ($lang) => !empty($lang['name']) || !empty($lang['level'])
            ));
        }

        $user->fill($validated);
        $user->profile_completion = $user->calculateProfileCompletion();
        $user->save();

        app(XpService::class)->checkReferralReward($user);

        return response()->json([
            'message' => 'تم تحديث الملف الشخصي بنجاح',
            'user' => $user->fresh(),
        ]);
    }

    public function updatePassword(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'كلمة المرور الحالية غير صحيحة'], 422);
        }

        $user->password = $request->new_password;
        $user->save();

        // Rotate tokens so other devices need to sign back in with the new password.
        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'تم تحديث كلمة المرور بنجاح']);
    }

    public function updatePrivacy(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'profile_visible_to_scholarships' => 'nullable|boolean',
            'receive_university_messages' => 'nullable|boolean',
        ]);

        $preferences = $user->preferences ?? [];
        $preferences['profile_visible_to_scholarships'] = $request->boolean('profile_visible_to_scholarships');
        $preferences['receive_university_messages'] = $request->boolean('receive_university_messages');
        $user->preferences = $preferences;
        $user->save();

        return response()->json(['message' => 'تم حفظ إعدادات الخصوصية بنجاح', 'preferences' => $user->preferences]);
    }

    public function updateNotificationPreferences(Request $request)
    {
        $user = $request->user();

        $request->validate([
            'notify_new_scholarships' => 'nullable|boolean',
        ]);

        $preferences = $user->preferences ?? [];
        $preferences['notify_new_scholarships'] = $request->boolean('notify_new_scholarships');
        $user->preferences = $preferences;
        $user->save();

        return response()->json(['message' => 'تم حفظ تفضيلات الإشعارات بنجاح', 'preferences' => $user->preferences]);
    }
}
