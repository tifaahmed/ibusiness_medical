# Store team panel: two tabs

## المطلوب (حرفياً)
http://127.0.0.1:8004/admin/store/1  Store team & permissions , Add a person
add new two tap for this

## القرار
فهمتها: تقسيم لوحة "Store team & permissions" لتبويبين: «Team» (قائمة الناس) و«Add a person» (فورم الإضافة).
الملف: resources/js/Pages/Admin/Store/_components/StoreStaffPanel.vue (واجهة فقط، من غير تغيير باك إند).

## PROGRESS
- [x] تعديل StoreStaffPanel.vue بتبويبين (Team + Add a person)
- [ ] فحص في المتصفح (عادي/موبايل)

## تحديث (المستخدم: "create taps" → اختار Roles guide + Activity log)
- [x] migration إضافية store_staff_logs (add-only) + model StoreStaffLog
- [x] تسجيل link/update/unlink في AdminStoreStaffController + payload الـ log
- [x] تبويب Roles (من merchantPermissions + roles) وتبويب Activity في StoreStaffPanel.vue
- [x] تشغيل migrate (باكاب في scratchpad، --path لمايجريشن واحدة، في 2 تانيين pending مش بتوعي) على DB المحلي بعد نسخة احتياطية (migrate --force فقط)
- [x] زرار Team + «+ Add person» في /admin/store (روابط ?tab=team|add) — طلب المستخدم أثناء الشغل
- [ ] فحص في المتصفح
- [x] رقم الأعضاء على زرار Team في /admin/store (طلب المستخدم)
- [x] اللوحة اتنقلت full-width تحت العنوان وتبويبات أكبر (طلب المستخدم: التبويب يبقى الجزء الأكبر)
- [x] تليفون 11 رقم يبدأ 01 (باك+فرونت)، باسورد 6+ مع زرار إظهار (العين عكس اتجاه الكتابة) — طلب المستخدم
- [x] اتشال زرار Unlink من الواجهة (طلب المستخدم؛ الراوت والـ controller فاضلين من غير تغيير)
- [x] تعديل كل البيانات: الاسم/الإيميل/التليفون/الباسورد + الدور والصلاحيات (باك+فرونت+لوج؛ الباسورد مش بيتسجل قيمته)
- [x] رسائل الخطأ والتنبيه بخلفية (panel-danger / panel-note من status.css) عشان تبان على الغامق

## طلب (2026-12-13): «خلص كل المفتوح لو سمحت»
- [x] لوحة الفريق: نجمة الإجباري + زر معطّل بتلميح + فحص إيميل/اسم/باسورد قبل الإرسال
- [x] «حفظ والبقاء» (add + edit) 
- [x] Reset + تأكيد التغييرات قبل الحفظ (من ← إلى)
- [x] زر فك الربط بتأكيد باسم الشخص + حفظ permissions في السجل
- [x] ?tab= يتحدث في الرابط
- [x] try/catch + Log::error + throttle مسمّى + سجل الاستبدال
- [x] موبايل grid-cols-1 + ::-ms-reveal + flex-wrap
- [ ] hugo-dashboard: محرر نصوص غني — متوقف: يغيّر شكل البيانات والموقع العام، محتاج قرار المالك

- البناء: npx vite build --minify esbuild نجح. لم يُجرَّب في متصفح.
