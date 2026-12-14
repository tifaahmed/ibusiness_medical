# Merchant portal: real products instead of mock data

## المطلوب (حرفياً)
http://localhost:4174/  http://localhost:4174/products  المنتجات مش حقيقيه ياريت تجيب البيانات الحقيقيه

## القرارات
- البورتال على 4174 (vite dev). الباك إند: ibusiness_medical (Laravel، 127.0.0.1:8004). نسخة في ibusiness_medical/.claude/tasks لو لمست الباك.

## PROGRESS
- [~] قراءة مصدر بيانات المنتجات
- [x] السبب: .env كان VITE_DEMO_MODE=true (بيانات mock) والـ API على 8000 مش 8004
- [x] .env: VITE_DEMO_MODE=false و VITE_API_BASE_URL=http://127.0.0.1:8004 (نسخة قديمة في .env.demo-backup-20261213). CORS من localhost:4174 شغال.
- [x] اتعمل restart لـ vite على 4174 (log: scratchpad/portal-dev.log)؛ تسجيل الدخول test@test.com اشتغل على 8004 وجاب 28 منتج حقيقي لمتجر 1
- [ ] فحص في المتصفح إن /products بتعرض منتجات المتجر الحقيقية
## ملاحظة: حسابات التجار في الداتا (store1@merchant.deilar.test…) وباسورداتها مش عندي؛ ممكن تتغير من /admin/store/{id} تبويب Team > Edit.

## طلب جديد (2026-12-13)
المستخدم: «http://localhost:4174/products التفاصيل هنا اقل بكتييييير من http://127.0.0.1:8004/admin/store/create»
اتأكد منه: يقصد فورم المنتج في الأدمن (/admin/product/create) → نفس تفاصيله في فورم المنتج بالبورتال (حسب ما الـ merchant API والقواعد تسمح).
- [~] مقارنة حقول الأدمن بحقول البورتال والـ API
- خطة: توسيع MerchantProductController (short_subject, profit, tags, product types, صور large/small/gallery بنفس منطق StoreProductAction/UpdateProductAction, meta_keywords, canonical) + فورم البورتال. ما بنضيفش حقول الأدمن (points/wallet/admin_note/banner/show_on_icafe). صورة payload كانت بتقرا collection 'main_image' الغلط؛ الصح large_image/small_image.
- [x] باك إند: MerchantProductController اتوسع (short_subject, profit=price−cost, product_type, tags, صور large/small/gallery, meta_keywords, canonical, ProductLog) + GET stores/{store}/product-options. اتجرب بـ curl (create/update/delete على منتج #30 تجريبي اتعمله soft delete).
- [ ] فورم البورتال (ProductsPage.tsx + types + merchantApi.saveProduct بـ FormData/POST _method=PUT)
- [x] فورم البورتال اتكتب (ProductForm.tsx)، tsc نضيف؛ فاضل فحص بصري من المستخدم
- [x] ProductEditPage + routes products/new و products/:id/edit؛ القانون اتكتب في ~/projects/hugo/CLAUDE.md §12 (غير متعمل commit)
