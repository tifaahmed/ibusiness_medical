# تسجيل أخطاء API الموبايل

## المطلوب (حرفياً)
«اعمل على كلapi الخاص بالموبايل تسجيل للارور عشان لو ضرب ارور نعرف نعالجه»

## الموجود
LogApiFailures (global) بيسجل كل رد 400+ على api/* في storage/logs/failures.log. القراءة: php artisan logs:failures.

## PROGRESS
- [x] failures_errors دايماً في الـ stack (LOG_STACK=single كان بيلغيها)
- [x] تسجيل الـ catch الصامتة (PaymobCallbackController, CardGenerationService QR, MediaService)
- [x] تجربة من غير قاعدة بيانات
