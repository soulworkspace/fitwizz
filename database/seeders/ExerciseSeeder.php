<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Starter library: every pattern has a bodyweight/beginner option so home users always get a plan. */
final class ExerciseSeeder extends Seeder
{
    // slug, name_en, name_ar, pattern, primary, equipment, level, low_impact, compound, contraindications, sets, reps_min, reps_max, duration_sec, rest_sec, cue_en, cue_ar
    private const ROWS = [
        // Squat
        ['bodyweight-squat', 'Bodyweight Squat', 'قرفصاء بوزن الجسم', 'squat', ['quads', 'glutes'], [], 'beginner', true, true, ['knee'], 3, 10, 15, null, 60, 'Sit back, knees track over toes', 'ادفع الورك للخلف والركبتان باتجاه أصابع القدم'],
        ['box-squat', 'Box Squat to Chair', 'قرفصاء على كرسي', 'squat', ['quads', 'glutes'], [], 'beginner', true, true, [], 3, 8, 12, null, 60, 'Touch the seat lightly, stand tall', 'المس الكرسي بخفة ثم انهض مستقيماً'],
        ['goblet-squat', 'Goblet Squat', 'قرفصاء الكأس', 'squat', ['quads', 'glutes'], ['dumbbell'], 'beginner', true, true, ['knee'], 3, 8, 12, null, 90, 'Elbows inside knees, chest up', 'المرفقان داخل الركبتين والصدر مرفوع'],
        ['leg-press', 'Leg Press', 'ضغط الأرجل', 'squat', ['quads', 'glutes'], ['machine'], 'beginner', true, true, ['knee'], 3, 8, 12, null, 90, 'Lower back stays on the pad', 'أبقِ أسفل الظهر ملتصقاً بالمقعد'],
        ['barbell-back-squat', 'Barbell Back Squat', 'قرفصاء خلفي بالبار', 'squat', ['quads', 'glutes'], ['barbell'], 'intermediate', true, true, ['knee', 'lower_back', 'heavy_axial_load'], 3, 5, 8, null, 150, 'Brace, then sit between the hips', 'شدّ البطن ثم انزل بين الوركين'],
        // Hinge
        ['glute-bridge', 'Glute Bridge', 'جسر الألوية', 'hinge', ['glutes', 'hamstrings'], [], 'beginner', true, true, ['supine'], 3, 12, 15, null, 45, 'Squeeze glutes at the top', 'اعصر عضلات الألوية في الأعلى'],
        ['hip-hinge-good-morning', 'Bodyweight Good Morning', 'انحناء الورك بوزن الجسم', 'hinge', ['hamstrings', 'glutes'], [], 'beginner', true, true, [], 3, 12, 15, null, 45, 'Hips back, flat back', 'الورك للخلف والظهر مستقيم'],
        ['dumbbell-rdl', 'Dumbbell Romanian Deadlift', 'رفعة رومانية بالدمبل', 'hinge', ['hamstrings', 'glutes'], ['dumbbell'], 'beginner', true, true, ['lower_back'], 3, 8, 12, null, 90, 'Weights slide along thighs', 'الأثقال تنزلق قرب الفخذين'],
        ['barbell-deadlift', 'Barbell Deadlift', 'الرفعة المميتة بالبار', 'hinge', ['hamstrings', 'glutes', 'back'], ['barbell'], 'intermediate', true, true, ['lower_back', 'heavy_axial_load'], 3, 4, 6, null, 180, 'Push the floor away, bar close', 'ادفع الأرض والبار قريب من الجسم'],
        // Lunge
        ['reverse-lunge', 'Reverse Lunge', 'طعن خلفي', 'lunge', ['quads', 'glutes'], [], 'beginner', true, true, ['knee'], 3, 8, 12, null, 60, 'Step back, front knee stable', 'خطوة للخلف والركبة الأمامية ثابتة'],
        ['step-up', 'Step-Up', 'صعود الدرجة', 'lunge', ['quads', 'glutes'], ['bench'], 'beginner', true, true, ['knee'], 3, 8, 12, null, 60, 'Drive through the whole foot', 'ادفع بكامل القدم'],
        ['split-squat-dumbbell', 'Dumbbell Split Squat', 'قرفصاء منفصل بالدمبل', 'lunge', ['quads', 'glutes'], ['dumbbell'], 'intermediate', true, true, ['knee'], 3, 8, 12, null, 75, 'Torso tall, back knee down', 'الجذع مستقيم والركبة الخلفية للأسفل'],
        // Horizontal push
        ['incline-push-up', 'Incline Push-Up', 'ضغط مائل', 'horizontal_push', ['chest', 'triceps'], [], 'beginner', true, true, ['wrist'], 3, 8, 12, null, 60, 'Body in one line', 'الجسم في خط مستقيم'],
        ['push-up', 'Push-Up', 'ضغط', 'horizontal_push', ['chest', 'triceps'], [], 'intermediate', true, true, ['wrist', 'shoulder'], 3, 8, 15, null, 60, 'Elbows ~45° from body', 'المرفقان بزاوية ٤٥ تقريباً'],
        ['dumbbell-bench-press', 'Dumbbell Bench Press', 'ضغط الصدر بالدمبل', 'horizontal_push', ['chest', 'triceps'], ['dumbbell', 'bench'], 'beginner', true, true, ['shoulder', 'supine'], 3, 8, 12, null, 90, 'Shoulder blades pinned', 'لوحا الكتف مثبتان'],
        ['band-chest-press', 'Band Chest Press', 'ضغط الصدر بالمطاط', 'horizontal_push', ['chest', 'triceps'], ['band'], 'beginner', true, true, [], 3, 10, 15, null, 60, 'Press forward, ribs down', 'ادفع للأمام والأضلاع للأسفل'],
        ['barbell-bench-press', 'Barbell Bench Press', 'ضغط الصدر بالبار', 'horizontal_push', ['chest', 'triceps'], ['barbell', 'bench'], 'intermediate', true, true, ['shoulder', 'supine'], 3, 5, 8, null, 150, 'Feet planted, bar to lower chest', 'القدمان ثابتتان والبار لأسفل الصدر'],
        // Vertical push
        ['dumbbell-shoulder-press', 'Seated Dumbbell Shoulder Press', 'ضغط الكتف بالدمبل جالساً', 'vertical_push', ['shoulders', 'triceps'], ['dumbbell'], 'beginner', true, true, ['shoulder'], 3, 8, 12, null, 90, 'Ribs down, press overhead', 'الأضلاع للأسفل وادفع للأعلى'],
        ['band-overhead-press', 'Band Overhead Press', 'ضغط علوي بالمطاط', 'vertical_push', ['shoulders'], ['band'], 'beginner', true, true, ['shoulder'], 3, 10, 15, null, 60, 'Smooth press, no back arch', 'ضغط سلس دون تقوس الظهر'],
        ['pike-push-up', 'Pike Push-Up', 'ضغط الهرم', 'vertical_push', ['shoulders', 'triceps'], [], 'intermediate', true, true, ['shoulder', 'wrist'], 3, 6, 10, null, 75, 'Head toward the floor between hands', 'الرأس نحو الأرض بين اليدين'],
        ['wall-slide', 'Wall Slide', 'انزلاق على الحائط', 'vertical_push', ['shoulders', 'upper_back'], [], 'beginner', true, false, [], 2, 10, 12, null, 45, 'Forearms stay on the wall', 'الساعدان ملتصقان بالحائط'],
        // Horizontal pull
        ['dumbbell-row', 'One-Arm Dumbbell Row', 'تجديف بالدمبل بذراع واحدة', 'horizontal_pull', ['lats', 'upper_back'], ['dumbbell'], 'beginner', true, true, [], 3, 8, 12, null, 75, 'Elbow to hip', 'المرفق نحو الورك'],
        ['band-row', 'Band Row', 'تجديف بالمطاط', 'horizontal_pull', ['upper_back', 'lats'], ['band'], 'beginner', true, true, [], 3, 10, 15, null, 60, 'Squeeze shoulder blades', 'اضغط لوحي الكتف'],
        ['prone-y-raise', 'Prone Y Raise', 'رفع Y منبطحاً', 'horizontal_pull', ['upper_back'], [], 'beginner', true, false, [], 3, 10, 15, null, 45, 'Thumbs up, lift from upper back', 'الإبهام للأعلى والرفع من أعلى الظهر'],
        ['seated-cable-row', 'Seated Cable Row', 'تجديف بالكابل جالساً', 'horizontal_pull', ['lats', 'upper_back'], ['cable'], 'beginner', true, true, [], 3, 10, 12, null, 75, 'Chest tall, pull to navel', 'الصدر مرفوع واسحب نحو السرة'],
        // Vertical pull
        ['lat-pulldown', 'Lat Pulldown', 'سحب علوي', 'vertical_pull', ['lats', 'biceps'], ['cable'], 'beginner', true, true, [], 3, 8, 12, null, 75, 'Bar to upper chest', 'البار نحو أعلى الصدر'],
        ['band-lat-pulldown', 'Band Lat Pulldown', 'سحب علوي بالمطاط', 'vertical_pull', ['lats'], ['band'], 'beginner', true, true, [], 3, 12, 15, null, 60, 'Pull elbows down to ribs', 'اسحب المرفقين نحو الأضلاع'],
        ['towel-pulldown', 'Isometric Towel Pulldown', 'سحب ثابت بالمنشفة', 'vertical_pull', ['lats'], [], 'beginner', true, false, [], 3, null, null, 20, 45, 'Pull the towel apart overhead', 'اسحب المنشفة للخارج فوق الرأس'],
        ['pull-up', 'Pull-Up', 'العقلة', 'vertical_pull', ['lats', 'biceps'], ['pullup_bar'], 'advanced', true, true, ['shoulder'], 3, 4, 8, null, 120, 'Full hang to chin over bar', 'من التعلق الكامل حتى الذقن فوق البار'],
        // Core
        ['plank', 'Plank', 'البلانك', 'core_anti_extension', ['core'], [], 'beginner', true, false, [], 3, null, null, 30, 45, 'Squeeze glutes, ribs down', 'اعصر الألوية والأضلاع للأسفل'],
        ['dead-bug', 'Dead Bug', 'الحشرة الميتة', 'core_anti_extension', ['core'], [], 'beginner', true, false, ['supine'], 3, 8, 12, null, 45, 'Low back stays down', 'أسفل الظهر ملتصق بالأرض'],
        ['bird-dog', 'Bird Dog', 'الطائر والكلب', 'core_anti_extension', ['core', 'glutes'], [], 'beginner', true, false, [], 3, 8, 12, null, 45, 'Reach long, hips level', 'امتد طويلاً والوركان مستويان'],
        ['side-plank', 'Side Plank', 'بلانك جانبي', 'core_rotation', ['obliques'], [], 'beginner', true, false, ['shoulder'], 3, null, null, 20, 45, 'Hips high, straight line', 'الورك مرتفع وخط مستقيم'],
        ['pallof-press', 'Pallof Press', 'ضغط بالوف', 'core_rotation', ['obliques', 'core'], ['band'], 'beginner', true, false, [], 3, 10, 12, null, 45, 'Resist the rotation', 'قاوم الدوران'],
        ['standing-anti-rotation', 'Standing Torso Brace March', 'مشي ثابت مع شد الجذع', 'core_rotation', ['core'], [], 'beginner', true, false, [], 3, null, null, 30, 45, 'Slow march, torso still', 'مشي بطيء والجذع ثابت'],
        // Carry
        ['farmer-carry', 'Farmer Carry', 'حمل المزارع', 'carry', ['grip', 'core', 'traps'], ['dumbbell'], 'beginner', true, true, [], 3, null, null, 30, 60, 'Tall posture, short steps', 'قامة مستقيمة وخطوات قصيرة'],
        ['suitcase-carry', 'Suitcase Carry', 'حمل الحقيبة', 'carry', ['obliques', 'grip'], ['kettlebell'], 'beginner', true, true, [], 3, null, null, 30, 60, 'Do not lean toward the weight', 'لا تمِل نحو الثقل'],
        // Mobility (warm-up)
        ['cat-cow', 'Cat-Cow', 'القط والبقرة', 'mobility', ['spine'], [], 'beginner', true, false, [], 1, 8, 10, null, null, 'Move slowly with breath', 'تحرك ببطء مع التنفس'],
        ['worlds-greatest-stretch', "World's Greatest Stretch", 'أفضل تمدد في العالم', 'mobility', ['hips', 'thoracic'], [], 'beginner', true, false, ['knee'], 1, 5, 6, null, null, 'Rotate toward the front knee', 'دوّر نحو الركبة الأمامية'],
        ['leg-swings', 'Leg Swings', 'أرجحة الساقين', 'mobility', ['hips'], [], 'beginner', true, false, [], 1, 10, 12, null, null, 'Hold support, controlled swing', 'استند وأرجح بتحكم'],
        ['arm-circles', 'Arm Circles', 'دوائر الذراعين', 'mobility', ['shoulders'], [], 'beginner', true, false, [], 1, 10, 15, null, null, 'Small to large circles', 'من دوائر صغيرة إلى كبيرة'],
        ['thoracic-rotation', 'Quadruped Thoracic Rotation', 'تدوير الصدر على أربع', 'mobility', ['thoracic'], [], 'beginner', true, false, [], 1, 8, 10, null, null, 'Follow the elbow with your eyes', 'تابع المرفق بعينيك'],
        // Stretch (cool-down)
        ['hip-flexor-stretch', 'Half-Kneeling Hip Flexor Stretch', 'تمدد عضلات الورك الأمامية', 'stretch', ['hip_flexors'], [], 'beginner', true, false, ['knee'], 1, null, null, 30, null, 'Tuck pelvis, gentle lean', 'اسحب الحوض وامِل بلطف'],
        ['hamstring-stretch', 'Standing Hamstring Stretch', 'تمدد الخلفية واقفاً', 'stretch', ['hamstrings'], [], 'beginner', true, false, [], 1, null, null, 30, null, 'Hinge, no bouncing', 'انحنِ دون ارتداد'],
        ['childs-pose', "Child's Pose", 'وضعية الطفل', 'stretch', ['back', 'hips'], [], 'beginner', true, false, ['knee'], 1, null, null, 45, null, 'Breathe into the back', 'تنفّس نحو الظهر'],
        ['doorway-chest-stretch', 'Doorway Chest Stretch', 'تمدد الصدر على الباب', 'stretch', ['chest', 'shoulders'], [], 'beginner', true, false, [], 1, null, null, 30, null, 'Gentle, no pain', 'بلطف ودون ألم'],
        ['calf-stretch', 'Wall Calf Stretch', 'تمدد السمانة على الحائط', 'stretch', ['calves'], [], 'beginner', true, false, [], 1, null, null, 30, null, 'Heel down, knee straight', 'الكعب على الأرض والركبة مستقيمة'],
        // Cardio (steady)
        ['march-in-place', 'March in Place', 'المشي في المكان', 'cardio', ['full_body'], [], 'beginner', true, false, [], 1, null, null, 300, null, 'Arms swing, easy pace', 'أرجح الذراعين بوتيرة سهلة'],
        ['brisk-walk', 'Brisk Walk', 'المشي السريع', 'cardio', ['full_body'], [], 'beginner', true, false, [], 1, null, null, 1800, null, 'You can talk, not sing', 'تستطيع الكلام لا الغناء'],
        ['stationary-bike', 'Stationary Bike', 'الدراجة الثابتة', 'cardio', ['legs'], ['bike'], 'beginner', true, false, [], 1, null, null, 1800, null, 'Steady cadence, light resistance', 'إيقاع ثابت ومقاومة خفيفة'],
        ['incline-treadmill-walk', 'Incline Treadmill Walk', 'المشي المائل على السير', 'cardio', ['legs'], ['treadmill'], 'beginner', true, false, [], 1, null, null, 1800, null, 'Do not hold the rails', 'لا تمسك المقابض'],
        ['easy-jog', 'Easy Jog', 'هرولة خفيفة', 'cardio', ['legs'], [], 'intermediate', false, false, ['high_impact', 'knee', 'ankle'], 1, null, null, 1800, null, 'Conversational pace', 'وتيرة تسمح بالحديث'],
        // Intervals
        ['bike-intervals', 'Bike Intervals (30s hard / 90s easy)', 'فترات على الدراجة', 'intervals', ['legs'], ['bike'], 'intermediate', true, false, ['max_effort'], 1, null, null, 1200, null, 'Hard but controlled', 'قوي لكن متحكم به'],
        ['walk-run-intervals', 'Walk-Run Intervals', 'فترات مشي وجري', 'intervals', ['legs'], [], 'intermediate', false, false, ['high_impact', 'knee', 'ankle', 'max_effort'], 1, null, null, 1200, null, 'Run 1 min, walk 2 min', 'اجرِ دقيقة وامشِ دقيقتين'],
        ['brisk-walk-surges', 'Brisk Walk Surges', 'تسارعات المشي', 'intervals', ['legs'], [], 'intermediate', true, false, [], 1, null, null, 1200, null, '1 min fast, 2 min easy', 'دقيقة سريعة ودقيقتان سهلتان'],
    ];

    public function run(): void
    {
        $now = now();
        $rows = array_map(static fn (array $r): array => [
            'slug' => $r[0],
            'name_en' => $r[1],
            'name_ar' => $r[2],
            'pattern' => $r[3],
            'primary_muscles' => json_encode($r[4]),
            'secondary_muscles' => '[]',
            'equipment' => json_encode($r[5]),
            'level' => $r[6],
            'is_low_impact' => $r[7],
            'is_compound' => $r[8],
            'contraindications' => json_encode($r[9]),
            'default_sets' => $r[10],
            'reps_min' => $r[11],
            'reps_max' => $r[12],
            'duration_sec' => $r[13],
            'rest_sec' => $r[14] ?? 0,
            'cues' => json_encode(['en' => [$r[15]], 'ar' => [$r[16]]], JSON_UNESCAPED_UNICODE),
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ], self::ROWS);

        DB::transaction(static fn () => Exercise::query()->upsert(
            $rows,
            ['slug'],
            array_diff(array_keys($rows[0]), ['slug', 'created_at']),
        ));
    }
}
