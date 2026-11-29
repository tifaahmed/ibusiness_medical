<?php

/*
 * Loyalty points. The numbers live HERE and nowhere else: the apps only relay what
 * a member did (an answer was right or wrong) and the backend decides the points.
 * The app shows the same figures while offline (`QUIZ_POINTS` in its utils/quizStore.ts) and
 * must be updated together with this file.
 */
return [
    'quiz' => [
        /*
         * A right answer pays by SPEED: `speed_tiers` lists "answered within this many seconds => points", fastest first
         * (the question's clock is 20 s). Slower than the last tier, or no time sent, pays the last tier. `points_right` is
         * the top figure (what a fast answer pays) and is kept for clients that show one number.
         * A wrong answer or a missed clock costs the admin setting `loyalty_points_wrong` (default 0). The app mirrors the tiers (`QUIZ_SPEED_TIERS` in utils/quizStore.ts).
         */
        'speed_tiers' => [5 => 100, 10 => 75, 15 => 50, 20 => 25],
        'points_right' => (int) env('LOYALTY_QUIZ_POINTS_RIGHT', 100),
        'points_wrong' => (int) env('LOYALTY_QUIZ_POINTS_WRONG', 0), // old fallback, no longer read: the admin setting loyalty_points_wrong decides
        /* One request carries what a phone collected while offline; more than this is a client gone wrong. */
        'max_answers_per_request' => 100,
        /*
         * How many plays of one section a member gets per day (the app's day ends at midnight, app timezone here). Points
         * of a play beyond that are not booked. The app mirrors this number (`PLAYS_PER_DAY` in utils/quizLimit.ts).
         */
        /* Only the fallback and the first value of the admin setting `loyalty_quiz_plays_per_day` (/admin/setting), which decides. */
        'plays_per_day' => (int) env('LOYALTY_QUIZ_PLAYS_PER_DAY', 1),
        /* The quiz sections (a `quiz` key sent with each answer). Each starts with the badges below. */
        'sections' => ['mcq:football', 'mcq:fawazeer', 'mcq:general', 'mcq:history', 'mcq:cinema'],
        /*
         * Three kinds of badge with five levels each (15 per section) are the starting set. Only a SEED: the migration copies these into `quiz_badge_definitions`, and from
         * then on the admin edits them at /admin/loyalty (title, icon, threshold, reward points, on/off).
         * Format: kind => [threshold => reward loyalty points]. `solved` = right answers in total, `streak` = the longest
         * run of right answers in a row (a wrong answer or a missed clock breaks it), `stage` = the stage reached (a stage
         * is one full pass over the section's questions; the app sends the stage the player is in AFTER each answer).
         */
        'badges' => [
            'solved' => [10 => 10, 50 => 50, 100 => 100, 500 => 300, 1000 => 600],
            'streak' => [5 => 10, 10 => 20, 20 => 40, 30 => 60, 50 => 120],
            'stage' => [2 => 50, 3 => 100, 4 => 150, 5 => 250, 10 => 500],
            /* More ideas: plays finished, plays with every answer right, right answers within 5 s, different days played. */
            'plays' => [1 => 10, 5 => 30, 20 => 80, 50 => 200, 100 => 400],
            'perfect' => [1 => 40, 3 => 100, 10 => 250, 25 => 500, 50 => 900],
            'fast' => [10 => 20, 50 => 60, 200 => 200, 500 => 450, 1000 => 900],
            'days' => [2 => 15, 5 => 50, 10 => 120, 20 => 300, 30 => 500],
        ],
        /* The names the starting badges carry (kind => [threshold => title shown to the member]). Also only a seed. */
        'badge_titles' => [
            'solved' => [10 => 'بداية موفقة', 50 => 'متفوق', 100 => 'خبير الأسئلة', 500 => 'موسوعة متحركة', 1000 => 'أسطورة المعرفة'],
            'streak' => [5 => 'سلسلة صح', 10 => 'سلسلة قوية', 20 => 'سلسلة نارية', 30 => 'سلسلة لا تُكسر', 50 => 'سلسلة أسطورية'],
            'stage' => [2 => 'مرحلة جديدة', 3 => 'مستكشف', 4 => 'متقدم', 5 => 'محترف', 10 => 'سيد المراحل'],
            'plays' => [1 => 'أول لعبة', 5 => 'لاعب مواظب', 20 => 'لاعب نشيط', 50 => 'مدمن تحديات', 100 => 'بطل الملعب'],
            'perfect' => [1 => 'لعبة كاملة', 3 => 'ثلاثية ذهبية', 10 => 'العلامة الكاملة', 25 => 'عبقري', 50 => 'لا يخطئ'],
            'fast' => [10 => 'سريع البديهة', 50 => 'برق', 200 => 'صاروخ', 500 => 'أسرع من الضوء', 1000 => 'سيد السرعة'],
            'days' => [2 => 'رجعت تاني', 5 => 'زائر دائم', 10 => 'عادة يومية', 20 => 'ملتزم', 30 => 'شهر كامل'],
        ],
    ],
];
