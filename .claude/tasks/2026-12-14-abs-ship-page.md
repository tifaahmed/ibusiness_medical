# ABS shipping: button in orders table -> page -> confirm -> sent to ABS

## المطلوب (حرفياً)
i want to connect the orders https://docs.absegy.com/docs/api/client-api abs so when the order come from customer in the order table i can see buttom for delevry after click i see new page and there is the details of the order to send to abs after confirming the order sent to abs to deleiver

## ما هو موجود (AGENTS.md "Shipping with ABS Courier")
Backend كامل (AbsClient, AbsShipmentPayload, ShipOrderAction, preview/cities/ship routes). الزرار كان بس في صفحة عرض الطلب كـ dialog، ومخفي لو ABS_API_KEY مش في .env (مش موجود حالياً).

## القرار
إعادة استخدام OrderShipDialog في وضع inline كصفحة GET /admin/order/{order}/ship + زرار في صف الجدول.

## PROGRESS
- [x] route + controller للصفحة
- [x] Ship.vue + inline mode في الـ dialog
- [x] زرار الشحن في OrderListTable (ويظهر AWB لو اتشحن)
- [~] build تم (vite --minify esbuild)؛ اختبار المتصفح لسه (محتاج ABS_API_KEY)
- [ ] سؤال مفتوح: ABS_API_KEY / ABS_LOCATION_ID في .env (ناقصين)

---
# الجزء التاني: مكان استلام ABS لكل متجر (2026-12-14)

## المطلوب (حرفياً)
عايز مكان الاستلام في ABS يبقى لكل متجر لوحده بدل ABS_LOCATION_ID الثابت. ضيف عمود abs_location_id لجدول المتاجر ... عند الشحن استخدم abs_location_id بتاع متجر الأوردر، ولو فاضي ارجع لـ ABS_LOCATION_ID اللي في .env.
(ABS key اتبعت في الشات — اتحط في .env بس، مش في أي ملف متتبع)
عايزك تعمل ان لكل تاجر احنا بندخله عنوان المخزن بتاعه بنفسنا فى abs ونحطله id خاص بيه وهوا بيشوف العنوان ده فى لوحه التحكم بتاعته هنا ~/projects/deilar/deilar-services-providers
سجل ديما ان جه مكان لوحه تحكم المتاجر
المهم المتجر شايف عنوان المخزن بتاعه ولكن ميعرفش يغيره والادمن يقدر عادى يغير عنوان المخزن الخاص بالمتجر
الطلب بيتجزئ على حسب كام متجر مطلوب منه منتجات وصاحب المتجر الواحد ملوش دعوه بالتانى
صاحب المتجر الواحد يقدر بسهوله يطلب المندوب عشان يوصل الشحنه باقصي قدر من السهوله

## القرارات / اكتشافات
- الـ key شغال على core.absegy.com (production) بس؛ dev بيرفضه → ABS_BASE_URL=https://core.absegy.com في .env. يعني أي شحن = مندوب حقيقي.
- رد pickup-locations: data[{locationId, locationName, streetName, buildingNumber, districtName, cityName, governorateName, contactPersonName/Phone}] (مش id/value).
- القرار الأخير: الأدمن بيدخل المخزن في ABS بنفسه ويحط الـ ID (اختيار من قايمة pickup-locations أو كتابته)، فمفيش POST pickups-location تلقائي. المتجر يشوف العنوان قراءة بس.
- الشحنة لكل OrderPart (متجر) لوحده، AWB خاص، ومكان استلام المتجر. التاجر يضغط «اطلب مندوب» فيتسجل courier_requested_at + إشعار للأدمن، والأدمن يأكد الشحن.

## PROGRESS
- [x] ABS_API_KEY + ABS_BASE_URL في .env
- [x] migration (stores.abs_location_id/label، order_parts.abs_awb/abs_shipped_at/courier_requested_at)
- [x] AbsClient::pickupLocations + payload per-part + ShipOrderAction per-part
- [x] فورم المتجر في الأدمن: اختيار المخزن
- [x] صفحة الشحن: اختيار المتجر (جزء) لو الطلب فيه أكتر من متجر
- [x] API التاجر: warehouse قراءة بس + request-courier
- [x] بوابة التاجر (deilar-services-providers): عرض المخزن + زر «اطلب مندوب»
- [~] اختبار backend 7/7 + PROGRESS.md اتكتب؛ المتصفح لسه ما اتجربش (مفيش Chromium) في deilar-services-providers
