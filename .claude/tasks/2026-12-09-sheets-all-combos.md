# كل تصاميم الشيتات (8 و10) للأربع تصاميم

## المطلوب (حرفياً)
http://127.0.0.1:8004/admin/card-sheets اعملى كل الانواع الى ممكن تتعمل من 8 و 10 للاربع تصاميم — وخليني جوا مينفعش اغير ما بينهم

## PROGRESS
- [~] فحص card_templates والـ sheet templates الحالية
- [x] اتعمل 8 شيتات (تصاميم 1,2,4,5 × 8/10) بأسماء "<التصميم> — N per page"، layout.card_template_id؛ المحرر بيعرض تصميم الشيت وعدد الكروت مقفول (select معطّل + update بيحافظ عليهم). الشيت القديم "8" (id 4) اتساب.

## طلب جديد (حرفياً)
خليني اقدر اخلى اي واحد منهم هوا الاساسي لطباعه الدفعاتت
- [~] إعداد card_sheet_default_id + زرار "اجعله الأساسي" في صفحة Sheets
- [x] زرار "Use for batches" + badge "Batch default": applySheetAsDefault ينسخ layout/مقاس الشيت لإعداد الدفعات ويسجل card_sheet_default_id؛ تعديل الشيت الأساسي بيحدّث؛ Save layout من الدفعة بيلغي الاختيار. اتجرب في transaction rollback.

## طلب جديد (حرفياً)
شيل ده (صف Batch layout) خلى الاعدادات الاساسيه جيه من enum فى المشروع
- [~] enum للإعدادات الأساسية (8/10) + شيل الصف وزرار Make a sheet from it
- [x] enum App\Enums\Card\SheetPerPageEnum (8/10 + defaults) مصدر الإعدادات الأساسية في CardPrint::normalizeSheet والـ controller؛ اتشال صف Batch layout وزرار Make a sheet from it. build نجح.
- [x] نموذج Create: اسم فقط، يفتح المحرر (8/10 من جوا). عمود "Card" بصورة قالب الكارت في جدول الشيتات (design_name/image في row()). build نجح.

## طلب جديد (حرفياً)
http://127.0.0.1:8004/admin/card-sheets/6/edit عايز خيار يقلل المساحات بين الكروت ويذودها حتى لو عامل خطوط
- [~] خياري space_x / space_y (سم) في الشيت: زيادة/نقص المسافة بين الكروت (يتطبق مع الخطوط)
- [x] gap_x/gap_y في sheetGeometry.js + CardPrint::normalizeSheet + المحررين (شيت ودفعة) + حقلين في لوحة Sheet. اتجرب بـ node: الفرق = القيمة بالظبط والخطوط بتتبع. build نجح.

## طلب جديد (حرفياً)
خطوط القطع خليني اتحكم فى ثقل لون الخط وهل عايز بالطول بس ولا عايز اشوف الخطوط بين الكروت بردو
وفى الاتنين عايز انى اقدر الزق الكورت فى بعضها حتى لو فى خطوط
- [~] line_width / line_gray (ثقل اللون) / line_mode (طول بس | + بين الكروت) + زرارين "الزق الكروت" للصفوف والأعمدة
- [x] line_mode(long|both)/line_mm/line_dark في الجيومترية + PHP + PdfBuilder + المحرر؛ زرارين Stick rows/columns (يخلّوا المسافة صفر). اتجرب بـ node: المسافة 0.000 والخطوط الأفقية بتختفي في long. build نجح.

## طلب جديد (حرفياً)
http://127.0.0.1:8004/admin/user/membership?membership_number=96 حط لارقام العضويه نفس المساعد الخاص بالاسم
- [~] فحص مساعد (autocomplete/suggest) حقل الاسم في فلتر الأعضاء
- خطة: userMembershipNumbers في AdminUserMembershipListController + dropdown في UserMembershipListFilterContent بنفس شكل الإيميل/التليفون (مطابقة بالاحتواء)
- [x] اقتراحات رقم العضوية (قايمة منسدلة) في فلتر الأعضاء وصفحة print-cards (نفس المكوّن والـ controller). build نجح.

## طلب جديد (حرفياً)
http://127.0.0.1:8004/admin/user/membership/print-cards/sheet General design (for all) fix the names
- [~] فحص أسماء التصاميم في صفحة print-cards/sheet

## طلب جديد (حرفياً) — صفحة print-cards/sheet
Sheet design عايز لما اغير التصميم هنا يتغير فى الكل الكروت فى القايمه وانا براحتى بعدين اغير حد فيهم
ثم: انا عايز اشوف شكل الكارت لكل وحد فى القايمه
- [~] watch(general) يمسح اختيارات الصفوف + useOwn=false (اتكتب، محتاج import watch)؛ عمود معاينة الكارت لكل عضو (lazy)
- [x] LazyCardPreview + عمود Card لكل عضو؛ watch(general) مع import watch. build نجح.
- [x] اسم التصميم object → tplName(t). كارت القايمة يفتح في popup (LazyCardPreview, حد أقصى 24rem، Esc/✕/خارج). build نجح.

## طلب جديد (حرفياً)
http://127.0.0.1:8004/admin/card-generator?avatar=...&name=mostafa مصطفى احمد&policy=55577&slug=55577&status=ibusiness... انا عملت شكل custome ليا بس لما دخلت تانى مشوفتش ده ؟
- [~] تحقيق: فين بيتحفظ التصميم المخصص للكارت 55577 ولماذا لا يظهر عند الدخول تاني (قراءة فقط أول)
- [x] السبب: المولّد كان بيحفظ (POST card-layout) لكن ما بيقراش المحفوظ. الحل: الـ controller يبعت saved (CardLayout mode=full) والصفحة بتحمّله (layout + field_values؛ رقم العضوية/QR من الرابط). متجرب على 55577. build نجح.

## طلب جديد (حرفياً)
(card-generator) فى خانه ال slogon ليه لما بحدد مساحه محدوده للكلام الكلام بردو بيطلع برا عنه ولو خليت المربع طويل الكلام مش بيتكسر لكذا سطر بيفضل سطر واحد
- [~] تحقيق رسم النص في cardRenderer.js و CardGenerationService::drawTextField (التفاف أسطر داخل المربع)
- [x] التفاف أسطر داخل المربع (JS cardRenderer + PHP CardGenerationService): سطر واحد يتقيّد بالعرض بس زي الأول؛ متعدد الأسطر يصغّر لحد ما يدخل في الارتفاع. اتجرب بصورة GD (عربي/إنجليزي). build نجح.

## طلب جديد (حرفياً)
(print-cards/sheet) حط زرار يخليني اطبق Number grouping printed on the card (optional, e.g. 3-3) على الديزاين ال custom ولا لا
- [~] checkbox groupOwn في PrintCardsSheet.vue
