# Create batch: Quantity defaults/steps follow cards-per-page

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/membership-card-patches/create  here in the quantity make the defoult if 10 in the page he can create 10 or 20 or 30 alwwayes +10 and in 8 in the page make the quantity 8 or 16 or 24 or 32 +8  and ofcurse keep the custome number nut the defulat what i said

## PROGRESS
- [~] Create.vue
- [x] Create.vue: Quantity = قايمة مضاعفات الصفحة (10/20/30… أو 8/16/24…) + "Custom number…" برقم حر؛ الافتراضي = كروت الصفحة؛ تغيير cards-per-page يحافظ على عدد الصفحات. build نجح، لم يُجرَّب في المتصفح.

## 2026-12-09 (جديد) — حرفياً
http://127.0.0.1:8004/admin/membership-card-patches/create  make the defoult for the number 3-3 and the membership numbers random
- [x] Create.vue: display_groups افتراضي '3-3' و isRandom افتراضي true
- [x] + سحب الأرقام العشوائية تلقائياً (بعد 500ms من أي تغيير وعند الفتح)؛ الزرار لسه بيسحب أرقام مختلفة. build لسه هيتجرب
- [x] + cards per page افتراضي 8 (والكمية الافتراضية 8)

## 2026-12-09 (جديد) — حرفياً
rememebr if the membership number not unique  when created random change them so it have to absolotly be unique
- [~] قراءة BatchNumbers + AdminMembershipCardStoreController
- [x] StoreMembershipCardAction: في وضع random كل رقم اتحجز/اتكرر وقت الإنشاء بيتبدل برقم حر جديد (قفل على صفوف الدفعات)، والـ PDF بيتبني من الأرقام الراجعة من السيرفر؛ StoreMembershipCardRequest ما بقاش يرفض "taken meanwhile". اتجرب في transaction + rollback: 3 محجوز من 8 اتبدلوا، 8 فريدة. حالة "محجوز بدفعة تانية" ما اتجربتش محلياً (مفيش دفعة عشوائية).

## 2026-12-09 (جديد) — حرفياً
http://127.0.0.1:8004/admin/membership-card-patches/create  when creating stop dounloding the cards create only
- [~] Create.vue submit(): شيل التنزيل (zip) — الإنشاء بس
- [x] Create.vue: الإنشاء بس — من غير render ولا zip ولا رفع PDF، ينتقل لصفحة الدفعة؛ الزرار "Create batch". الـPDF المحفوظ مش بيتعمل (زرار "as saved" بيختفي)؛ باقي الأزرار بتبني عند الطلب. build نجح.
