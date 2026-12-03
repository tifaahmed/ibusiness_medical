# Print-sheet template designer (like /admin/card-templates, but for the 10-card page)

## المطلوب (حرفياً — 2026-12-02)
https://card.deilar.com/admin/membership-card-patches  منظر الpdf  الى هنا انا عايز مكان بقدر اتحكم بظبط فى صفحه الطباعه للكارت
منظر ال 10 كروت  انا عايز اقدر اتحكم بالحجم والاماكن ال 10 كروت براحتى جوا الصفحه والخطوط الى بنهم
زي ما بعمل هنا مع تصميم الكارت الواحد https://card.deilar.com/admin/card-templates
عايز اعمل تصميم لقالب الطباعه لصفحه الكروت بحيث اقدر اتحكم بالملف الى بيطلع ده '/mnt/c/Users/tifaa/Downloads/3955_3964-mirror.pdf'

## القرارات
- قانون: 10 كروت/صفحة تفضل الافتراضي (memory card-sheet-10-per-page).
- ما نمسحش/نستبدل حاجة موجودة؛ إضافي فقط. لا Vite ثاني.
- فيه محرر ورقة موجود من 2026-11-04 (SheetEditor.vue, CardPrint::sheet) — الأول أفحص ليه مش كفاية.

## PROGRESS
- [~] فحص الموجود (SheetEditor، الـPDF، git status)
- [x] فحص: المحرر موجود ومتعمل commit (SheetEditor.vue + AdminMembershipCardSheetController + route admin.membership-card-patches.sheet + زرار "Edit the print sheet" في Show.vue). الـPDF اللي المستخدم أرسله = نفس تخطيط الورقة (10 كروت، دبوس، خط النص، ضهر مرآة).
- [!] CardSheetEditorTest مش بيشتغل على sqlite (AreaSeeder/migration قديمة بتكسر) — محتاج MySQL throwaway؛ المحرر ما اتجرّبش في متصفح.
- [ ] سؤال مفتوح للمستخدم: هل المحرر الموجود ظاهر عنده على card.deilar.com (ممكن لسه ما اترفعش)؟ وإيه الناقص بالظبط (قوالب بأسماء؟ إعدادات لكل دفعة؟ خطوط/نصوص ثابتة على الورقة؟)
- المستخدم كرر الطلب بدون رد على الأسئلة → نفّذت الافتراض: قوالب ورقة بأسماء (نقطة 1) داخل محرر الورقة الموجود.
- [x] migration 2026_12_02_120000 (card_sheet_templates، add-only، soft delete) اتشغّل على DB التطوير بعد mysqldump متحقق (93MB، scratchpad/backup-*.sql)؛ جدول سليم + صف تجربة اتنضف
- [x] Model CardSheetTemplate، controller: storeTemplate/destroyTemplate (+layoutRules مشتركة)، routes admin.membership-card-patches.sheet.templates.{store,destroy}، SheetEditor.vue لوحة "Sheet templates" (اختيار/تحميل في المحرر/حذف/حفظ باسم). Load يملا المحرر بس؛ "Save layout" هو اللي يفعّله لكل الـPDFs.
- [ ] لم يُجرَّب في متصفح (محتاج تسجيل دخول) ولا اختبار PHP (sqlite بتكسر). النشر: php artisan migrate --force بعد mysqldump.
- [ ] مؤجل (لو المستخدم طلب): تخطيط لكل دفعة، نصوص/شعار ثابت على الورقة، فونت.
- [x] اختبار PHP: CardSheetEditorTest 5 passed (46 assertions) على ibusiness_phpunit_test (اتأكدت من اسم القاعدة قبل التشغيل)، منها اختبار القوالب الجديد (حفظ، قايمة، لا يغيّر التخطيط الفعّال، حذف soft).
- [ ] لسه: تجربة في متصفح (محتاج تسجيل دخول).
