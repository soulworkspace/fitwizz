<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Onboarding\CompleteOnboarding;
use App\Actions\Plan\GenerateStarterPlan;
use App\Enums\GoalType;
use App\Enums\PaymentMethod;
use App\Enums\PlanTier;
use App\Enums\SubscriptionStatus;
use App\Models\AiChatMessage;
use App\Models\ChatMessage;
use App\Models\CoachClientLink;
use App\Models\CoachProfile;
use App\Models\CoachReview;
use App\Models\Conversation;
use App\Models\SleepLog;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\WaterIntake;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

/**
 * Complete test data (local / staging only):
 *  - Pro member with full health profile, safety screen, active plan, 14 days of water / sleep / BP,
 *    an approved CCP subscription, chat history with the coach and an AI conversation.
 *  - Approved coach with a full profile (Laghouat location + map), three linked members and reviews.
 *  - Two free members linked to the coach; one has a pending CCP transfer for the admin to approve.
 * The administrator comes from SUPER_ADMIN_* (RoleAndPermissionSeeder).
 */
class DemoSeeder extends Seeder
{
    private const ONBOARDING_ANSWERS = [
        'conditions' => [], 'symptoms' => [], 'injuries' => [],
        'recent_surgery' => false, 'doctor_advised_no_exercise' => false, 'pregnant' => false,
        'postpartum' => false, 'takes_medication' => false, 'joint_pain_worse_with_activity' => false,
    ];

