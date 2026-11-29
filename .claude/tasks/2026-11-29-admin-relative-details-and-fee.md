# Admin: relative details + per-relative free/paid fee (add & edit member)

## المطلوب (حرفياً)
" انا عايز فى اضافه العضو او التعديل فى جزئيه الاقارب  انا عايز اشوف كل التفاصيل واقدر اعدل عليها زي رقم عضويه القريب وعايز احدد ان القريب ده عضويته  ببلاش ولا بفلوس   لو بفلوس شهرى ولا سنوى وبيدفع كام سواء الاتنين"

## ملاحظات من الكود (قبل التنفيذ)
- UI: `resources/js/Pages/Admin/User/Member/_components/Form/FamilyMember{Card,CreateCard}.vue`
- الإنشاء: `StoreMembershipRequest` → job؛ التعديل: `AdminFamilyMember{Store,Update}Controller` → `CreateRelative` / `UpdateRelative`
- الرسوم الحالية عامة: `App\Support\RelativeFee` (5/شهر، 60/سنة)، `fee_order_id` + `expiration_date`
- `Membership::guardRelative` بيمسح expiry القريب لو مفيش `fee_order_id`
- قيود: migrations إضافة فقط، الاختبارات على DB مؤقتة فقط، chips من status.css

## القرارات (إجابة المالك 2026-11-29، حرفياً)
"الاب ممكن يتعمله طفلين واحد ببلاش و واحد بفلوس والطفل الى ببلاش مفيش خيار قدامه يدفع اى فلوس عضويته تنتهى بانتهاء عضويه ابوه ولو ابوه عضويته انتهى اشتراكه انهى ويقدر يجدد ده عن طريق الموقع او التطبيق سواء ستوى او نص سنوى او شهرى من على التطبيق ويتحول حساب افراد وبعدها يقد يحط اى حد تحتيه خلاص وساعتها تكون مجرد قرابه ولكن الاتنين اصبحو اساسي
لو الطفل اتعمله انه بفلوس لو الاب انتهت اشتراكه الطفل ينتهى اشتراكه ولو الاب دفع اشتراكه لوحده ومدفعش الطفل فا الطفل يقدر مع نفيه او عن طريق ابوه يدفع الاشتراك الخاص بيه سنو ى او شهرى 5 فى الشهر و 60 فى السنه
ولو الطفل دفع حق الاشتراك والاب بردو اشاركه انتهى الطفل اشتراكه انتهى لانه من عضويه اقارب العضويه الاساسيه هيا الوحديده الى اشتراكها بيكمل على حسب دفع ولا
ممكن عادى صاحب عضويه الاقراب يدفع اشتراكه ويتقفل عليه فى نص الشهر بسبب ان العضويه الاساسيه التابعه ليه اشتراكها خلص"
- السعر: سعر شهري وسنوي لكل قريب (فاضي = الإعدادات).

## الخلاصة المنفذة
- القريب عمره ما يعيش بعد الأساسي (يلغي استثناء `paidItself` بتاع 2026-11-24).
- free: يمشي مع الأساسي، مفيش دفع. paid: مش ساري غير لو دفع (تطبيق أو تسجيل يدوي من الأدمن). NULL = السلوك القديم.
- الأساسي منتهي → القريب يشتري خطة أفراد ويبقى أساسي (موجود).

## طلب إضافي أثناء الشغل (حرفياً)
"بشكل مهم جدا عضويه الاقارب مينفعش يتحط تحتها عضويه اقارب تانيه الاساسيه فقط لا غير فى اى مكان داش بورد او تطبيق او موقع"

## PROGRESS
- [x] قواعد الرسوم مع المالك
- [x] migration 2026_11_29_100000 (أعمدة nullable فقط)
- [x] backend: Create/Update relative، RecordRelativePayment، RelativeFee، API، رقم العضوية، منع قريب تحت قريب
- [x] واجهة الإضافة/التعديل (RelativeFeeFields/Details/PaymentDialog) + ترجمة + vite build
- [x] التطبيق (RelativeFeePanel) — tsc + relativeFee.test 7/7؛ الموقع (family-panel + ListMemberFamily + lang)
- [x] اختبارات على ibusiness_phpunit_test: 99 تست، فشل 2 في TrialCardTest من قبل الشغل (gender مطلوب من RelativeRules والتست قديم)
- [x] تجربة المتصفح (تعديل رقم/سعر، تسجيل دفعة، موبايل)
- [x] AGENTS.md للمشاريع
- [x] migrate محلي (backup ~/db-backups/*before-relative-fee.sql، العدد قبل/بعد متطابق) + build؛ RelativeFee tests 13/13
- [ ] المستخدم: نشر (backup + `php artisan migrate --force` + build)، بناء الموقع، نسخة تطبيق جديدة، commit

## تشغيل التست
نسخة phpunit.xml بـ DB_DATABASE=ibusiness_phpunit_test: `php vendor/bin/phpunit -c <النسخة> --filter 'Relative|MemberFamily|TrialCardTest'`
