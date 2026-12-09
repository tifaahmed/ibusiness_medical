# طباعة كروت الأعضاء من قايمة الأعضاء + صفحة "Sheets" (تصاميم الورق) في الناف بار

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/user/membership  حط هنا زرار للطباعه  الكروت 

لما اضغط عليه يفتح صفحه وفيها اشوف فلاتر الاعضاء عادى جدا 

واقدر احدد اى عدد من الاعضاء فى قايمه على جنب  وبعدها اقدر انتقل لصفحه تانيه اقدر من خلالها احطهم فى ورقه 8 كروت فى الصفحه او 10 فى الصفحه واقدر احدد التصميم ليهم كلهم ولا كل واحد لوحده 

ولو انا عامل تصميم معين لواحد منهم  اقدر احدده او استخدم التصميم العام للكروت 

وطبعا لو 8 او 10 انا هتبع  القوانين الsheet  تبع ال 8 او 10 

وعايز بردو زرار منفصل فى الناف بار لما ادخل عليه اشوف التصاميم الsheets    بحيث اقدر اعمل التصاميم الى عايزها لل 8 وال 10 وبراحتى من هناك ممكن اعمل 4 او اى رقم انا عايزه ويكون ليه عنصر لواحده  وممكن اعمل عنصر لل 8 من تصميم معين وتصميم 8 تانى لتصميم تانى وجواهم مختلفين تماما

## القرارات (add-only، من غير حذف بيانات)
- "تصميم الشيت" = صف في CardSheetTemplate الموجود (name + layout فيه per_page 8/10 + مقاسات الكارت + مواضع الكروت). صفحة Sheets الجديدة بتعرضهم وتنشئ/تنسخ/تعدّل/تحذف (soft)؛ التعديل بمحرر الورقة الحالي في "وضع قالب" (كروت عينة، الحفظ بيكتب في القالب مش الإعداد العام). القوالب اللي بتتعمل من محرر الدفعة بتظهر هناك كمان.
- "تصميم عضو بعينه" = صف CardLayout (جدول membership_cards: layout/field_values/card_template_id) — الاختيار لكل عضو: تصميمه الخاص (لو موجود) | التصميم العام (قالب كروت مختار) | أي قالب تاني.
- زرار "Print cards" في قايمة الأعضاء → صفحة اختيار (نفس الفلاتر بإعادة استخدام UserMembershipListFilterContent + prop للراوت، والكنترولر بيورّث من كنترولر القايمة) + قايمة جانبية بالمختارين (محفوظة في sessionStorage) → صفحة الورقة: اختيار تصميم الشيت (8/10) + التصميم + المعاينة PDF واحد والطباعة.
- PdfBuilder: دالة جديدة تدعم قالب/شريك/قيم لكل كارت (الأصلية ما اتغيرتش).

## PROGRESS
- [x] استكشاف
- [x] A) Sheets: AdminCardSheetsController (index/store/duplicate/edit/update/destroy/cutFrame) + routes admin.card-sheets.* + Index.vue + nav 'Sheets' + SheetEditor وضع sheetDesign (لم يُبنَ/يُجرَّب بعد)
- [x] B) أعضاء: كنترولر القايمة $component + Select/Sheet controllers + routes print-cards[.sheet|.data] + listRoute prop في الفلتر + PrintCards.vue (الاختيار محفوظ في sessionStorage 'print_cards_selection')
- [x] C) PrintCardsSheet.vue (اختيار 8/10 + تصميم الشيت + تصميم عام/لكل عضو + PDF واحد + طباعة) + buildCardsPdf
- [x] D) زرار Print cards في MemberListView.vue (بيفتح الصفحة بنفس فلاتر القايمة)
- [x] vite build نجح. كنترولرات اتجرّبت في tinker (select page، data، sheet page، store/edit/update/duplicate/index/destroy في transaction+rollback) — كله سليم. مفيش migration جديد.
- [ ] لم يُجرَّب في المتصفح (مفيش Chrome): الفلاتر في صفحة الاختيار، sessionStorage، رسم الـPDF، محرر الورقة في وضع sheetDesign.
- ملاحظات: التصميم الخاص بالعضو = CardLayout (layout + field_values)؛ مواضع الـqr/fields القديمة (الأعمدة) ما بتتطبقش في المتصفح. مفيش سجل "تم الطباعة" لكروت الأعضاء (مش مطلوب). الحد 500 كارت.

## 2026-12-09 (جديد) — حرفياً
http://127.0.0.1:8004/admin/card-sheets  انا بالفعل عامل ال 8 وال 10 هما ليه مش موجودين انا عاملهم هنا 
http://127.0.0.1:8004/admin/membership-card-patches/235/sheet
- [~] فحص: القوالب في DB + الإعداد العام card_sheet_layout
- [x] السبب: مفيش أي قالب شيت ولا card_sheet_layout محفوظ في الـDB (تأكدت) — اللي اتعمل في محرر الدفعة ماتحفظش (Save layout/Save as template). أضفت صف "Batch layout" + زرار "Make a sheet from it" في Sheets. build نجح.
