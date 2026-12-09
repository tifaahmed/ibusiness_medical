# زرار "Export mirrored-cards PDF" جنب Export test PDF في محرر ورقة الطباعة

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/membership-card-patches/230/sheet  حط زرار هنا جنب Export test PDF
اعملى واحد معمول ليه ميرور ولكن اعمل ميرور للكارت نفسه جوا الصفحه عشان الصفحه متتعوجش

## القرارات
- وضع جديد 'mirrorcards' في PdfBuilder.buildBackPdf: صورة كل كارت (ووش الضهر) تتقلب يمين/شمال جوا مكانها، والصفحة (مواضع الكروت، الدبوس، الخطوط) من غير مرآة. الوضع 'mirror' القديم ما اتغيرش.

## PROGRESS
- [x] PdfBuilder.js: وضع mirrorcards
- [x] SheetEditor.vue: زرار + exportTest(mode) (الكاش check/store بيفرّق بالـmode)
- [ ] تجربة بناء (vite build --minify esbuild لو لزم، من غير سيرفر Vite تاني)

## 2026-12-09 (جديد): زرار 'Align cards' (يرجّع كل كارت لمكان الشبكة) + تحديد كذا كارت وتحريكهم سوا
- [x] SheetEditor.vue (Align + multi-select؛ اتفحص compile فقط، لم يُجرَّب في المتصفح)

## 2026-12-09 (جديد): /admin/membership-card-patches/create — التحكم في عدد الكروت وعدد الكروت في الصفحة
- [x] Create.vue: اختيار 8/10 كروت في الصفحة (للدفعة دي) + عدد الصفحات يتحسب منه؛ العدد (Quantity) كان موجود. compile فقط

## 2026-12-09 (جديد): /admin/card-templates/6/back — عايز يشوف صورة الكارت الفاضي (الضهر) اللي رفعها فعلاً
- [x] Back.vue: لوحة "Uploaded images" بصور الكارت الفاضي والضهر واللوجو والعينة (compile فقط؛ قالب 6 مش موجود في DB المحلية فلم أره)

## 2026-12-09 (جديد): /admin/card-templates/6/edit — خيار برواز للـ QR (أيوه/لا)
- [x] خيار qrcode_frame في sample_data (افتراضي شغال): cardRenderer.js + CardGenerationService.php + Edit.vue + request + defaults. فحص syntax فقط؛ لم يُجرَّب بصرياً
- [ ] لسه: تجربة حفظ قالب فعلي ورؤية الكارت (JS + PHP renderer)
