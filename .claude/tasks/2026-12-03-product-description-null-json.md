# Product show page prints {"ar":null}
Request (verbatim): "/admin/product/nskafyh-gold-150-gram Description AR {"ar":null} EN {"ar":null} fix it"
Cause: stored `{"ar":null}` => getTranslations() is [] => legacy bare-string fallback shows the raw JSON.
Decision: display fix only, no data changes.

## PROGRESS
- [x] find cause
- [x] fixed ResolvesTranslations, product show resource, Sales::nameTranslations
- [x] verified via resource output (awaiting user confirmation)

Follow-up (verbatim): "فى كميه بيانات كتيره اوى مش ظاهره فى صفحه العرض"
- [x] show every product field; vite build done
- [ ] user to confirm visually (not checked in a browser)

Follow-up 2 (verbatim): "انا عايز انى اقدر ادوس على زرار اسمه تحديد ومن خلاله احدد السطور بسهوله واقدر انى اعدل على حاجه فيهم بشكل مباشر زي مثلا انى اخليهم يظهرو على موقع icafe اظن زرار التشيك بوك موجود صح"
- Note: no checkbox existed on the product list (only on the product form). Local .env has ICAFE_SHOW_ALL=true (all visible products are sent regardless).
- [x] "تحديد" + bulk edit done; ProductBulkUpdateTest 3 pass (ibusiness_phpunit_test); browser checked 390-1440; vite built
- [ ] user to confirm
