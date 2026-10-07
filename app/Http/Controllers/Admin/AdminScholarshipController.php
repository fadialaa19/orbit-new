<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Scholarship;
use App\Services\ImageOptimizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AdminScholarshipController extends Controller
{
    // دالة خاصة لتجهيز البيانات المشتركة للصفحة مع تحديث فوري للمنح المنتهية
    private function getCommonData(?string $search = null)
    {
        // خطوة ذكية ولحظية: تحويل أي منحة نشطة وتجاوزت الـ deadline إلى closed فوراً عند تحميل الصفحة
        Scholarship::where('status', 'active')
            ->whereNotNull('deadline')
            ->where('deadline', '<', now()->startOfDay())
            ->update(['status' => 'closed']);

        $query = Scholarship::with('creator')->orderBy('priority')->latest();

        if (filled($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('title_ar', 'like', "%{$search}%")
                  ->orWhere('title_en', 'like', "%{$search}%")
                  ->orWhere('university', 'like', "%{$search}%")
                  ->orWhere('country', 'like', "%{$search}%");
            });
        }

        // الآن نقوم بجلب البيانات والإحصائيات وهي محدثة 100% وبشكل صحيح
        return [
            'scholarships' => $query->paginate(10)->withQueryString(),
            'search' => $search,
            'stats' => [
                'total' => Scholarship::count(),
                'active' => Scholarship::where('status', 'active')->count(),
                'closed' => Scholarship::where('status', 'closed')->count(),
            ]
        ];
    }

    public function index(Request $request)
    {
        return view('admin.scholarships', $this->getCommonData($request->search));
    }

    public function create()
    {
        return view('admin.scholarships', $this->getCommonData());
    }

    /**
     * عرض مختصر ومنسّق لتفاصيل منحة واحدة - مخصص لمساعدة الدعم الفني
     * بإعطاء الطلاب سعر التقديم من خلالنا وباقي التفاصيل بسرعة، بدون
     * الحاجة لصلاحية التعديل الكاملة (متاح لصلاحية scholarships-view).
     */
    public function show(Scholarship $scholarship)
    {
        return view('admin.scholarships.show', compact('scholarship'));
    }

    public function store(Request $request)
{
    $request->validate([
        'title_ar' => 'required|string|max:255',
        'title_en' => 'required|string|max:255',
        'country' => 'required|string',
        'university' => 'required|string',
        'university_url' => 'nullable|url|max:2000',
        'deadline' => 'required|date',
        'description' => 'nullable|string',
        'overview' => 'nullable|string',
        'conditions' => 'nullable|string',
        'documents' => 'nullable|string',
        'features' => 'nullable|string',
        'application_process' => 'nullable|string',
        'financial_value' => 'nullable|string|max:255',
        'min_gpa' => 'nullable|numeric|min:0|max:100',
        'applicants_count' => 'nullable|integer|min:0',
        'recommended_tags' => 'nullable|string|max:255', // نستقبله كنص أولاً
        'categories' => 'required|array|min:1',
        'categories.*' => 'in:Bachelor,Master,PhD,Short Course',
        'coverage' => 'nullable|array',
        'tags' => 'nullable|array',
        'application_url' => 'nullable|url|max:500',
        'apply_via_us_link' => 'nullable|url|max:500',
        'price' => 'nullable|numeric|min:0|max:99999999.99',
        'main_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_en' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_mobile' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_mobile_en' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'logo_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_url' => 'nullable|url|max:500',
        'main_image_mobile_url' => 'nullable|url|max:500',
        'logo_image_url' => 'nullable|url|max:500',
    ], [
        // صيغة HEIC/HEIF (افتراضية بكاميرا آيفون) بترفضها المتصفحات والسيرفر لأنها
        // مو صيغة ويب قياسية - رسالة واضحة بدل "must be a file of type" الغامضة.
        'main_image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_en.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_mobile.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_mobile_en.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'logo_image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
    ]);

    $data = $request->except(['created_by', 'process_enabled', 'process_price', 'process_locked_message']);
    if (!auth()->user()->isSuperAdmin() && !in_array('scholarships-process', auth()->user()->permissions ?? [], true)) {
        unset($data['application_process']);
    }

    // منحة ممكن تشمل أكثر من مرحلة دراسية - category المفرد بيبقى أول
    // عنصر من القائمة فقط لتوافق أي كود قديم لسا بيقرأه مباشرة.
    $data['categories'] = $request->input('categories');
    $data['category'] = $data['categories'][0];

    // 1. حل مشكلة الـ recommended_tags: تحويل النص المفصول بفاصلة إلى مصفوفة (لأن الموديل يعامله كـ array)
    if ($request->filled('recommended_tags')) {
        // تحويل السلسلة النصية "tag1, tag2" إلى مصفوفة ['tag1', 'tag2'] وتنظيف الفراغات.
        // نتخلص أيضاً من أي بايتات UTF-8 غير صالحة قد ينسخها المتصفح عند اللصق (تسبب
        // JsonEncodingException قاتلة وقت الحفظ لأن الموديل يخزّن الحقل كـ JSON array).
        $data['recommended_tags'] = array_map(
            fn ($tag) => trim(mb_convert_encoding($tag, 'UTF-8', 'UTF-8')),
            explode(',', $request->input('recommended_tags'))
        );
    } else {
        $data['recommended_tags'] = [];
    }

    // عمود price مخصص لسعر خدمة "التقديم عن طريقنا" (راجع تعليق العمود بالمايجريشن:
    // "Price for Apply via Us service; NULL means free grant") - لا علاقة له بنص
    // financial_value الوصفي (زي "راتب شهري 1800 يورو، عقد 3 سنوات"). يُدخله الأدمن
    // يدوياً من خانة مخصصة فقط، ولا يُستنتج أبداً من نص حر لتفادي أرقام خاطئة.
    $data['price'] = $request->filled('price') ? $request->input('price') : null;

    // ضمان عدم تصفير الفلاتر الأساسية
    $data['tags'] = $request->has('tags') ? $request->input('tags') : [];
    $data['coverage'] = $request->has('coverage') ? $request->input('coverage') : [];
    $data['is_fully_funded'] = $request->boolean('is_fully_funded');

    // رفع الصور: نخزّن المسار النسبي فقط (وليس رابطاً كاملاً جاهزاً)، لأن
    // الرابط الكامل المُخزَّن مسبقاً يتعطّل لو تغيّر النطاق أو البروتوكول
    // لاحقاً. الرابط الفعلي يُبنى تلقائياً عند العرض دائماً (Scholarship model).
    if ($request->hasFile('main_image')) {
        $data['main_image'] = ImageOptimizer::store($request->file('main_image'), 'scholarships/main-images', 1600);
    } elseif ($request->filled('main_image_url')) {
        $data['main_image'] = $request->input('main_image_url');
    }

    if ($request->hasFile('main_image_mobile')) {
        $data['main_image_mobile'] = ImageOptimizer::store($request->file('main_image_mobile'), 'scholarships/main-images-mobile', 1200);
    } elseif ($request->filled('main_image_mobile_url')) {
        $data['main_image_mobile'] = $request->input('main_image_mobile_url');
    }

    // غلاف الواجهة الإنجليزية (اختياري) - لو ما انرفع، الموديل بيرجع تلقائياً
    // للغلاف العربي (localized_main_image accessor).
    if ($request->hasFile('main_image_en')) {
        $data['main_image_en'] = ImageOptimizer::store($request->file('main_image_en'), 'scholarships/main-images', 1600);
    }

    if ($request->hasFile('main_image_mobile_en')) {
        $data['main_image_mobile_en'] = ImageOptimizer::store($request->file('main_image_mobile_en'), 'scholarships/main-images-mobile', 1200);
    }

    if ($request->hasFile('logo_image')) {
        $data['logo_image'] = ImageOptimizer::store($request->file('logo_image'), 'scholarships/logos', 500);
    } elseif ($request->filled('logo_image_url')) {
        $data['logo_image'] = $request->input('logo_image_url');
    }

    // أي انهيار غير متوقع هون (مثلاً بيانات لا تُحفظ كـ JSON، أو مشكلة تخزين) كان
    // يظهر كصفحة "500 خطأ في الخادم" فارغة تماماً بدون أي تفاصيل للأدمن. بدل هيك،
    // نعرض رسالة واضحة بنفس صندوق الأخطاء المستخدم أصلاً بهاي الصفحة، ونسجّل
    // التفاصيل الحقيقية بالـ log حتى يمكن تتبعها.
    try {
        // منحة جديدة تاخد آخر أولوية (آخر الصف) تلقائياً، عشان ما تقفز
        // فوق منح موجودة أصلاً بدون قصد.
        $nextPriority = (int) Scholarship::max('priority') + 1;
        Scholarship::create(array_merge($data, ['status' => 'active', 'priority' => $nextPriority, 'created_by' => auth()->id()]));
    } catch (\Throwable $e) {
        Log::error('Failed to create scholarship: ' . $e->getMessage());
        return redirect()->back()->withInput()->withErrors([
            'error' => __('تعذّر حفظ المنحة. يرجى مراجعة الحقول (خصوصاً النصوص المنسوخة من مصادر خارجية) والمحاولة مجدداً.'),
        ]);
    }

    // إشعار الطلاب بيصير عبر جدولة مستقلة (routes/console.php، كل دقيقة) وليس هون
    // مباشرة - لأنه على الاستضافة الحية ما في queue worker، وإرسال إيميلات لكل
    // الطلاب داخل نفس الطلب كان يعلّق صفحة الأدمن لحد ما تخلص كل الإيميلات.

    return redirect()->route('admin.scholarships.index')->with('success', __('تم نشر المنحة بنجاح!'));
}
public function edit(Scholarship $scholarship)
    {
        return view('admin.scholarships.edit', compact('scholarship'));
    }

