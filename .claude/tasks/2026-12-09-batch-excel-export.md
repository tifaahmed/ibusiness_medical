# تحميل كروت الدفعة كملف Excel بنفس شكل الأعضاء

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/membership-card-patches/235  ادينى خيار انى احملهم ملف اكسل  بنفس شكل الاعضاء فى طريقه الهندله

## PROGRESS
- [~] قراءة قالب استيراد الأعضاء (admin.user.membership.import.template/export)
- القرار: Excel بنفس أعمدة شيت Members بتاع استيراد/تصدير الأعضاء (Name, Email, Phone, Membership #, Status, Visibility, Job title, Company, Company id, Partner, Partner id, Registration date, Expiration date, Avatar url) — صف لكل رقم في الدفعة: العضو الفعلي بياناته، والرقم المحجوز فاضي ما عدا الرقم والشريك. قابل للتعبئة والاستيراد.
- [x] AdminMembershipCardExcelController + route admin.membership-card-patches.excel + زرار "Excel" في Show.vue. اتجرب: 235 (72 صف، أرقام فقط) و224 (10 صفوف) — الأعمدة نفس الأعضاء. build نجح. صف عضو فعلي بياناته ما اتشافش في الاختبار (الدفعات المحلية أرقام محجوزة).

## 2026-12-09 (جديد) — حرفياً
ده مش شبه الاعضاء — فى الاعضاء قايمه منسدله وتحكم ايه الى يظهر فى الاكل — ليه مجبتش ده
- [~] قراءة قايمة Export في MemberListView وخياراتها
- القرار الجديد: زرار Excel في الدفعة يبقى قايمة منسدلة زي الأعضاء (أعضاء/+عائلة، تقسيم، أعمدة) ويستخدم AdminUserMembershipExportController::respond (اتفصلت). [~] جاري
- [x] Export dropdown (أعضاء/+عائلة، تقسيم، أعمدة) على صفحة الدفعة؛ نفس مولّد ملف الأعضاء (respond). اتجرب 235 و224 (مع Family sheet). build نجح؛ لم يُجرَّب في المتصفح.