    public function run(): void
    {
        $cfg = config('fitwizz.demo');

        // ------------------------------------------------------------ Members
        $member = $this->member($cfg['email'], 'Demo / تجريبي', $cfg['phone'], $cfg['password'], 28, 'male', 176, 78.5, ['dumbbell', 'band']);
        $sara = $this->member('sara@fitwizz.test', 'سارة بن علي', '0550000003', $cfg['password'], 31, 'female', 164, 62.0, []);
        $karim = $this->member('karim@fitwizz.test', 'كريم حداد', '0550000004', $cfg['password'], 24, 'male', 181, 84.0, ['dumbbell']);

        if (! $member->reminders()->exists()) {
            $member->reminders()->createMany([
                ['type' => 'water', 'time_of_day' => '10:00:00', 'days' => [1, 2, 3, 4, 5, 6, 7], 'channel' => 'in_app'],
                ['type' => 'workout', 'time_of_day' => '18:00:00', 'days' => [1, 3, 5, 6], 'channel' => 'in_app'],
            ]);
        }

        // ------------------------------------------------------------ Coach
        $coach = User::query()->updateOrCreate(
            ['email' => $cfg['coach_email']],
            [
                'name' => 'Coach Yacine / المدرّب ياسين', 'phone' => $cfg['coach_phone'], 'password' => $cfg['password'],
                'is_active' => true, 'locale' => 'ar', 'whatsapp' => '+213550000002',
                'bio' => "مدرب لياقة معتمد منذ 8 سنوات، متخصص في خسارة الوزن وبناء القوة للمبتدئين.\nCertified coach (8 years), fat loss & beginner strength.",
            ],
        );
        $coach->syncRoles(Role::findOrCreate(User::ROLE_COACH, 'web'));
        $coach->forceFill(['plan_tier' => PlanTier::Coach, 'plan_tier_expires_at' => null])->save();

        CoachProfile::forCoach($coach)->update([
            'headline' => 'مدرب لياقة وتغذية · Fitness & nutrition coach',
            'specialties' => ['خسارة الوزن', 'القوة للمبتدئين', 'Mobility', 'تغذية رياضية'],
            'certifications' => ['ISSA Certified Personal Trainer', 'شهادة مدرب لياقة — وزارة الشباب والرياضة', 'First Aid / CPR'],
            'years_experience' => 8,
            'availability' => 'السبت – الخميس، 9:00 – 21:00',
            'location' => 'Fitwizz Gym Laghouat',
            'city' => 'الأغواط',
            'address' => 'حي الوئام، شارع الاستقلال',
            'latitude' => 33.8000000,
            'longitude' => 2.8650000,
            'google_maps_url' => 'https://www.google.com/maps?q=33.8,2.865',
            'accepting_clients' => true,
            'show_contact' => true,
        ]);

        foreach ([[$member, ['plans', 'logs', 'progress', 'screening']], [$sara, ['plans', 'logs', 'progress']], [$karim, ['plans', 'progress']]] as [$client, $scopes]) {
            $link = CoachClientLink::query()->where('coach_id', $coach->id)->where('client_id', $client->id)->first() ?? new CoachClientLink();
            $link->forceFill([
                'coach_id' => $coach->id, 'client_id' => $client->id, 'scopes' => $scopes,
                'consent_granted_at' => now()->subDays(20), 'revoked_at' => null,
            ])->save();
        }

        // ------------------------------------------------------------ Reviews (rating recalculated by model events)
        foreach ([[$member, 5, 'مدرب رائع ومتابعة يومية، خسرت 4 كغ في شهر!'], [$sara, 5, 'Very professional and patient. Highly recommended.'], [$karim, 4, 'برنامج ممتاز، أتمنى حصصاً مسائية أكثر.']] as [$client, $rating, $comment]) {
            $review = CoachReview::query()->where('coach_id', $coach->id)->where('member_id', $client->id)->first() ?? new CoachReview();
            $review->forceFill(['coach_id' => $coach->id, 'member_id' => $client->id]);
            $review->fill(['rating' => $rating, 'comment' => $comment, 'is_visible' => true])->save();
        }

        // ------------------------------------------------------------ Subscriptions
        $plan = SubscriptionPlan::query()->where('slug', 'pro-quarterly')->first() ?? SubscriptionPlan::query()->first();
        if ($plan !== null) {
            if (! $member->subscriptions()->exists()) {
                $sub = new Subscription();
                $sub->forceFill([
                    'user_id' => $member->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Active,
                    'payment_method' => PaymentMethod::Ccp, 'amount' => $plan->price_dzd, 'currency' => 'DZD',
                    'payer_name' => $member->name, 'transfer_ref' => 'CCP-DEMO-0001',
                    'starts_at' => now()->subDays(10), 'ends_at' => now()->addDays($plan->duration_days - 10),
                    'reviewed_at' => now()->subDays(10),
                ])->save();
            }
            $member->forceFill(['plan_tier' => PlanTier::Premium, 'plan_tier_expires_at' => now()->addDays($plan->duration_days - 10)])->save();

            if (! $sara->subscriptions()->exists()) {
                $receipt = 'receipts/' . $sara->id . '/demo-receipt.png';
                Storage::disk('local')->put($receipt, $this->receiptPng());
                $pending = new Subscription();
                $pending->forceFill([
                    'user_id' => $sara->id, 'plan_id' => $plan->id, 'status' => SubscriptionStatus::Pending,
                    'payment_method' => PaymentMethod::BaridiMob, 'amount' => $plan->price_dzd, 'currency' => 'DZD',
                    'payer_name' => $sara->name, 'transfer_ref' => 'BM-778812', 'receipt_path' => $receipt,
                ])->save();
            }
        }

        // ------------------------------------------------------------ 14 days of biometrics for the main member
        if (! $member->waterIntakes()->exists()) {
            $goal = WaterIntake::dailyGoalFor($member->load('profile'));
            for ($d = 13; $d >= 0; $d--) {
                $day = now()->subDays($d);
                $total = $d === 0 ? 1250 : (int) ($goal * (0.6 + (($d * 37) % 50) / 100));
                foreach ([0.4, 0.35, 0.25] as $part) {
                    $member->waterIntakes()->create(['consumed_on' => $day->toDateString(), 'amount_ml' => max(50, (int) (round($total * $part / 50) * 50))]);
                }

                $sleep = new SleepLog();
                $sleep->forceFill(['user_id' => $member->id]);
                $sleep->fill([
                    'slept_on' => $day->toDateString(),
                    'hours' => [6.5, 7.25, 8.0, 5.75, 7.5, 8.25, 6.75][$d % 7],
                    'quality' => [3, 4, 5, 2, 4, 5, 3][$d % 7],
                    'recovery' => [3, 4, 4, 2, 4, 5, 3][$d % 7],
                ])->save();

                if ($d % 2 === 0) {
                    $member->bloodPressureReadings()->create([
                        'systolic' => 116 + ($d * 7) % 14, 'diastolic' => 74 + ($d * 5) % 9, 'pulse' => 64 + ($d * 3) % 12,
                        'measured_at' => $day->copy()->setTime(8, 15),
                    ]);
                }
            }
            // One elevated reading so the alert UI can be seen.
            $member->bloodPressureReadings()->create([
                'systolic' => 142, 'diastolic' => 91, 'pulse' => 82, 'note' => 'بعد القهوة', 'measured_at' => now()->subHours(2),
            ]);
        }

        // ------------------------------------------------------------ Chat history + AI conversation
        $conversation = Conversation::between($coach, $member);
        if (! $conversation->messages()->exists()) {
            $lines = [
                [$coach, 'مرحباً! راجعت سجلك هذا الأسبوع، التزامك ممتاز 👏'],
                [$member, 'شكراً كوتش! ركبتي تؤلمني قليلاً في الطعن الخلفي.'],
                [$coach, 'استبدله بـ Step-Up على درجة منخفضة هذا الأسبوع، وأخبرني بالنتيجة.'],
            ];
            foreach ($lines as $i => [$sender, $body]) {
                $m = new ChatMessage();
                $m->forceFill([
                    'conversation_id' => $conversation->id, 'sender_id' => $sender->id, 'type' => ChatMessage::TYPE_TEXT,
                    'body' => $body, 'read_at' => now(), 'created_at' => now()->subHours(5 - $i), 'updated_at' => now()->subHours(5 - $i),
                ])->save();
            }
            $conversation->forceFill(['last_message_at' => now()->subHours(3)])->save();
        }

        if (! $member->aiChatMessages()->exists()) {
            $member->aiChatMessages()->create(['role' => AiChatMessage::ROLE_USER, 'content' => 'ماذا آكل بعد التمرين؟', 'provider' => 'gemini']);
            $member->aiChatMessages()->create([
                'role' => AiChatMessage::ROLE_ASSISTANT, 'provider' => 'gemini',
                'content' => "خلال ساعتين بعد التمرين اختر وجبة تجمع **بروتيناً وكربوهيدرات**:\n\n- كسكسي بالدجاج والخضر\n- عدس مع خبز الدار وبيض مسلوق\n- لبن (رايب) مع تمر وحفنة لوز\n\nواشرب 500 مل من الماء على الأقل.",
            ]);
        }

        $this->command?->info("Member (Pro): {$cfg['email']} / {$cfg['password']} — Coach: {$cfg['coach_email']} / {$cfg['password']}");
    }

