# عدد الكروت في الصفحة لكل دفعة (8 أو 10)

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/membership-card-patches/235/print-pages?mode=mirror  i created 8 in the page why it show 10 in the page

## السبب
اختيار "Cards per page" في صفحة الإنشاء كان بيأثر على الـPDF وقت الإنشاء بس ومش بيتخزن؛ صفحات الطباعة/الـShow بتقرأ إعداد الورقة العام (10).

## PROGRESS
- [~] عمود nullable per_page في membership_card_patches (add-only) + حفظه + استعماله في Show/PrintPages/SheetEditor
- [x] migration 2026_12_09_160000 (per_page nullable) اتشغّلت بعد نسخة backup2-*.sql؛ Model/Request/Action بيحفظوه؛ Create.vue بيبعته؛ CardPrint::forBatch($card) بيستعمله في Show وPrintPages. دفعة 235 اتعمل لها per_page=8 يدوياً (طلب المستخدم).
- ملاحظة: محرر الورقة (/sheet) لسه بيعرض الإعداد العام؛ الدفعات القديمة per_page=NULL تتبع الإعداد العام.
