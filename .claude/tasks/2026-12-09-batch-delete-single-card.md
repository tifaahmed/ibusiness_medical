# حذف كارت واحد من الدفعة لو مش مكتمل

## المطلوب (حرفياً — 2026-12-09)
http://127.0.0.1:8004/admin/membership-card-patches/235  add delete to the single card if it not completed

## PROGRESS
- القرار: "كارت مش مكتمل" = رقم محجوز في الدفعة ماحدش كمّله (صف Add، is_unissued). زرار Delete للصف ده بس، بيشيل الرقم من الدفعة (random: يتشال من number_list؛ متسلسل: يتضاف لـskipped_numbers) وquantity-1. ما بيلمسش أي عضو؛ لو الرقم عند عضو (حتى محذوف) يترفض. الأعضاء الفعليين ما اتغيروا (سؤال مفتوح للمستخدم).
- [x] قراءة الكود
- [~] controller + route + زرار Show.vue
- [x] AdminMembershipCardNumberDeleteController + route DELETE admin.membership-card-patches.numbers.destroy + زرار Delete أحمر في Show.vue (is_unissued && canManageTemplate) مع confirm. اتجرب في transaction+rollback على دفعة 235 (random) و230 (متسلسلة): quantity-1، الرقم خرج، النهاية ثابتة. build نجح، لم يُجرَّب في المتصفح.
