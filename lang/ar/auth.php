<?php

return [
    'bad_national_id' => 'الرقم القومي لازم 14 رقم ويبدأ بـ 2 أو 3.',
    'national_id_taken' => 'الرقم القومي ده متسجل على كارت تاني. كلّم خدمة العملاء.',
    'password_guessable' => 'كلمة السر مينفعش تكون رقم موبايلك أو رقم كارتك أو حرف متكرر.',
    'no_member_password' => 'الحساب ده لسه ملوش كلمة سر. ادخل بالكود.',
    'staff_password' => 'كلمة سر حساب الإدارة بتتغير من لوحة التحكم.',
    'member_password_wrong' => 'كلمة السر غلط.',

    // Shown when a signed-in account has no area it can be sent to (no admin
    // role and no membership page), so the session is ended and the visitor is
    // returned to the login screen.
    'no_landing_page' => 'لا توجد صفحة متاحة لحسابك بعد. برجاء تسجيل الدخول مرة أخرى أو التواصل مع الدعم.',

    /*
     * The storefront's phone login, answered to the Deilar site over the
     * key-gated partner API. Every one of these travels back as `message`
     * beside a machine-readable `reason`, so the partner can show its own
     * wording and fall back to these when it has none.
     */
    'otp' => [
        'invalid_phone' => 'هذا الرقم لا يبدو رقم هاتف صحيحاً.',
        'unknown_phone' => 'لا توجد عضوية مسجلة بهذا الرقم.',
        'unknown_card' => 'لا يوجد كرت بهذا الرقم.',
        'card_no_phone' => 'لا يوجد رقم هاتف مرتبط بهذا الكرت بعد. أضف رقماً لتسجيل الدخول.',
        'card_has_phone' => 'هذا الكرت مرتبط برقم هاتف بالفعل ولا يمكن تغييره من هنا.',
        'phone_taken' => 'رقم الهاتف هذا مرتبط بحساب آخر.',
        'cooldown' => 'تم إرسال رمز بالفعل. برجاء الانتظار قبل طلب رمز جديد.',
        'not_configured' => 'تسجيل الدخول بالهاتف متوقف حالياً.',
        'send_failed' => 'تعذر إرسال الرمز. برجاء المحاولة بعد قليل.',
        'sent' => 'تم إرسال رمز التحقق.',
        'sent_fixed' => 'أدخل رمز التحقق للمتابعة.',
        'invalid_code' => 'الرمز غير صحيح.',
        'expired_code' => 'انتهت صلاحية الرمز. برجاء طلب رمز جديد.',
        'too_many_attempts' => 'عدد محاولات كبير برموز غير صحيحة. برجاء طلب رمز جديد.',
        'verified' => 'تم تسجيل الدخول بنجاح.',
    ],
];
