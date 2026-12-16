# ABS: التوصيل للمتاجر المربوطة بمخزن فقط

## المطلوب (حرفياً)
انا مش هشغل التوصيل غير للاعضاء الى اتربط ليهم عنوان المخزن وكمان التوصيل بيكون للمتاجر الى عندها منتجات فقط
لازم المتجر يكون عنده رقم من abs للمخزن انا هعمله عشان التوصيل يشتغل

## القرارات
- مفيش رجوع لـ ABS_LOCATION_ID: المتجر من غير stores.abs_location_id = مفيش شحن ولا «اطلب مندوب» (يلغي قرار 2026-12-14).
- طلب من غير متجر (كروت / منتجات مش تبع متجر) = مفيش ABS.
- المفتاح متسجل في .env (ما يتكتبش في ملفات متتبعة). من غير commit ولا شحنات حقيقية.

## PROGRESS
- [x] الباك: payload + ShipOrderAction + preview + requestCourier
- [x] الأدمن: صفحة الشحن وزرار الشحن
- [x] البوابة: CourierRequest
- [x] اختبارات (membership_test) + build + AGENTS.md
- [x] خانات Sub Account / Contact / City / District على المتجر + migration 2026_12_16_100000 (نسخة: ibusiness_medical/storage/app/backups/)
- [x] بيانات دكتور بينز محلياً (location 13489398 «Dr Beans Hub»)
- [x] المتجر يشوف حالة التفعيل + العنوان فقط
- [x] التأكد من رقم المخزن من ABS في فورم المتجر + رفض الرقم الغلط
- [ ] المتصفح: ما اتجربش. النشر على السيرفر + إدخال البيانات: على المالك
- [x] المالك: «شيلها» — خانات Sub Account/Contact/City/District اتشالت من الفورم والعرض ومبقتش تتبعت (الأعمدة والقيم باقية)

## إضافة (2026-12-16): إضافة مخزن ABS من اللوحة وربطه بالمتجر
المالك لصق مواصفة: POST /api/v1/verification/pickups-location (x-api-key) {locationName, streetName, buildingNumber, floor, apartment, landmarkNearby, districtId, zipCode, latitude, longitude, contacts:[{firstName,lastName,phoneNumber[]}]} → 201
- صفحة كاملة /admin/store/{store}/abs-warehouse/new (محافظة←مدينة←حي). الاختبارات Http::fake بس؛ ما نعملش إضافة حقيقية.
- [x] الباك + الصفحة (AdminStoreAbsWarehouseController, Store/AbsWarehouse.vue)
- [x] اختبارات StoreAbsWarehouseTest 4/4 + build + AGENTS.md
- [ ] ما اتجربش على ABS الحقيقي ولا في متصفح
