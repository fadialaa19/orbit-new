# مطابقة متطلبات Orbit — 7 أكتوبر 2026

النطاق الحالي يشمل المالية. اعتمدت قرارات المستخدم على النصوص المتعارضة: 3 MiB لملف الطالب دون ضغط، رفع الأدمن والأغلفة بصورتها الأصلية، الأوراق الرسمية حسب البند 38 دون إنشاء طلب داخلي، لا تطبيق هاتف، وإشعارات WhatsApp/SMS لاحقاً. الربط مع CRM جاهز من الإدارة دون تفعيل مزود، بناءً على جواب المستخدم.

هذه قائمة مطابقة للكود، وليست شهادة بأن إعدادات الإنتاج الخارجية تعمل. الأدلة الوظيفية مجموعة اختبارات Laravel، والواجهات تفحص بقاعدة QA منفصلة دون إدخال بيانات مالية تجريبية في قاعدة الموقع.

## ملف PDF

| البند | المطلوب | النتيجة والدليل |
| --- | --- | --- |
| 10 | محرر النصوص والروابط والعناوين | سبق تنفيذه؛ اختبارات SiteLocalization وScholarshipRichText |
| 15 | ترجمة الموقع والإدارة | سبق تنفيذه؛ SiteLocalization وUiTranslationCatalog |
| 16 | عرض الإعلانات الكامل | منفذ؛ صفحات الإعلانات وتنسيقها |
| 17 | إعدادات وتشغيل مساعد الذكاء الاصطناعي | منفذ؛ لوحة إعدادات AI وتعليماته ومعرفته وإمكانية تشغيله وتعطيله |
| 21 | حذف مرفقات طلبات XP | منفذ؛ تخزين خاص وتنزيل مصرح وحذف الملف فعلياً؛ SupportWorkflows |
| 22 | تحسين AI وشرح إعداده | منفذ؛ AdminAi وPublicAiContext ودليل AI_SETUP_AR |
| 23 | ترتيب الأرقام والإحصائيات | منفذ؛ الإحصائيات الحقيقية وLTR للأرقام |
| 24 | رفع الملفات والأغلفة | منفذ وفق قرار المستخدم: الطالب 3 MiB والأدمن الأصل دون ضغط |
| 25 | سياسات التسجيل | سبق تنفيذه حسب المستخدم |
| 31 | إرجاع المهمة مع الملف والسبب | منفذ؛ StaffTaskWorkflow |
| 32 | ملف تسليم اختياري وإلغاء خلال 5 ثوان | منفذ؛ StaffTaskWorkflow |
| 33 | صلاحيات المدراء | منفذ؛ CheckPermission وOrbitControls |
| 35 | اكتمال الملف 40/9/51 | منفذ؛ توزيع المستندات الإلزامية بالتساوي وProfileVerification |
| 36 | صفحة الموظفين والوصول للطلاب | منفذ؛ StaffStudentTaskAccess |
| 37 | الخصوصية وشروط الاستخدام | سبق تنفيذه حسب المستخدم؛ لم يُستبدل النص |
| 38 | خدمات الأوراق الرسمية | منفذ؛ الخدمة والأسعار والشحن والتحويل إلى WhatsApp دون طلب داخلي، وفق قرار المستخدم الذي يلغي الاقتراحات المتعارضة |
| 39 | إحالة مكتملة 100% وإعدادات XP | منفذ؛ OrbitControls وXpService |
| 40 | منع ضغط ملفات الطالب وحد 3 MiB | منفذ؛ رفض الحجم الزائد وحفظ الأصل |
| 41 | تحرير السياسة من الإدارة | سبق تنفيذه؛ AdminPrivacyPolicyController |
| 42 | حذف الملفات المشار إليها بالأرشيف | منفذ؛ واجهة الأرشيف وصلاحية archive-manage |
| 43 | صلاحية تحرير السياسة | سبق تنفيذه؛ سياسة الأذونات في الإدارة |
| 44 | بحث XP بمعرف الطالب | منفذ؛ OrbitControls |
| 45 | وصول موظف لطالب خلال المهمة فقط | منفذ؛ StaffStudentTaskAccess |
| 46 | اسم ناشر المنحة وصلاحية الحذف | منفذ؛ ScholarshipAdministration |
| 47 | التوثيق و10 ساعات استخدام فعلي | منفذ؛ ProfileVerification وHeartbeatSecurity |
| 48 | تغيير حالة المدير | منفذ؛ إصلاح نموذج التبديل واختبارات OrbitControls |
| 49 | القصص كل 15 ثانية والسحب | منفذ؛ واجهة الرئيسية |
| 50 | وصول مدفوع لآلية كل منحة | منفذ؛ ScholarshipProcessAccess |
| 51 | دعم المشاريع | منفذ؛ المطابقة المفصلة أدناه |
| 52-مالي | الدعم المالي والإيصالات وحملات الطلاب | منفذ؛ المطابقة المفصلة أدناه |
| 52-AI | تحرير تعليمات ومعرفة البوت | منفذ؛ AdminAiController مع سجل نسخ التعليمات |
| 53 | تطبيق الهاتف | مستبعد بقرار المستخدم؛ لا يوجد تطبيق فعلي |

