<?php

namespace Database\Seeders;

use App\Enums\Language;
use App\Models\Part2Prompt;
use App\Models\Participant;
use App\Models\StaffMember;
use App\Models\Stage;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local demo data only. Admins sign in with Google (see ADMIN_EMAILS).
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (User::adminEmails() as $email) {
            User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => strstr($email, '@', true) ?: $email,
                    'password' => null,
                    'email_verified_at' => now(),
                ],
            );
        }

        $pairs = [
            [
                'en' => 'Describe a moment when you felt you truly belonged somewhere.',
                'en_d' => 'Who was there? What made it feel that way?',
                'he' => 'ספרו על רגע שבו הרגשתם שייכות אמיתית.',
                'he_d' => 'מי היה שם? מה גרם לתחושה הזאת?',
            ],
            [
                'en' => 'What is one thing you would change about how your school teaches languages?',
                'en_d' => 'Think about class time, materials, or how students practice.',
                'he' => 'מה הייתם משנים בדרך שבה מלמדים אנגלית?',
                'he_d' => 'חשבו על שיעורים, חומרים או תרגול.',
            ],
            [
                'en' => 'Write about a person who changed the way you think.',
                'en_d' => 'What did they say or do? How are you different now?',
                'he' => 'כתבו על אדם ששינה את הדרך שבה אתם חושבים.',
                'he_d' => 'מה הוא או היא אמרו או עשו? איך אתם אחרים היום?',
            ],
            [
                'en' => 'What does a good teacher do that others do not?',
                'en_d' => 'Give a concrete example from your experience.',
                'he' => 'מה עושה מורה טוב שאחרים לא עושים?',
                'he_d' => 'תנו דוגמה קונקרטית מהניסיון שלכם.',
            ],
            [
                'en' => 'Describe a place that feels like home to you.',
                'en_d' => 'Use sensory details: sights, sounds, smells.',
                'he' => 'תארו מקום שמרגיש לכם כמו בית.',
                'he_d' => 'השתמשו בפרטים חושיים: מראות, קולות, ריחות.',
            ],
        ];

        foreach ([
            ['en' => 'Warm-up', 'he' => 'חימום'],
            ['en' => 'Memories', 'he' => 'זיכרונות'],
            ['en' => 'Looking ahead', 'he' => 'מבט קדימה'],
        ] as $titles) {
            $stage = Stage::create([
                'title_en' => $titles['en'],
                'title_he' => $titles['he'],
            ]);
            foreach ($pairs as $pair) {
                $stage->prompts()->create([
                    'body_en' => "({$titles['en']}) ".$pair['en'],
                    'details_en' => $pair['en_d'],
                    'body_he' => "({$titles['he']}) ".$pair['he'],
                    'details_he' => $pair['he_d'],
                    'language' => Language::English,
                ]);
            }
        }

        foreach ([
            'Test Participant' => 'test.participant@talmaisrael.com',
            'Noa Levi' => 'noa.levi@talmaisrael.com',
            'Sam Cohen' => 'sam.cohen@talmaisrael.com',
        ] as $name => $email) {
            Participant::create(['name' => $name, 'email' => $email]);
        }

        foreach ([
            'Adi Daniel',
            'Ariella Gentin',
            'Daniel Soloway',
            'Debra Emanuel',
            'Diane Eisenberg',
            'Etelle Kalaora-Shulberg',
            'Ido Dvir',
            'Ido Mahatzri',
            'Jenna Barricklo',
            'Leila Kurman',
            'Maayan Vidal',
            'Margarita Robinov',
            'Meital Mor',
            'Miri Meslati',
            'Olga Rivkin',
            'Shay Cherpanov',
            'Stacey Aruch',
            "T'helah Ben-Dan",
            'Tasha Ackerman',
            'Tom Oriya Cohen',
            'Yuval Kelman',
        ] as $name) {
            StaffMember::create(['name' => $name]);
        }

        foreach ([
            [
                'en' => '[Part 2 · Page 1 placeholder] What challenge is your group taking on together?',
                'en_d' => 'Replace this prompt in Admin → Part 2 prompts. Describe the problem in plain language.',
                'he' => '[חלק 2 · עמוד 1] איזה אתגר הקבוצה שלכם לוקחת על עצמה?',
                'he_d' => 'החליפו את הטקסט בממשק הניהול. תארו את הבעיה בשפה פשוטה.',
            ],
            [
                'en' => '[Part 2 · Page 2 placeholder] What would success look like for the people you serve?',
                'en_d' => 'Replace this prompt in Admin → Part 2 prompts. Be concrete about outcomes.',
                'he' => '[חלק 2 · עמוד 2] איך נראה הצלחה עבור האנשים שאתם משרתים?',
                'he_d' => 'החליפו את הטקסט בממשק הניהול. היו קונקרטיים לגבי התוצאות.',
            ],
            [
                'en' => '[Part 2 · Page 3 placeholder] What will you try first in the next 30 days?',
                'en_d' => 'Replace this prompt in Admin → Part 2 prompts. Name owners and first steps.',
                'he' => '[חלק 2 · עמוד 3] מה תנסו קודם ב־30 הימים הקרובים?',
                'he_d' => 'החליפו את הטקסט בממשק הניהול. ציינו אחראים וצעד ראשון.',
            ],
        ] as $prompt) {
            Part2Prompt::create([
                'body_en' => $prompt['en'],
                'details_en' => $prompt['en_d'],
                'body_he' => $prompt['he'],
                'details_he' => $prompt['he_d'],
                'language' => Language::English,
            ]);
        }
    }
}