/**
 * تغيير أولوية منحة معينة - لو الأولوية الجديدة محجوزة أصلاً لمنحة تانية،
 * هاي المنحة التانية تاخد الأولوية القديمة تبع المنحة الحالية (تبديل
 * كامل، مش إزاحة كل الصفوف اللي بينهم زي ترقيم قوائم تشغيل).
 */
public function updatePriority(Request $request, Scholarship $scholarship)
{
    $validated = $request->validate([
        'priority' => 'required|integer|min:1',
    ]);

    $newPriority = $validated['priority'];
    $oldPriority = $scholarship->priority;

    if ($oldPriority === $newPriority) {
        return back()->with('success', __('الأولوية بدون تغيير.'));
    }

    $holder = Scholarship::where('priority', $newPriority)->where('id', '!=', $scholarship->id)->first();

    if ($holder) {
        $holder->update(['priority' => $oldPriority]);
    }

    $scholarship->update(['priority' => $newPriority]);

    return back()->with('success', $holder
        ? "تم نقل \"{$scholarship->localized('title_ar')}\" للأولوية {$newPriority}، و\"{$holder->localized('title_ar')}\" أخذت الأولوية {$oldPriority}."
        : "تم تحديث الأولوية إلى {$newPriority}.");
}

public function update(Request $request, Scholarship $scholarship)
{
    $request->validate([
        'title_ar' => 'required|string|max:255',
        'title_en' => 'required|string|max:255',
        'country' => 'required|string',
        'university' => 'required|string',
        'university_url' => 'nullable|url|max:2000',
        'deadline' => 'required|date',
        'description' => 'nullable|string',
        'overview' => 'nullable|string',
        'conditions' => 'nullable|string',
        'documents' => 'nullable|string',
        'features' => 'nullable|string',
        'application_process' => 'nullable|string',
        'financial_value' => 'nullable|string|max:255',
        'min_gpa' => 'nullable|numeric|min:0|max:100',
        'applicants_count' => 'nullable|integer|min:0',
        'recommended_tags' => 'nullable|string|max:255',
        'categories' => 'required|array|min:1',
        'categories.*' => 'in:Bachelor,Master,PhD,Short Course',
        'coverage' => 'nullable|array',
        'tags' => 'nullable|array',
        'application_url' => 'nullable|url|max:500',
        'apply_via_us_link' => 'nullable|url|max:500',
        'price' => 'nullable|numeric|min:0|max:99999999.99',
        'status' => 'required|in:active,closed',
        'main_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_en' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_mobile' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_mobile_en' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'logo_image' => 'nullable|file|mimes:jpg,jpeg,png,gif,bmp,webp,svg,avif',
        'main_image_url' => 'nullable|url|max:500',
        'main_image_mobile_url' => 'nullable|url|max:500',
        'logo_image_url' => 'nullable|url|max:500',
        'remove_main_image_en' => 'nullable|boolean',
        'remove_main_image_mobile_en' => 'nullable|boolean',
    ], [
        'main_image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_en.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_mobile.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'main_image_mobile_en.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
        'logo_image.mimes' => 'صيغة هذه الصورة غير مدعومة (مثلاً HEIC من آيفون). حوّلها إلى JPEG أو PNG أو WebP أولاً ثم أعد رفعها.',
    ]);

    $data = $request->except(['created_by', 'process_enabled', 'process_price', 'process_locked_message']);
    if (!auth()->user()->isSuperAdmin() && !in_array('scholarships-process', auth()->user()->permissions ?? [], true)) {
        unset($data['application_process']);
    }

    // منحة ممكن تشمل أكثر من مرحلة دراسية - category المفرد بيبقى أول
    // عنصر من القائمة فقط لتوافق أي كود قديم لسا بيقرأه مباشرة.
    $data['categories'] = $request->input('categories');
    $data['category'] = $data['categories'][0];

    // 1. معالجة الـ recommended_tags لمنع تعارض مصفوفة الـ Model وحذف الفلاتر.
    // نفس معالجة الترميز المطبّقة في store() لمنع JsonEncodingException.
    if ($request->filled('recommended_tags')) {
        $data['recommended_tags'] = array_map(
            fn ($tag) => trim(mb_convert_encoding($tag, 'UTF-8', 'UTF-8')),
            explode(',', $request->input('recommended_tags'))
        );
    } else {
        $data['recommended_tags'] = [];
    }

    // عمود price - راجع نفس الشرح المفصّل في store() أعلاه. يُحدَّث فقط من خانة
    // الإدخال المخصصة؛ ترك الخانة فارغة يعني منحة مجانية (NULL) وليس "بدون تغيير".
    $data['price'] = $request->filled('price') ? $request->input('price') : null;

    // حماية الفلاتر عند التعديل: إذا لم يتم اختيار أي checkbox، نحتفظ بالقديم ولا نحذفه بالكامل
    $data['tags'] = $request->has('tags') ? $request->input('tags') : $scholarship->tags;
    $data['coverage'] = $request->has('coverage') ? $request->input('coverage') : $scholarship->coverage;
    $data['is_fully_funded'] = $request->boolean('is_fully_funded');

    // تحديث الصور
    if ($request->hasFile('main_image')) {
        $data['main_image'] = ImageOptimizer::store($request->file('main_image'), 'scholarships/main-images', 1600);
    } elseif ($request->filled('main_image_url')) {
        $data['main_image'] = $request->input('main_image_url');
    } else {
        // نستخدم القيمة الخام (غير المحوّلة عبر accessor) حتى لا يُعاد حفظ
        // رابط كامل جاهز بدل المسار النسبي الأصلي عند عدم تغيير الصورة.
        $data['main_image'] = $scholarship->getRawOriginal('main_image');
    }

    if ($request->hasFile('main_image_mobile')) {
        $data['main_image_mobile'] = ImageOptimizer::store($request->file('main_image_mobile'), 'scholarships/main-images-mobile', 1200);
    } elseif ($request->filled('main_image_mobile_url')) {
        $data['main_image_mobile'] = $request->input('main_image_mobile_url');
    } else {
        $data['main_image_mobile'] = $scholarship->getRawOriginal('main_image_mobile');
    }

    // غلاف الواجهة الإنجليزية (اختياري) - رفع جديد، أو إزالة (رجوع للغلاف
    // العربي تلقائياً)، أو الإبقاء على الموجود لو ما تغيّر شي.
    if ($request->hasFile('main_image_en')) {
        $data['main_image_en'] = ImageOptimizer::store($request->file('main_image_en'), 'scholarships/main-images', 1600);
    } elseif ($request->boolean('remove_main_image_en')) {
        $data['main_image_en'] = null;
    } else {
        $data['main_image_en'] = $scholarship->getRawOriginal('main_image_en');
    }

    if ($request->hasFile('main_image_mobile_en')) {
        $data['main_image_mobile_en'] = ImageOptimizer::store($request->file('main_image_mobile_en'), 'scholarships/main-images-mobile', 1200);
    } elseif ($request->boolean('remove_main_image_mobile_en')) {
        $data['main_image_mobile_en'] = null;
    } else {
        $data['main_image_mobile_en'] = $scholarship->getRawOriginal('main_image_mobile_en');
    }

    if ($request->hasFile('logo_image')) {
        $data['logo_image'] = ImageOptimizer::store($request->file('logo_image'), 'scholarships/logos', 500);
    } elseif ($request->filled('logo_image_url')) {
        $data['logo_image'] = $request->input('logo_image_url');
    } else {
        $data['logo_image'] = $scholarship->getRawOriginal('logo_image');
    }

    try {
        $scholarship->update($data);
    } catch (\Throwable $e) {
        Log::error('Failed to update scholarship #' . $scholarship->id . ': ' . $e->getMessage());
        return redirect()->back()->withInput()->withErrors([
            'error' => __('تعذّر حفظ التعديلات. يرجى مراجعة الحقول (خصوصاً النصوص المنسوخة من مصادر خارجية) والمحاولة مجدداً.'),
        ]);
    }

    return redirect()->route('admin.scholarships.index')->with('success', __('تم تحديث المنحة بنجاح!'));
}
    public function destroy(Scholarship $scholarship)
    {
        abort_unless(auth()->user()->isSuperAdmin() || in_array('scholarships-delete', auth()->user()->permissions ?? [], true), 403);
        $scholarship->delete();
        return redirect()->route('admin.scholarships.index')->with('success', __('تم حذف المنحة بنجاح!'));
    }

    public function trash()
    {
        $scholarships = Scholarship::onlyTrashed()->latest('deleted_at')->paginate(20);
        return view('admin.scholarships.trash', compact('scholarships'));
    }

    public function deleteExpired()
    {
        abort_unless(auth()->user()->isSuperAdmin() || in_array('scholarships-delete', auth()->user()->permissions ?? [], true), 403);
        $expired = Scholarship::whereNotNull('deadline')->where('deadline', '<', now()->startOfDay())->get();
        $count = $expired->count();
        foreach ($expired as $scholarship) $scholarship->delete();
        return back()->with('success', "تم نقل {$count} منحة منتهية فقط إلى السلة");
    }

    public function restore($id)
    {
        Scholarship::onlyTrashed()->findOrFail($id)->restore();
        return back()->with('success', __('تمت استعادة المنحة'));
    }

    public function forceDelete($id)
    {
        abort_unless(auth()->user()->isSuperAdmin() || in_array('scholarships-delete', auth()->user()->permissions ?? [], true), 403);
        Scholarship::onlyTrashed()->findOrFail($id)->forceDelete();
        return back()->with('success', __('تم حذف المنحة نهائيًا'));
    }

    public function emptyTrash()
    {
        abort_unless(auth()->user()->isSuperAdmin() || in_array('scholarships-delete', auth()->user()->permissions ?? [], true), 403);
        $count = Scholarship::onlyTrashed()->count();
        Scholarship::onlyTrashed()->forceDelete();
        return back()->with('success', "تم حذف {$count} منحة نهائيًا من السلة");
    }

    public function generateAllSections(Request $request)    {
        $request->validate([
            'title_ar' => 'required|string|max:255',
            'university' => 'required|string|max:255',
            'country' => 'required|string|max:100',
            'category' => 'required|string|max:50',
        ]);

        try {
            $service = new \App\Services\GroqChatServiceScholarshipPrompt();
            
            $sections = $service->generateAllSections(
                $request->title_ar,
                $request->university,
                $request->country,
                $request->category
            );

            if (isset($sections['error'])) {
                return response()->json(['success' => false, 'error' => $sections['error']], 400);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'description' => $sections['description'] ?? '',
                    'overview'   => $sections['overview'] ?? '',
                    'conditions' => $sections['conditions'] ?? '',
                    'documents'  => $sections['documents'] ?? '',
                    'features'   => $sections['features'] ?? '',
                    'application_process' => $sections['application_process'] ?? '',
                ]
            ]);
        } catch (\Exception $e) {
            Log::error('Groq generateAllSections error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => __('خطأ داخلي: ') . $e->getMessage()], 500);
        }
    }

    public function aiAutofillFromText(Request $request)
    {
        $request->validate([
            'raw_text' => 'required|string|max:20000',
        ]);

        try {
            $service = new \App\Services\GroqChatServiceScholarshipPrompt();

            $data = $service->extractFromRawText($request->raw_text);

            if (isset($data['error'])) {
                return response()->json(['success' => false, 'error' => $data['error']], 400);
            }

            return response()->json(['success' => true, 'data' => $data]);
        } catch (\Exception $e) {
            Log::error('Groq aiAutofillFromText error: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => __('خطأ داخلي: ') . $e->getMessage()], 500);
        }
    }
}