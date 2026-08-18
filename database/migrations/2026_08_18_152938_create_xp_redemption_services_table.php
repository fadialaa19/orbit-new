<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xp_redemption_services', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->unsignedInteger('xp_cost');
            $table->string('icon', 10)->default('🎁');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // الخدمات الافتراضية الأربعة المطلوبة - الأدمن يقدر يعدل الأسعار
        // والنصوص لاحقاً من صفحة الإدارة، هاي مجرد بيانات بداية.
        DB::table('xp_redemption_services')->insert([
            [
                'key' => 'free_scholarship_application',
                'name' => 'تقديم مجاني على منحة',
                'description' => 'فريقنا يتقدم نيابة عنك على المنحة اللي تختارها من البداية للنهاية.',
                'xp_cost' => 1000,
                'icon' => '🎓',
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'cv_writing',
                'name' => 'كتابة سيرة ذاتية احترافية',
                'description' => 'يكتبلك فريقنا سيرة ذاتية (CV) احترافية مصممة خصيصاً حسب بياناتك.',
                'xp_cost' => 600,
                'icon' => '📄',
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'motivation_letter',
                'name' => 'خطاب نية (Motivation Letter)',
                'description' => 'يكتبلك فريقنا خطاب نية مخصص يعبر عن قصتك وأهدافك.',
                'xp_cost' => 500,
                'icon' => '✍️',
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'key' => 'recommendation_letter',
                'name' => 'خطاب توصية (Recommendation Letter)',
                'description' => 'يساعدك فريقنا بصياغة خطاب توصية احترافي جاهز للتقديم.',
                'xp_cost' => 500,
                'icon' => '📝',
                'is_active' => true,
                'sort_order' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('xp_redemption_services');
    }
};