## دعم المشاريع

| المرجع | المتطلب | التنفيذ والدليل |
| --- | --- | --- |
| 1 | الهدف العام | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 2 | الهوية والتصميم | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 3 | الصفحة العامة قبل الفورم | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 4 | حالة استقبال الطلبات | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 5 | Form التقديم | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 6 | Traction / إنجازات المشروع | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 7 | الدعم المطلوب | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 8 | المرفقات | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 9 | Consent | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 10 | Dashboard | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 11 | حالات الطلب | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 12 | Archive | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 13 | Project Detail Page / Drawer | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 14 | Reviewer Assignment | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 15 | Internal Notes | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 16 | Internal Tags | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 17 | Priority | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 18 | Scoring System | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 19 | Communication Log | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 20 | Follow-up / Reminders | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 21 | Duplicate Detection | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 22 | Search | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 23 | Filters | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 24 | Sorting | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 25 | Saved Views | منفذ بالكود: saved views owned by user + saveView/deleteView |
| 26 | Bulk Actions | منفذ بالكود: bulk changes with confirmation + transaction |
| 27 | Export | منفذ بالكود: CSV/XLSX export with scope and spreadsheet injection protection |
| 28 | Notifications | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 29 | Request ID | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 30 | Applicant Status Page — Optional Future Feature | منفذ بالكود: ProjectApplicantController signed private status portal |
| 31 | Admin Roles & Permissions | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 32 | Activity Log / Audit Log | منفذ بالكود: ProjectApplicationEvent + ProjectConfigurationAudit + immutable deletion audit |
| 33 | Hard Delete | منفذ بالكود: destroy: principal password/name/reason + queued DeletePrivateFiles |
| 34 | Admin Settings | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 35 | Application Rounds | منفذ بالكود: round slug/window binding + round analytics |
| 36 | Anti-Spam | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 37 | Security | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 38 | Privacy | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 39 | Performance | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 40 | Mobile Admin | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 50 | Save & Resume Across Devices | منفذ بالكود: 14-day hashed resume token + scoped browser draft |
| 51 | Kanban View | منفذ بالكود: kanban.blade + project-kanban.js + move: permissions/reason/conflict check |
| 52 | Decision Reason | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 53 | Age / SLA Indicators | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 54 | Duplicate Merge | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 55 | @Mentions in Internal Notes | منفذ بالكود: named/ID mentions limited to authorized recipients + notification/event |
| 56 | Applicant Timeline | منفذ بالكود: timeline.blade + separate detailed audit |
| 57 | Public Showcase Consent | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 58 | Referral Source | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 59 | Project Snapshot | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 60 | Supported Projects Module | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 61 | Supported Project Milestones | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |
| 62 | Support Activities | منفذ بالكود: ACTIVITY_TYPES with every listed activity |
| 63 | Outcome Tracking | منفذ بالكود: project_outcome_measurements + before/after/unit/source |
| 64 | Impact Dashboard | منفذ بالكود: latest measurement only; units/currencies kept separate |
| 65 | Final Recommended Scope | منفذ بالكود: all specified phases implemented; CRM endpoint configured later by admin |
| 66 | Final Architecture Note | منفذ بالكود: ProjectSupportController / AdminProjectSupportController / views support.projects؛ اختبارات ProjectManagementCompleteness وSupportWorkflows |

## الدعم المالي

