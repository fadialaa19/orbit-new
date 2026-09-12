@extends('layouts.app')

@section('title', __('سياسة الخصوصية وشروط الاستخدام'))

@section('content')
<section dir="{{ app()->getLocale() === 'en' ? 'ltr' : 'rtl' }}" class="bg-gradient-to-b from-orange-50/70 via-white to-white dark:from-navy-950 dark:via-navy-950 dark:to-navy-900 py-16 px-6">
    <div class="max-w-4xl mx-auto">
        <div class="text-center mb-10">
            <span class="inline-flex bg-orange-100 text-orange-700 px-4 py-2 rounded-full text-xs font-black">{{ app()->getLocale() === 'en' ? 'Last updated: September 2026' : 'آخر تحديث: سبتمبر 2026' }}</span>
            <h1 class="text-3xl sm:text-5xl font-black text-slate-900 dark:text-white mt-5">{{ __('سياسة الخصوصية وشروط الاستخدام') }}</h1>
            <p class="text-slate-500 dark:text-navy-300 mt-4 leading-8">{{ app()->getLocale() === 'en' ? 'Orbit Platform' : 'منصة أوربت (Orbit)' }}</p>
        </div>

        <article class="bg-white dark:bg-navy-800 border border-slate-100 dark:border-navy-700 rounded-[2rem] p-6 sm:p-10 shadow-sm space-y-9 text-slate-600 dark:text-navy-200 leading-8">
            @if(app()->getLocale() === 'en')
                <p>Welcome to Orbit. By registering an account, using our services, or joining our official groups and channels, you agree to the following terms and policies. Please read them carefully before using the services.</p>
                <section><h2 class="policy-title">1. Information we collect</h2><p>We may collect identity and contact data such as your name, email, phone number, and country of residence; academic and personal information; uploaded documents; backup contact details; usage records; and technical data related to your use of the platform.</p></section>
                <section><h2 class="policy-title">2. Use of data and student communication</h2><p>You authorize Orbit to use, prepare, and review the data and documents required to process selected scholarships, programs, and educational opportunities. Our administration may contact you by email, phone, or messaging applications to follow up on requests and missing information. If an urgent deadline is at risk and we cannot reach you, we may use the backup contact details in your account to help preserve the opportunity.</p></section>
                <section><h2 class="policy-title">3. Ethical conduct and communication rules</h2><p>You agree to provide accurate data, protect your login details, and communicate respectfully with the Orbit team, members, and moderators in WhatsApp groups and other channels. Abuse, insults, external advertising, personal promotion, and inciting disputes are prohibited. Orbit may remove violators from groups, suspend or close accounts, or cancel transactions and requests according to the seriousness of the violation.</p></section>
                <section><h2 class="policy-title">4. Official channels and disclaimer</h2><p>Approved channels are the official website, the WhatsApp and support numbers shown on it, and social accounts officially linked from it. Orbit is not responsible for communication or dealings with parties outside these channels or anyone claiming to represent Orbit without official proof. Sensitive data and payments are requested only through methods specified on the official website.</p></section>
                <section><h2 class="policy-title">5. Data protection</h2><p>We apply security and technical measures to protect data from unauthorized access, alteration, or disclosure. We do not sell or rent data for commercial purposes. Only the minimum necessary data may be shared with scholarship providers or educational partners when an application requires it and with the user's consent.</p></section>
                <section><h2 class="policy-title">6. User rights</h2><p>You may access and update your data, request deletion of your account and data under the applicable procedures, and contact support with privacy- or request-related questions.</p></section>
                <section><h2 class="policy-title">7. Policy changes</h2><p>We may update this policy when needed. Material changes will be communicated by email or through a prominent platform notice.</p></section>
                <section><h2 class="policy-title">8. Contact us</h2><p>For questions about this policy or the Terms of Use, contact the Orbit team through the support email or official channels listed on the website.</p></section>
            @else
                <p>مرحباً بك في منصة أوربت. بتسجيلك للحساب، أو استخدامك لخدماتنا، أو انضمامك لمجموعاتنا وقنواتنا الرسمية، فإنك تقبل الالتزام بالشروط والسياسات التالية. يرجى قراءتها بتمهل قبل استخدام الخدمات.</p>
                <section><h2 class="policy-title">1. المعلومات التي نجمعها</h2><p>قد نجمع بيانات الهوية والاتصال مثل الاسم والبريد الإلكتروني والهاتف ودولة الإقامة، والبيانات الأكاديمية والشخصية والمستندات المرفقة، ووسائل الاتصال الاحتياطية، وسجلات الاستخدام والبيانات الفنية المرتبطة باستخدام المنصة.</p></section>
                <section><h2 class="policy-title">2. استخدام البيانات والتواصل مع الطالب</h2><p>يمنح المستخدم أوربت حق استخدام وتجهيز وتدقيق البيانات والمستندات اللازمة لإتمام إجراءات المنح والبرامج والفرص التعليمية المحددة. ويحق للإدارة التواصل عبر البريد أو الهاتف أو تطبيقات المراسلة لمتابعة الطلبات واستكمال النواقص. عند تعذر الوصول في أمر عاجل ذي موعد نهائي، يمكن استخدام بيانات الاتصال الاحتياطية المدخلة في الحساب لحفظ فرصة الطالب.</p></section>
                <section><h2 class="policy-title">3. السلوك الأخلاقي وضوابط التواصل</h2><p>يتعهد المستخدم بصحة البيانات وحماية معلومات دخوله، وبالاحترام الكامل عند التواصل مع فريق أوربت أو الأعضاء والمشرفين في مجموعات واتساب وقنوات التواصل. يُحظر الإساءة والتطاول والإعلانات الخارجية والترويج الشخصي وإثارة النزاعات. ويحق للإدارة إزالة المخالف من المجموعات، أو تعليق حسابه أو إغلاقه، أو إلغاء معاملاته وطلباته بحسب جسامة المخالفة ودون مسؤولية على المنصة.</p></section>
                <section><h2 class="policy-title">4. القنوات الرسمية وإبراء الذمة</h2><p>القنوات المعتمدة هي الموقع الرسمي، وأرقام واتساب والدعم الظاهرة فيه، وحسابات التواصل المرتبطة رسميًا من واجهته. أوربت غير مسؤولة عن تواصل أو تعاملات مع جهات خارج هذه القنوات أو تدّعي تمثيلها دون إثبات رسمي. لا تطلب المنصة بيانات حساسة أو دفعات مالية إلا عبر الوسائل المحددة في الموقع الرسمي.</p></section>
                <section><h2 class="policy-title">5. حماية البيانات</h2><p>نطبق إجراءات أمنية وتقنية لحماية البيانات من الوصول أو التعديل أو الإفصاح غير المصرح به. لا نبيع أو نؤجر البيانات لأغراض تجارية، وقد نشارك الحد الضروري منها فقط مع الجهات المانحة أو الشركاء التعليميين عندما يتطلب التقديم ذلك وبموافقة المستخدم.</p></section>
                <section><h2 class="policy-title">6. حقوق المستخدم</h2><p>يحق للمستخدم الوصول إلى بياناته وتحديثها، وطلب حذف حسابه وبياناته وفق الضوابط المتبعة، والتواصل مع الدعم لأي استفسار متعلق بالخصوصية أو الطلبات.</p></section>
                <section><h2 class="policy-title">7. تعديلات السياسة</h2><p>قد نحدّث هذه السياسة عند الحاجة، وسنُشعر المستخدمين بالتحديثات الجوهرية عبر البريد الإلكتروني أو إشعار بارز على المنصة.</p></section>
                <section><h2 class="policy-title">8. التواصل معنا</h2><p>لأي استفسار متعلق بالسياسة أو شروط الاستخدام، تواصل مع فريق أوربت عبر البريد المخصص للدعم أو القنوات الرسمية المدرجة في الموقع.</p></section>
            @endif
        </article>
    </div>
</section>

<style>.policy-title{font-size:1.1rem;font-weight:900;color:#c2410c;margin-bottom:.65rem}.dark .policy-title{color:#fb923c}</style>
@endsection