    /** Onboards a member (profile + preferences + safety screening) and builds the starter plan. */
    private function member(string $email, string $name, string $phone, string $password, int $age, string $sex, int $height, float $weight, array $equipment): User
    {
        $user = User::query()->updateOrCreate(
            ['email' => $email],
            ['name' => $name, 'phone' => $phone, 'password' => $password, 'is_active' => true, 'locale' => 'ar'],
        );
        $user->syncRoles(Role::findOrCreate(User::ROLE_MEMBER, 'web'));

        app(CompleteOnboarding::class)->execute(
            $user,
            [
                'birth_date' => now()->subYears($age)->toDateString(),
                'sex' => $sex,
                'height_cm' => $height,
                'weight_kg' => $weight,
                'activity_level' => 'light',
                'experience_level' => 'beginner',
                'training_location' => 'home',
                'equipment' => $equipment,
                'timezone' => 'Africa/Algiers',
            ],
            GoalType::GeneralFitness,
            [
                'diet_type' => 'omnivore', 'allergies' => [], 'avoided_foods' => [],
                'training_days' => [1, 3, 5, 6], 'session_minutes' => 45, 'budget' => 'medium',
            ],
            self::ONBOARDING_ANSWERS,
        );

        if (! $user->workoutPlans()->exists()) {
            app(GenerateStarterPlan::class)->execute($user->fresh());
        }

        return $user->fresh();
    }

    /** Small generated "receipt" image so the admin can test the approval flow. */
    private function receiptPng(): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        }

        $img = imagecreatetruecolor(420, 260);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255));
        $ink = imagecolorallocate($img, 20, 30, 40);
        imagerectangle($img, 5, 5, 414, 254, $ink);
        foreach (['ALGERIE POSTE - BaridiMob', 'Transfer receipt (DEMO)', 'Ref: BM-778812', 'Amount: 4000 DZD', 'To: FITWIZZ'] as $i => $line) {
            imagestring($img, 5, 24, 30 + $i * 40, $line, $ink);
        }
        ob_start();
        imagepng($img);
        imagedestroy($img);

        return (string) ob_get_clean();
    }
}
