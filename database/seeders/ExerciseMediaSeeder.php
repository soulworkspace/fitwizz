<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Exercise;
use Illuminate\Database\Seeder;

/**
 * Bilingual step-by-step instructions, common mistakes and difficulty for the core starter moves.
 * Videos and muscle images are added by the admin from Filament (Exercises → edit → visual media).
 */
final class ExerciseMediaSeeder extends Seeder
{
    private const DATA = [
        'bodyweight-squat' => [1,
            "قف والقدمان بعرض الكتفين وأصابع القدم للخارج قليلاً.\nادفع الورك للخلف واثنِ الركبتين كأنك تجلس على كرسي.\nانزل حتى يصبح الفخذ موازياً للأرض أو أقل قليلاً مع إبقاء الصدر مرفوعاً.\nادفع الأرض بكامل القدم لتعود للوقوف.",
            "Stand feet shoulder-width, toes slightly out.\nPush hips back and bend knees as if sitting on a chair.\nLower until thighs are about parallel, chest up.\nDrive through the whole foot to stand.",
            "انهيار الركبتين للداخل\nرفع الكعبين عن الأرض\nتقوس أسفل الظهر",
            "Knees caving inward\nHeels lifting off the floor\nRounding the lower back"],
        'glute-bridge' => [1,
            "استلقِ على ظهرك والركبتان مثنيتان والقدمان على الأرض.\nشدّ البطن ثم ارفع الورك حتى يصبح الجسم خطاً من الكتفين إلى الركبتين.\nاعصر الألوية ثانية في الأعلى ثم انزل ببطء.",
            "Lie on your back, knees bent, feet flat.\nBrace your core and lift hips until shoulders, hips and knees line up.\nSqueeze glutes for a second, lower slowly.",
            "تقويس الظهر بدل استعمال الألوية\nدفع الأرض بأصابع القدم",
            "Arching the lower back instead of using glutes\nPushing through the toes"],
        'incline-push-up' => [1,
            "ضع يديك على طاولة أو مقعد ثابت بعرض أكبر قليلاً من الكتفين.\nاجعل الجسم خطاً مستقيماً من الرأس إلى الكعبين.\nانزل بالصدر نحو الحافة والمرفقان بزاوية 45° تقريباً ثم ادفع للأعلى.",
            "Hands on a sturdy bench, slightly wider than shoulders.\nKeep a straight line from head to heels.\nLower chest to the edge, elbows ~45°, press back up.",
            "ترهّل الورك\nفتح المرفقين بزاوية 90°\nمدّ الرأس للأمام",
            "Sagging hips\nFlaring elbows to 90°\nPoking the head forward"],
        'reverse-lunge' => [2,
            "قف مستقيماً ثم خذ خطوة واسعة للخلف.\nانزل حتى تقترب الركبة الخلفية من الأرض والأمامية فوق الكاحل.\nادفع بالقدم الأمامية للعودة.",
            "Stand tall, take a long step back.\nLower until the back knee nearly touches the floor, front knee over the ankle.\nPush through the front foot to return.",
            "خطوة قصيرة جداً\nميل الجذع للأمام\nانهيار الركبة الأمامية للداخل",
            "Step too short\nLeaning the torso forward\nFront knee caving in"],
        'goblet-squat' => [2,
            "أمسك الدمبل عمودياً أمام الصدر.\nانزل في قرفصاء والمرفقان بين الركبتين.\nأبقِ الصدر مرفوعاً وادفع للأعلى.",
            "Hold a dumbbell vertically at your chest.\nSquat down with elbows between the knees.\nKeep the chest up and stand.",
            "سقوط الصدر للأمام\nإبعاد الدمبل عن الجسم",
            "Chest dropping forward\nHolding the weight away from the body"],
        'dumbbell-rdl' => [3,
            "قف والدمبل أمام الفخذين والركبتان منثنيتان قليلاً.\nادفع الورك للخلف مع ظهر مستقيم والأثقال قريبة من الساقين.\nانزل حتى تشعر بشدّ في الخلفية ثم عد بدفع الورك للأمام.",
            "Stand with dumbbells in front of thighs, soft knees.\nPush hips back with a flat back, weights close to the legs.\nLower until hamstrings stretch, then drive hips forward.",
            "تقوس الظهر\nثني الركبتين كثيراً كأنها قرفصاء\nإبعاد الأثقال عن الساقين",
            "Rounding the back\nBending the knees into a squat\nLetting the weights drift forward"],
        'band-chest-press' => [1,
            "ثبّت المطاط خلفك على مستوى الصدر.\nادفع للأمام حتى تمتد الذراعان مع شدّ البطن.\nعد ببطء مع التحكم.",
            "Anchor the band behind you at chest height.\nPress forward until arms are straight, core braced.\nReturn slowly under control.",
            "تقوس الظهر\nترك المطاط يرجع بسرعة",
            "Arching the back\nLetting the band snap back"],
        'dumbbell-shoulder-press' => [2,
            "اجلس مستقيماً والدمبل بمستوى الكتفين.\nادفع للأعلى حتى تمتد الذراعان دون قفل المرفقين.\nانزل ببطء إلى مستوى الأذنين.",
            "Sit tall with dumbbells at shoulder height.\nPress overhead until arms are straight, without locking elbows.\nLower slowly to ear level.",
            "تقوس أسفل الظهر\nضرب الدمبلين ببعضهما في الأعلى",
            "Arching the lower back\nBanging the dumbbells together at the top"],
    ];

    public function run(): void
    {
        foreach (self::DATA as $slug => [$difficulty, $ar, $en, $mistakesAr, $mistakesEn]) {
            Exercise::query()->where('slug', $slug)->update([
                'difficulty' => $difficulty,
                'instructions_ar' => $ar,
                'instructions_en' => $en,
                'common_mistakes_ar' => $mistakesAr,
                'common_mistakes_en' => $mistakesEn,
            ]);
        }
    }
}