| المرجع | المتطلب | التنفيذ والدليل |
| --- | --- | --- |
| 1 | CORE FINANCIAL FLOW | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 2 | CAMPAIGNS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 3 | CAMPAIGN SETTINGS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 4 | STUDENT CAMPAIGNS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 5 | STUDENT CAMPAIGN LIMITS | منفذ بالكود: FundCampaignGovernance + expiring audited student overrides |
| 6 | STUDENT CAMPAIGN AMENDMENTS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 7 | DONATIONS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 8 | DONATION STATUSES | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 9 | DONATION DETAILS ADMIN PAGE | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 10 | DUPLICATE DETECTION | منفذ بالكود: evidence/ref/method/sender/amount/currency/date duplicate checks |
| 11 | TWO-LEVEL APPROVAL | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 12 | PAYMENT METHODS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 13 | RECEIVING ACCOUNTS | منفذ بالكود: receiving accounts + QR + independent finance-accounts permission |
| 14 | DONORS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 15 | RECEIPTS | منفذ بالكود: immutable receipt, Orbit logo, verification QR, impact IDs, PNG/print PDF |
| 16 | RECEIPT VERIFICATION | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 17 | RECEIPT LOCKING / VERSIONING | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 18 | REFUNDS / REVERSALS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 19 | FINANCIAL LEDGER | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 20 | IMPACT MATCH | منفذ بالكود: posted allocations/disbursements + verified public impact |
| 21 | IMPACT ID | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 22 | ALLOCATIONS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 23 | PROOF OF IMPACT | منفذ بالكود: private original evidence + explicitly reviewed separate redacted public copy |
| 24 | PUBLIC TRANSPARENCY | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 25 | CAMPAIGN MILESTONES | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 26 | MATCHING DONATIONS | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 27 | OVERFLOW RULES | منفذ بالكود: FundDistribution: balanced transfer ledger entries, destination holds/goals, split refunds |
| 28 | PLEDGE MODE | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 29 | CORPORATE SPONSOR DASHBOARD | منفذ بالكود: own donor portal with pledges/matching/contributions/impact |
| 30 | STUDENT FUNDS HANDLING | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 31 | CAMPAIGN VERSION HISTORY | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 32 | FINANCIAL HOLD / FREEZE | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 33 | PRIVACY & CONSENT | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 34 | HARD DELETE POLICY | منفذ بالكود: restrict foreign keys; archive/void/reverse, no financial hard-delete endpoint |
| 35 | ADMIN SECURITY | منفذ بالكود: password/TOTP confirmation + audit on permission changes |
| 36 | IDEMPOTENCY | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 37 | BACKUP & RECOVERY | منفذ بالكود: encrypted verified DB snapshots + tested isolated restore; host file backups require operational setup |
| 38 | SYSTEM HEALTH / ALERTS | منفذ بالكود: real health indicators, backup age, duplication, missing receipt and budget/deadline alerts |
| 39 | RECONCILIATION | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 40 | CURRENCIES | منفذ بالكود: 10 currencies + fixed two-decimal integer amounts + exchange snapshot |
| 41 | NOTIFICATIONS | منفذ بالكود: in-app and queued email, including guest links and pledge reminders; WhatsApp/SMS postponed by user |
| 42 | ADMIN ROLES | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 43 | PERMISSIONS | منفذ بالكود: backend granular permission checks + migration preserves previously granted access |
| 44 | AUDIT LOG | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 45 | REPORTS | منفذ بالكود: 17 requested filters + CSV/XLSX/print PDF; print report bounded at 2000 records |
| 46 | ADMIN NAVIGATION | منفذ بالكود: navigation.blade with all listed destinations; sections grouped into management tabs |
| 47 | DATABASE / ENTITIES | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 48 | REQUIRED DESIGN WORK BEFORE CODING | منفذ بالكود: ORBIT_SUPPORT_ARCHITECTURE: ERD, state machines, permissions, invariants and contracts |
| 49 | IMPORTANT ENGINEERING RULES | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |
| 50 | UX | منفذ بالكود: FinancialSupport / FundWorkflow / FundGovernance / FundOperations / views support.finance؛ اختبارات SupportWorkflows |

## التحقق وحدود التشغيل

- مجموعة الاختبارات الكاملة، بناء Vite، وتجميع قوالب Blade ومسارات Laravel تُسجل في دليل النشر بعد آخر تشغيل.
- رُحلت قاعدة التطوير المحلية بعد أخذ نسخة مشفرة متحقق منها. تحويل ملفات الطالب ومرفقات XP القديمة يتحقق من SHA-256 قبل حذف النسخ العامة.
- البريد مهيأ في الكود عبر طابور قاعدة البيانات؛ تسليم البريد الحقيقي يحتاج SMTP وعامل الطابور على المضيف. لم تُرسل رسائل حقيقية لمستخدمين خلال اختبارات QA.
- المجدول مسؤول عن التذكيرات والنسخ اليومية. النسخة التطبيقية تشمل قاعدة البيانات؛ يجب حفظ نسخة مستقلة من تخزين الملفات ومفتاح APP_KEY خارج المضيف.
- إعداد حسابات الاستلام الحقيقية وأسعار الخدمات وتفعيل الصفحات من الإدارة يتطلب بيانات تشغيل صحيحة؛ لا تُستخدم بيانات HTML التجريبية.
- رفع GitHub لا يساوي نشر الموقع. تعليمات النشر في ORBIT_DEPLOYMENT.md.
