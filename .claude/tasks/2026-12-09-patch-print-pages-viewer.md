# صفحات الطباعة في دفعة الكروت: عرض، اختيار، تم الطباعة، تراجع

## المطلوب (حرفياً — 2026-12-09)
admin/membership-card-patches/279   هنا عند ازرار عرض ملفات الطباعه خليها تفتح صفحات جوا اشوف الصفحات الى حتطبع واقدر احدد عدد معين من الصفحات او كلهم وبنائا عليه   اقدر احدد واحده او تنين او كلهم اعرضهم كا ملف pdf  واحد اتفرج على محتوى الصفحات ديه جواه واقدر اطبع هناك من خيار الطباعه وبعدها ادوس على زرار انه تم الطباعه فا اعرف ايه الصفحات الى انطبعت وايه الى لسه وينفع اتراجع اما كل صفحه لوحدها او الملف كامل بحيث لو تراجعت عن ملف كامل مل الصفحات المتعلقه يتشال من عليا اشعار الطباعه

## القرارات (add-only: جدول جديد، ما يتمسحش حاجة)
- صفحة جديدة /admin/membership-card-patches/{card}/print-pages (PrintPages.vue): أزرار الـShow الأربعة (fronts/both/flipped/mirror) بقت روابط ليها. "صفحة" = ورقة A4 (perPage كروت)؛ both/mirror ورقة = وش+ضهر.
- جدول جديد add-only `membership_card_print_marks` (card_id, run_id, mode, sheet_no, from/to number, printed_by/at, undone_by/at): ما بيتمسحش، التراجع = undone_at. تراجع صفحة = صف واحد، تراجع ملف = كل صفوف run_id.
- الحالة لكل (mode, sheet). المتصفح يعرض PDF واحد للصفحات المختارة (iframe) والطباعة من عارض المتصفح، وزرار "تم الطباعة" يسجّل الصفحات المعروضة.
- ترقيم الأوراق يتبع تخطيط الورقة الحالي (perPage)؛ لو اتغير بعد الطباعة الترقيم يتغير (بنخزّن من/إلى رقم عشان يتعرف).

## PROGRESS
- [x] قراءة الكود
- [~] migration + model + controller + routes
- [ ] PrintPages.vue + تحويل أزرار Show لروابط
- [ ] build + اختبار على DB اختبار فقط (مش الحية)

## تحديث التنفيذ
- [x] migration 2026_12_09_150000 اتشغّلت على DB المحلية ibusiness_medical_card_20261115 بعد نسخة احتياطية (scratchpad/backup-*.sql). فيه 3 migrations pending تانية مش بتاعتي.
- [x] Model MembershipCardPrintMark + AdminMembershipCardPrintPagesController (show/mark/undo) + 3 routes (admin.membership-card-patches.print-pages[.mark|.undo])
- [x] PrintPages.vue + أزرار Show الأربعة بقت روابط
- [x] vite build نجح. الكنترولر اتجرب في transaction واتعمله rollback (mark/تكرار/وضع تاني/تراجع صفحة/تراجع ملف/إعادة تعليم) — كله سليم.
- [ ] لم يُجرَّب في المتصفح (مفيش Chrome للـ Playwright): توليد الـ PDF والـ iframe والطباعة. الدفعة 279 مش موجودة محلياً (آخر id = 230).

## 2026-12-09 (جديد) — حرفياً
Take back the whole file (1 sheet(s))  the button not visible correct follow the colors in the desgin
- [~] PrintPages.vue: زرار التراجع بألوان التصميم (bg-red-600 text-white زي Delete batch) + ✕ بـvalue-negative
- [x] اتعدّل + build نجح

## 2026-12-09 (جديد) — حرفياً
http://127.0.0.1:8004/admin/membership-card-patches/235/print-pages?mode=mirror remove the conferm message
- [x] PrintPages.vue: شيلت confirm بتاع "Done printing" (تراجع الصفحة/الملف لسه بيسألوا)

## 2026-12-09 (جديد) — حرفياً
/admin/membership-card-patches/235?download=mirror  make it one button named prent and the defoult is the mirror  (الأزرار: Print pages: fronts / front & flipped back / flipped backs / mirror)
- [~] Show.vue: زرار واحد "Print" → print-pages?mode=mirror (الأوضاع الباقية من تبويبات الصفحة)
- [x] Show.vue: زرار "Print" واحد (mirror افتراضي)، وروابط ?download=… القديمة (من القايمة) بتحوّل لصفحة الطباعة بنفس الوضع. build نجح، لم يُجرَّب في المتصفح.
