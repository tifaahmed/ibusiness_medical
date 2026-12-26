<?php

// Company Routes
// Contract Routes
// FAQ Routes
// Facility Routes
// FacilityBranch Routes
// FacilityType Routes
// Governorate Routes
// MemberPayment Routes
// MembershipUsage Routes
// Offer Routes
// Partner Routes
// PartnerOffer Routes
// PartnerOfferRequest Routes
// Product Routes
// ProductType Routes
// Sales Routes
// Service Routes
// ServiceType Routes
// Tag Routes
use App\Http\Controllers\Admin\ActiveHistory\AdminActiveHistoryController;
use App\Http\Controllers\Admin\Company\Create\AdminCompanyCreateController;
use App\Http\Controllers\Admin\Company\Delete\AdminCompanyDeleteController;
use App\Http\Controllers\Admin\Company\Edit\AdminCompanyEditController;
use App\Http\Controllers\Admin\Company\Export\AdminCompanyExportController;
use App\Http\Controllers\Admin\Company\Import\AdminCompanyImportCommitController;
use App\Http\Controllers\Admin\Company\Import\AdminCompanyImportPageController;
use App\Http\Controllers\Admin\Company\Import\AdminCompanyImportPreviewController;
use App\Http\Controllers\Admin\Company\Import\AdminCompanyImportTemplateController;
use App\Http\Controllers\Admin\Company\List\AdminCompanyListController;
use App\Http\Controllers\Admin\Company\List\AdminCompanyMembersController;
use App\Http\Controllers\Admin\Company\List\AdminCompanyMembersExportController;
use App\Http\Controllers\Admin\Company\Show\AdminCompanyShowController;
use App\Http\Controllers\Admin\Company\Store\AdminCompanyStoreController;
use App\Http\Controllers\Admin\Company\Update\AdminCompanyUpdateController;
use App\Http\Controllers\Admin\ContactMessageController as AdminContactMessageController;
use App\Http\Controllers\Admin\Contract\Create\AdminContractCreateController;
use App\Http\Controllers\Admin\Contract\Delete\AdminContractDeleteController;
use App\Http\Controllers\Admin\Contract\Edit\AdminContractEditController;
use App\Http\Controllers\Admin\Contract\List\AdminContractListController;
use App\Http\Controllers\Admin\Contract\Show\AdminContractShowController;
use App\Http\Controllers\Admin\Contract\Store\AdminContractStoreController;
use App\Http\Controllers\Admin\Contract\Update\AdminContractUpdateController;
use App\Http\Controllers\Admin\Dashboard\DashboardController;
use App\Http\Controllers\Admin\Facility\Create\AdminFacilityCreateController;
use App\Http\Controllers\Admin\Facility\Delete\AdminFacilityDeleteController;
use App\Http\Controllers\Admin\Facility\Edit\AdminFacilityEditController;
use App\Http\Controllers\Admin\Facility\English\AdminFacilityEnglishBulkController;
use App\Http\Controllers\Admin\Facility\English\AdminFacilityEnglishFixController;
use App\Http\Controllers\Admin\Facility\Export\AdminFacilityExportController;
use App\Http\Controllers\Admin\Facility\ForceDelete\AdminFacilityForceDeleteController;
use App\Http\Controllers\Admin\Facility\Import\AdminFacilityImportCommitController;
use App\Http\Controllers\Admin\Facility\Import\AdminFacilityImportPageController;
use App\Http\Controllers\Admin\Facility\Import\AdminFacilityImportPreviewController;
use App\Http\Controllers\Admin\Facility\List\AdminFacilityListController;
use App\Http\Controllers\Admin\Facility\Location\AdminFacilityBranchLocateController;
use App\Http\Controllers\Admin\Facility\Location\AdminFacilityLocationBulkController;
use App\Http\Controllers\Admin\Facility\Logs\AdminFacilityLogsController;
use App\Http\Controllers\Admin\Facility\Manager\AdminFacilityManagerRestoreController;
use App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationExportController;
use App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationImportController;
use App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationPageController;
use App\Http\Controllers\Admin\Facility\Restore\AdminFacilityRestoreController;
use App\Http\Controllers\Admin\Facility\Seo\AdminFacilitySeoBulkController;
use App\Http\Controllers\Admin\Facility\Seo\AdminFacilitySeoGenerateController;
use App\Http\Controllers\Admin\Facility\Show\AdminFacilityShowController;
use App\Http\Controllers\Admin\Facility\Store\AdminFacilityStoreController;
use App\Http\Controllers\Admin\Facility\Trash\AdminFacilityTrashController;
use App\Http\Controllers\Admin\Facility\Update\AdminFacilityUpdateController;
use App\Http\Controllers\Admin\FacilityBranch\Create\AdminFacilityBranchCreateController;
use App\Http\Controllers\Admin\FacilityBranch\Delete\AdminFacilityBranchDeleteController;
use App\Http\Controllers\Admin\FacilityBranch\Edit\AdminFacilityBranchEditController;
use App\Http\Controllers\Admin\FacilityBranch\Export\AdminFacilityBranchExportController;
use App\Http\Controllers\Admin\FacilityBranch\ForceDelete\AdminFacilityBranchForceDeleteController;
use App\Http\Controllers\Admin\FacilityBranch\Import\AdminFacilityBranchImportCommitController;
use App\Http\Controllers\Admin\FacilityBranch\Import\AdminFacilityBranchImportPageController;
use App\Http\Controllers\Admin\FacilityBranch\Import\AdminFacilityBranchImportPreviewController;
use App\Http\Controllers\Admin\FacilityBranch\List\AdminFacilityBranchListController;
use App\Http\Controllers\Admin\FacilityBranch\Logs\AdminFacilityBranchLogsController;
use App\Http\Controllers\Admin\FacilityBranch\Restore\AdminFacilityBranchRestoreController;
use App\Http\Controllers\Admin\FacilityBranch\Show\AdminFacilityBranchShowController;
use App\Http\Controllers\Admin\FacilityBranch\Store\AdminFacilityBranchStoreController;
use App\Http\Controllers\Admin\FacilityBranch\Trash\AdminFacilityBranchTrashController;
use App\Http\Controllers\Admin\FacilityBranch\Update\AdminFacilityBranchUpdateController;
use App\Http\Controllers\Admin\FacilityType\Create\AdminFacilityTypeCreateController;
use App\Http\Controllers\Admin\FacilityType\Delete\AdminFacilityTypeDeleteController;
use App\Http\Controllers\Admin\FacilityType\Edit\AdminFacilityTypeEditController;
use App\Http\Controllers\Admin\FacilityType\English\AdminFacilityTypeEnglishBulkController;
use App\Http\Controllers\Admin\FacilityType\English\AdminFacilityTypeEnglishFixController;
use App\Http\Controllers\Admin\FacilityType\English\AdminFacilityTypeTranslateController;
use App\Http\Controllers\Admin\FacilityType\List\AdminFacilityTypeListController;
use App\Http\Controllers\Admin\FacilityType\Show\AdminFacilityTypeShowController;
use App\Http\Controllers\Admin\FacilityType\Store\AdminFacilityTypeStoreController;
use App\Http\Controllers\Admin\FacilityType\Update\AdminFacilityTypeUpdateController;
use App\Http\Controllers\Admin\Faq\Create\AdminFaqCreateController;
use App\Http\Controllers\Admin\Faq\Delete\AdminFaqDeleteController;
use App\Http\Controllers\Admin\Faq\Edit\AdminFaqEditController;
use App\Http\Controllers\Admin\Faq\List\AdminFaqListController;
use App\Http\Controllers\Admin\Faq\Show\AdminFaqShowController;
use App\Http\Controllers\Admin\Faq\Store\AdminFaqStoreController;
use App\Http\Controllers\Admin\Faq\Update\AdminFaqUpdateController;
use App\Http\Controllers\Admin\Governorate\Create\AdminGovernorateCreateController;
use App\Http\Controllers\Admin\Governorate\Delete\AdminGovernorateDeleteController;
use App\Http\Controllers\Admin\Governorate\Edit\AdminGovernorateEditController;
use App\Http\Controllers\Admin\Governorate\Facilities\AdminGovernorateFacilitiesController;
use App\Http\Controllers\Admin\Governorate\List\AdminGovernorateListController;
use App\Http\Controllers\Admin\Governorate\Show\AdminGovernorateShowController;
use App\Http\Controllers\Admin\Governorate\Store\AdminGovernorateStoreController;
use App\Http\Controllers\Admin\Governorate\Update\AdminGovernorateUpdateController;
use App\Http\Controllers\Admin\MemberPayment\Create\AdminMemberPaymentCreateController;
use App\Http\Controllers\Admin\MemberPayment\Delete\AdminMemberPaymentDeleteController;
use App\Http\Controllers\Admin\MemberPayment\Edit\AdminMemberPaymentEditController;
use App\Http\Controllers\Admin\MemberPayment\Export\AdminMemberPaymentExportToPayController;
use App\Http\Controllers\Admin\MemberPayment\Import\AdminMemberPaymentImportCommitController;
use App\Http\Controllers\Admin\MemberPayment\Import\AdminMemberPaymentImportPageController;
use App\Http\Controllers\Admin\MemberPayment\Import\AdminMemberPaymentImportPreviewController;
use App\Http\Controllers\Admin\MemberPayment\List\AdminMemberPaymentListController;
use App\Http\Controllers\Admin\MemberPayment\Show\AdminMemberPaymentShowController;
use App\Http\Controllers\Admin\MemberPayment\Store\AdminMemberPaymentStoreController;
use App\Http\Controllers\Admin\MemberPayment\Update\AdminMemberPaymentUpdateController;
use App\Http\Controllers\Admin\MembershipCard\Check\AdminMembershipCardCheckController;
use App\Http\Controllers\Admin\MembershipCard\Create\AdminMembershipCardCreateController;
use App\Http\Controllers\Admin\MembershipCard\Delete\AdminMembershipCardDeleteController;
use App\Http\Controllers\Admin\MembershipCard\List\AdminMembershipCardListController;
use App\Http\Controllers\Admin\MembershipCard\Show\AdminMembershipCardShowController;
use App\Http\Controllers\Admin\MembershipCard\Store\AdminMembershipCardStoreController;
use App\Http\Controllers\Admin\MembershipCard\UploadPdf\AdminMembershipCardUploadPdfController;
use App\Http\Controllers\Admin\MembershipUsage\Create\AdminMembershipUsageCreateController;
use App\Http\Controllers\Admin\MembershipUsage\Delete\AdminMembershipUsageDeleteController;
use App\Http\Controllers\Admin\MembershipUsage\Edit\AdminMembershipUsageEditController;
use App\Http\Controllers\Admin\MembershipUsage\List\AdminMembershipUsageListController;
use App\Http\Controllers\Admin\MembershipUsage\Show\AdminMembershipUsageShowController;
use App\Http\Controllers\Admin\MembershipUsage\Store\AdminMembershipUsageStoreController;
use App\Http\Controllers\Admin\MembershipUsage\Update\AdminMembershipUsageUpdateController;
use App\Http\Controllers\Admin\NationalIdChangeController as AdminNationalIdChangeController;
use App\Http\Controllers\Admin\NewsTicker\Create\AdminNewsTickerCreateController;
use App\Http\Controllers\Admin\NewsTicker\Delete\AdminNewsTickerDeleteController;
use App\Http\Controllers\Admin\NewsTicker\Edit\AdminNewsTickerEditController;
use App\Http\Controllers\Admin\NewsTicker\List\AdminNewsTickerListController;
use App\Http\Controllers\Admin\NewsTicker\Show\AdminNewsTickerShowController;
use App\Http\Controllers\Admin\NewsTicker\Store\AdminNewsTickerStoreController;
use App\Http\Controllers\Admin\NewsTicker\Update\AdminNewsTickerUpdateController;
use App\Http\Controllers\Admin\Offer\Create\AdminOfferCreateController;
use App\Http\Controllers\Admin\Offer\Delete\AdminOfferDeleteController;
use App\Http\Controllers\Admin\Offer\Edit\AdminOfferEditController;
use App\Http\Controllers\Admin\Offer\English\AdminOfferEnglishBulkController;
use App\Http\Controllers\Admin\Offer\English\AdminOfferEnglishFixController;
use App\Http\Controllers\Admin\Offer\List\AdminOfferListController;
use App\Http\Controllers\Admin\Offer\Show\AdminOfferShowController;
use App\Http\Controllers\Admin\Offer\Store\AdminOfferStoreController;
use App\Http\Controllers\Admin\Offer\Update\AdminOfferUpdateController;
use App\Http\Controllers\Admin\Order\BulkStatus\AdminOrderBulkStatusController;
use App\Http\Controllers\Admin\Order\Delete\AdminOrderDeleteController;
use App\Http\Controllers\Admin\Order\Edit\AdminOrderEditController;
use App\Http\Controllers\Admin\Order\Export\AdminOrderExportController;
use App\Http\Controllers\Admin\Order\ForceDelete\AdminOrderForceDeleteController;
use App\Http\Controllers\Admin\Order\List\AdminOrderListController;
use App\Http\Controllers\Admin\Order\Restore\AdminOrderRestoreController;
use App\Http\Controllers\Admin\Order\Ship\AdminAbsPickupLocationsController;
use App\Http\Controllers\Admin\Order\Ship\AdminOrderShipCitiesController;
use App\Http\Controllers\Admin\Order\Ship\AdminOrderShipController;
use App\Http\Controllers\Admin\Order\Ship\AdminOrderShipPageController;
use App\Http\Controllers\Admin\Order\Ship\AdminOrderShipPreviewController;
use App\Http\Controllers\Admin\Order\Show\AdminOrderShowController;
use App\Http\Controllers\Admin\Order\Trash\AdminOrderTrashController;
use App\Http\Controllers\Admin\Order\Update\AdminOrderUpdateController;
use App\Http\Controllers\Admin\Partner\Create\AdminPartnerCreateController;
use App\Http\Controllers\Admin\Partner\Delete\AdminPartnerDeleteController;
use App\Http\Controllers\Admin\Partner\Edit\AdminPartnerEditController;
use App\Http\Controllers\Admin\Partner\List\AdminPartnerListController;
use App\Http\Controllers\Admin\Partner\Show\AdminPartnerShowController;
use App\Http\Controllers\Admin\Partner\Store\AdminPartnerStoreController;
use App\Http\Controllers\Admin\Partner\Update\AdminPartnerUpdateController;
use App\Http\Controllers\Admin\PartnerOffer\Create\AdminPartnerOfferCreateController;
use App\Http\Controllers\Admin\PartnerOffer\Delete\AdminPartnerOfferDeleteController;
use App\Http\Controllers\Admin\PartnerOffer\Edit\AdminPartnerOfferEditController;
use App\Http\Controllers\Admin\PartnerOffer\ForceDelete\AdminPartnerOfferForceDeleteController;
use App\Http\Controllers\Admin\PartnerOffer\List\AdminPartnerOfferListController;
use App\Http\Controllers\Admin\PartnerOffer\Restore\AdminPartnerOfferRestoreController;
use App\Http\Controllers\Admin\PartnerOffer\Show\AdminPartnerOfferShowController;
use App\Http\Controllers\Admin\PartnerOffer\Store\AdminPartnerOfferStoreController;
use App\Http\Controllers\Admin\PartnerOffer\Trash\AdminPartnerOfferTrashController;
use App\Http\Controllers\Admin\PartnerOffer\Update\AdminPartnerOfferUpdateController;
use App\Http\Controllers\Admin\PartnerOfferRequest\Delete\AdminPartnerOfferRequestDeleteController;
use App\Http\Controllers\Admin\PartnerOfferRequest\List\AdminPartnerOfferRequestListController;
use App\Http\Controllers\Admin\PartnerOfferRequest\Show\AdminPartnerOfferRequestShowController;
use App\Http\Controllers\Admin\Product\BulkUpdate\AdminProductBulkUpdateController;
use App\Http\Controllers\Admin\Product\Create\AdminProductCreateController;
use App\Http\Controllers\Admin\Product\Delete\AdminProductDeleteController;
use App\Http\Controllers\Admin\Product\Edit\AdminProductEditController;
use App\Http\Controllers\Admin\Product\English\AdminProductEnglishBulkController;
use App\Http\Controllers\Admin\Product\English\AdminProductEnglishFixController;
use App\Http\Controllers\Admin\Product\Gallery\AdminProductEditorImageUploadController;
use App\Http\Controllers\Admin\Product\List\AdminProductListController;
use App\Http\Controllers\Admin\Product\Seo\AdminProductSeoBulkController;
use App\Http\Controllers\Admin\Product\Seo\AdminProductSeoGenerateController;
use App\Http\Controllers\Admin\Product\Show\AdminProductShowController;
use App\Http\Controllers\Admin\Product\Store\AdminProductStoreController;
use App\Http\Controllers\Admin\Product\Update\AdminProductUpdateController;
use App\Http\Controllers\Admin\ProductType\Create\AdminProductTypeCreateController;
use App\Http\Controllers\Admin\ProductType\Delete\AdminProductTypeDeleteController;
use App\Http\Controllers\Admin\ProductType\Edit\AdminProductTypeEditController;
use App\Http\Controllers\Admin\ProductType\List\AdminProductTypeListController;
use App\Http\Controllers\Admin\ProductType\Show\AdminProductTypeShowController;
use App\Http\Controllers\Admin\ProductType\Store\AdminProductTypeStoreController;
use App\Http\Controllers\Admin\ProductType\Update\AdminProductTypeUpdateController;
use App\Http\Controllers\Admin\Sales\Create\AdminSalesCreateController;
use App\Http\Controllers\Admin\Sales\Delete\AdminSalesDeleteController;
use App\Http\Controllers\Admin\Sales\Edit\AdminSalesEditController;
use App\Http\Controllers\Admin\Sales\Export\AdminSalesExportController;
use App\Http\Controllers\Admin\Sales\Import\AdminSalesImportCommitController;
use App\Http\Controllers\Admin\Sales\Import\AdminSalesImportPageController;
use App\Http\Controllers\Admin\Sales\Import\AdminSalesImportPreviewController;
use App\Http\Controllers\Admin\Sales\Import\AdminSalesImportTemplateController;
use App\Http\Controllers\Admin\Sales\List\AdminSalesListController;
use App\Http\Controllers\Admin\Sales\Show\AdminSalesShowController;
use App\Http\Controllers\Admin\Sales\Store\AdminSalesStoreController;
use App\Http\Controllers\Admin\Sales\Update\AdminSalesUpdateController;
use App\Http\Controllers\Admin\Service\Create\AdminServiceCreateController;
use App\Http\Controllers\Admin\Service\Delete\AdminServiceDeleteController;
use App\Http\Controllers\Admin\Service\Edit\AdminServiceEditController;
use App\Http\Controllers\Admin\Service\List\AdminServiceListController;
use App\Http\Controllers\Admin\Service\Show\AdminServiceShowController;
use App\Http\Controllers\Admin\Service\Store\AdminServiceStoreController;
use App\Http\Controllers\Admin\Service\Update\AdminServiceUpdateController;
use App\Http\Controllers\Admin\ServiceType\Create\AdminServiceTypeCreateController;
use App\Http\Controllers\Admin\ServiceType\Delete\AdminServiceTypeDeleteController;
use App\Http\Controllers\Admin\ServiceType\Edit\AdminServiceTypeEditController;
use App\Http\Controllers\Admin\ServiceType\List\AdminServiceTypeListController;
use App\Http\Controllers\Admin\ServiceType\Show\AdminServiceTypeShowController;
use App\Http\Controllers\Admin\ServiceType\Store\AdminServiceTypeStoreController;
use App\Http\Controllers\Admin\ServiceType\Update\AdminServiceTypeUpdateController;
use App\Http\Controllers\Admin\Setting\Create\AdminSettingCreateController;
use App\Http\Controllers\Admin\Setting\Delete\AdminSettingDeleteController;
use App\Http\Controllers\Admin\Setting\Edit\AdminSettingEditController;
use App\Http\Controllers\Admin\Setting\List\AdminSettingListController;
use App\Http\Controllers\Admin\Setting\Logo\AdminSettingLogoController;
use App\Http\Controllers\Admin\Setting\Show\AdminSettingShowController;
use App\Http\Controllers\Admin\Setting\Store\AdminSettingStoreController;
use App\Http\Controllers\Admin\Setting\Update\AdminSettingUpdateController;
use App\Http\Controllers\Admin\Store\Create\AdminStoreCreateController;
use App\Http\Controllers\Admin\Store\Delete\AdminStoreDeleteController;
use App\Http\Controllers\Admin\Store\Edit\AdminStoreEditController;
use App\Http\Controllers\Admin\Store\List\AdminStoreListController;
use App\Http\Controllers\Admin\Store\Show\AdminStoreShowController;
use App\Http\Controllers\Admin\Store\Store\AdminStoreStoreController;
use App\Http\Controllers\Admin\Store\Update\AdminStoreUpdateController;
use App\Http\Controllers\Admin\StoreCategory\Create\AdminStoreCategoryCreateController;
use App\Http\Controllers\Admin\StoreCategory\Delete\AdminStoreCategoryDeleteController;
use App\Http\Controllers\Admin\StoreCategory\Edit\AdminStoreCategoryEditController;
use App\Http\Controllers\Admin\StoreCategory\List\AdminStoreCategoryListController;
use App\Http\Controllers\Admin\StoreCategory\Show\AdminStoreCategoryShowController;
use App\Http\Controllers\Admin\StoreCategory\Store\AdminStoreCategoryStoreController;
use App\Http\Controllers\Admin\StoreCategory\Update\AdminStoreCategoryUpdateController;
use App\Http\Controllers\Admin\Tag\Create\AdminTagCreateController;
use App\Http\Controllers\Admin\Tag\Delete\AdminTagDeleteController;
use App\Http\Controllers\Admin\Tag\Edit\AdminTagEditController;
use App\Http\Controllers\Admin\Tag\List\AdminTagListController;
use App\Http\Controllers\Admin\Tag\Quick\AdminTagQuickController;
use App\Http\Controllers\Admin\Tag\Show\AdminTagShowController;
use App\Http\Controllers\Admin\Tag\Store\AdminTagStoreController;
use App\Http\Controllers\Admin\Tag\Update\AdminTagUpdateController;
use App\Http\Controllers\Admin\User\Membership\ActiveHistory\AdminUserMembershipActiveHistoryController;
use App\Http\Controllers\Admin\User\Membership\Address\Delete\AdminAddressDeleteController;
use App\Http\Controllers\Admin\User\Membership\Address\Store\AdminAddressStoreController;
use App\Http\Controllers\Admin\User\Membership\Address\Update\AdminAddressUpdateController;
use App\Http\Controllers\Admin\User\Membership\Create\AdminUserMembershipCreateController;
use App\Http\Controllers\Admin\User\Membership\Delete\AdminUserMembershipDeleteController;
use App\Http\Controllers\Admin\User\Membership\Edit\AdminUserMembershipEditController;
use App\Http\Controllers\Admin\User\Membership\Export\AdminUserMembershipExportController;
use App\Http\Controllers\Admin\User\Membership\FamilyMember\Approval\AdminFamilyMemberApprovalController;
use App\Http\Controllers\Admin\User\Membership\FamilyMember\Delete\AdminFamilyMemberDeleteController;
use App\Http\Controllers\Admin\User\Membership\FamilyMember\Store\AdminFamilyMemberStoreController;
use App\Http\Controllers\Admin\User\Membership\FamilyMember\Update\AdminFamilyMemberUpdateController;
use App\Http\Controllers\Admin\User\Membership\ForceDelete\AdminUserMembershipForceDeleteController;
use App\Http\Controllers\Admin\User\Membership\Import\AdminUserMembershipImportCommitController;
use App\Http\Controllers\Admin\User\Membership\Import\AdminUserMembershipImportExportController;
use App\Http\Controllers\Admin\User\Membership\Import\AdminUserMembershipImportPageController;
use App\Http\Controllers\Admin\User\Membership\Import\AdminUserMembershipImportPreviewController;
use App\Http\Controllers\Admin\User\Membership\Import\AdminUserMembershipImportTemplateController;
use App\Http\Controllers\Admin\User\Membership\List\AdminUserMembershipListController;
use App\Http\Controllers\Admin\User\Membership\Logs\AdminUserMembershipLogsController;
use App\Http\Controllers\Admin\User\Membership\Otp\AdminMembershipOtpController;
use App\Http\Controllers\Admin\User\Membership\RemoveTrial\AdminUserMembershipRemoveTrialController;
use App\Http\Controllers\Admin\User\Membership\ExtendTrial\AdminUserMembershipExtendTrialController;
use App\Http\Controllers\Admin\User\Membership\Restore\AdminUserMembershipRestoreController;
use App\Http\Controllers\Admin\User\Membership\Show\AdminUserMembershipShowController;
use App\Http\Controllers\Admin\User\Membership\Store\AdminUserMembershipStoreController;
use App\Http\Controllers\Admin\User\Membership\Trash\AdminUserMembershipTrashController;
use App\Http\Controllers\Admin\User\Membership\Update\AdminUserMembershipUpdateController;
use App\Http\Controllers\Admin\User\Membership\UpdatePassword\AdminUserMembershipUpdatePasswordController;
use App\Http\Controllers\Admin\User\Membership\PasswordSet\AdminUserMembershipPasswordSetController;
use App\Http\Controllers\Admin\Visitor\AdminVisitorController;
use App\Http\Controllers\Api\MembershipNumberController;
use App\Http\Controllers\Guest\MembershipController;
use App\Http\Controllers\Guest\MembershipUsage\GuestMembershipUsageCreateController;
use App\Http\Controllers\Guest\MembershipUsage\GuestMembershipUsageStoreController;
use App\Http\Controllers\Guest\PartnerOfferRequestController;
use Illuminate\Support\Facades\Route;

// There are no public landing pages. "/" sends guests to the login screen and
// authenticated users to their own area. See HomeRedirectController for why the
// `home` route name has to stay in place.
Route::get('/', \App\Http\Controllers\HomeRedirectController::class)->name('home');

// Printable invoice, one parcel or the whole order. The order code is the credential.
Route::get('/invoice/{orderCode}/{shipment?}', \App\Http\Controllers\Invoice\OrderInvoiceController::class)
    ->where('shipment', '[0-9]+')->middleware('throttle:30,1,invoice.show')->name('invoice.show');

// Language switching
Route::get('/lang/{locale}', [\App\Http\Controllers\LanguageController::class, 'switch'])->name('lang.switch');

// Former public marketing pages. They now bounce to "/" so that anyone landing
// on an old link (or an old in-app <Link>) ends up on the login screen while
// logged-in users still reach their own area instead of a 404.
Route::redirect('/about', '/')->name('about');
Route::redirect('/contact-us', '/')->name('contact');
Route::redirect('/partners', '/')->name('partners');
Route::redirect('/partners/{facility}', '/')->name('partners.show');

// Partners JSON list (used by /card-generator.html iframe)
Route::get('/api/partners', \App\Http\Controllers\Api\PartnersListController::class)->name('api.partners.list');

// Guest: submit an offer request (phone number + offer)
Route::post('/partner-offer/{partnerOffer}/request', [PartnerOfferRequestController::class, 'store'])->name('guest.partner-offer.request');

// Guest routes (membership)
Route::post('/membership/lookup', [MembershipController::class, 'lookup'])->name('guest.membership.lookup');
Route::get('/card-back/{cardTemplate}.png', \App\Http\Controllers\CardTemplateBackImageController::class)->name('card-template.back');
Route::get('/membership/{membership}', [MembershipController::class, 'show'])->name('guest.membership.show');
Route::post('/membership/{membership}/subscribe', [MembershipController::class, 'subscribe'])->middleware('throttle:10,1,web.guest.membership.subscribe')->name('guest.membership.subscribe');
Route::get('/membership/{membership}/usage/create', GuestMembershipUsageCreateController::class)->name('guest.membership-usage.create')->middleware(\App\Http\Middleware\EnsureUsageProvider::class);
Route::post('/membership/{membership}/usage', GuestMembershipUsageStoreController::class)->name('guest.membership-usage.store')->middleware(\App\Http\Middleware\EnsureUsageProvider::class);

// Override Jetstream's profile.show route to require the `manage profile`
// permission. Loaded after the Jetstream service provider so this binding wins.
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified', 'permission:manage profile'])
    ->get('/user/profile', [\Laravel\Jetstream\Http\Controllers\Inertia\UserProfileController::class, 'show'])
    ->name('profile.show');

Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'verified', \App\Http\Middleware\EnsureAdminAreaAccess::class, \App\Http\Middleware\ShareUserPermissions::class, \App\Http\Middleware\RedirectBackWhenStaying::class, \App\Http\Middleware\ShrinkUploadedImages::class])->group(function () {
    /* Quick add (Members list button) + the customer-SMS panel (super admin only, checked in the controller). */
    Route::get('/admin/user/membership/quick-add', [\App\Http\Controllers\Admin\QuickAdd\QuickAddMemberController::class, 'create'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add.page');
    Route::post('/admin/user/membership/quick-add', [\App\Http\Controllers\Admin\QuickAdd\QuickAddMemberController::class, 'store'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add');
    Route::get('/admin/user/membership/quick-add/phone-check', [\App\Http\Controllers\Admin\QuickAdd\QuickAddMemberController::class, 'phoneCheck'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add.phone-check');
    Route::get('/admin/user/membership/{user}/quick-added', [\App\Http\Controllers\Admin\QuickAdd\QuickAddAfterController::class, 'done'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add.done');
    Route::get('/admin/user/membership/{user}/whatsapp', [\App\Http\Controllers\Admin\QuickAdd\QuickAddAfterController::class, 'whatsapp'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add.whatsapp');
    Route::post('/admin/user/membership/{user}/extra-phones', [\App\Http\Controllers\Admin\QuickAdd\QuickAddAfterController::class, 'storePhone'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.extra-phones.store');
    Route::delete('/admin/user/membership/{user}/extra-phones/{phone}', [\App\Http\Controllers\Admin\QuickAdd\QuickAddAfterController::class, 'destroyPhone'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->whereNumber('phone')->name('admin.user.membership.extra-phones.destroy');
    Route::get('/admin/user/membership/quick-add/preview', [\App\Http\Controllers\Admin\QuickAdd\QuickAddMemberController::class, 'preview'])->middleware('permission:manage memberships|manage own memberships|manage partner memberships')->name('admin.user.membership.quick-add.preview');
    Route::get('/admin/sms', [\App\Http\Controllers\Admin\QuickAdd\SmsOutboxController::class, 'index'])->name('admin.sms.index');
    Route::put('/admin/sms/toggle', [\App\Http\Controllers\Admin\QuickAdd\SmsOutboxController::class, 'toggle'])->name('admin.sms.toggle');
    Route::post('/admin/sms/send-queued', [\App\Http\Controllers\Admin\QuickAdd\SmsOutboxController::class, 'sendQueued'])->name('admin.sms.send-queued');

    /* Member notes, card deliveries and couriers: gated by their OWN permissions inside the controllers —
       NOT by `manage memberships`, so a viewer or a delivery coordinator can reach them. */
    /* Staff notes about members: all readable, only the author edits / deletes (checked in the controller). */
    Route::get('/admin/member-notes', [\App\Http\Controllers\Admin\MemberNoteController::class, 'index'])->name('admin.member-notes.index');
    Route::get('/admin/member-notes/members', [\App\Http\Controllers\Admin\MemberNoteController::class, 'members'])->name('admin.member-notes.members');
    Route::post('/admin/member-notes', [\App\Http\Controllers\Admin\MemberNoteController::class, 'store'])->name('admin.member-notes.store');
    Route::put('/admin/member-notes/{note}', [\App\Http\Controllers\Admin\MemberNoteController::class, 'update'])->whereNumber('note')->name('admin.member-notes.update');
    Route::delete('/admin/member-notes/{note}', [\App\Http\Controllers\Admin\MemberNoteController::class, 'destroy'])->whereNumber('note')->name('admin.member-notes.destroy');
    /* Card hand-overs to members + the couriers who make them (permissions checked in the controllers). */
    Route::get('/admin/card-deliveries', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'index'])->name('admin.card-deliveries.index');
    Route::post('/admin/card-deliveries', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'store'])->name('admin.card-deliveries.store');
    Route::post('/admin/card-deliveries/{delivery}', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'update'])->whereNumber('delivery')->name('admin.card-deliveries.update');
    Route::delete('/admin/card-deliveries/{delivery}', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'destroy'])->whereNumber('delivery')->name('admin.card-deliveries.destroy');
    Route::delete('/admin/card-deliveries/{delivery}/photos/{media}', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'removePhoto'])->whereNumber(['delivery', 'media'])->name('admin.card-deliveries.photos.destroy');
    Route::post('/admin/card-deliveries/{delivery}/notes', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'addNote'])->whereNumber('delivery')->name('admin.card-deliveries.notes.store');
    Route::put('/admin/card-delivery-notes/{note}', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'updateNote'])->whereNumber('note')->name('admin.card-delivery-notes.update');
    Route::delete('/admin/card-delivery-notes/{note}', [\App\Http\Controllers\Admin\CardDeliveryController::class, 'destroyNote'])->whereNumber('note')->name('admin.card-delivery-notes.destroy');
    Route::get('/admin/delivery-couriers', [\App\Http\Controllers\Admin\DeliveryCourierController::class, 'index'])->name('admin.delivery-couriers.index');
    Route::post('/admin/delivery-couriers', [\App\Http\Controllers\Admin\DeliveryCourierController::class, 'store'])->name('admin.delivery-couriers.store');
    Route::put('/admin/delivery-couriers/{courier}', [\App\Http\Controllers\Admin\DeliveryCourierController::class, 'update'])->whereNumber('courier')->name('admin.delivery-couriers.update');
    Route::delete('/admin/delivery-couriers/{courier}', [\App\Http\Controllers\Admin\DeliveryCourierController::class, 'destroy'])->whereNumber('courier')->name('admin.delivery-couriers.destroy');

    // Dashboard (any admin-area role)
    Route::get('/admin/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin', [DashboardController::class, 'index'])->name('admin');

    // ---- Bulk / cross-cutting membership tools (manage memberships only) ----
    // Trash/restore/force-delete, contact messages, export, and import operate
    // across the whole dataset, so they require the broader permission.
    Route::middleware('permission:manage memberships')->group(function () {
        Route::get('/admin/user/membership/import', AdminUserMembershipImportPageController::class)->name('admin.user.membership.import.page');
        Route::post('/admin/user/membership/import/preview', AdminUserMembershipImportPreviewController::class)->name('admin.user.membership.import.preview');
        Route::post('/admin/user/membership/import/commit', AdminUserMembershipImportCommitController::class)->name('admin.user.membership.import.commit');
        Route::get('/admin/user/membership/import/template', AdminUserMembershipImportTemplateController::class)->name('admin.user.membership.import.template');
        Route::get('/admin/user/membership/import/export', AdminUserMembershipImportExportController::class)->name('admin.user.membership.import.export');
    });

    // ---- Contact messages (the enquiry inbox: this site's contact form and
    // the Deilar storefront's contact, card-popup and join forms) ----
    // Writes need the dedicated `manage contact messages`. `manage memberships`
    // is kept alongside it so the admins who could already work the inbox
    // before it had a permission of its own do not lose it.
    Route::middleware('permission:manage contact messages|manage memberships')->group(function () {
        Route::get('/admin/contact-messages/export', [AdminContactMessageController::class, 'export'])->name('admin.contact-messages.export');
        Route::put('/admin/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'update'])->name('admin.contact-messages.update');
        Route::delete('/admin/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'destroy'])->name('admin.contact-messages.destroy');
        Route::post('/admin/contact-messages/bulk-update', [AdminContactMessageController::class, 'bulkUpdate'])->name('admin.contact-messages.bulk-update');
        Route::post('/admin/national-id-changes/{change}/approve', [AdminNationalIdChangeController::class, 'approve'])->name('admin.national-id-changes.approve');
        Route::post('/admin/national-id-changes/{change}/reject', [AdminNationalIdChangeController::class, 'reject'])->name('admin.national-id-changes.reject');
    });

    // Read side: whoever can manage them can obviously read them, plus the
    // read-only `view contact messages` the viewer role carries.
    Route::middleware('permission:manage contact messages|manage memberships|view contact messages')->group(function () {
        Route::get('/admin/contact-messages', [AdminContactMessageController::class, 'index'])->name('admin.contact-messages.index');
        Route::get('/admin/contact-messages/{contactMessage}', [AdminContactMessageController::class, 'show'])->name('admin.contact-messages.show');
        Route::get('/admin/national-id-changes/{change}/{side}', [AdminNationalIdChangeController::class, 'image'])->name('admin.national-id-changes.image');
    });

    // ---- Card Templates (reusable card designs backing every generated card) ----
    // IMPORTANT: the static /statuses and /layout-defaults routes MUST come
    // before the wildcard /{cardTemplate} route.
    // Writes first, so /create and /{cardTemplate}/edit are matched before the
    // read group's /{cardTemplate} wildcard.
    Route::middleware('permission:manage card templates')->group(function () {
        Route::get('/admin/card-templates/create', \App\Http\Controllers\Admin\CardTemplate\Edit\AdminCardTemplateEditController::class)
            ->name('admin.card-templates.create');
        Route::get('/admin/card-templates/{cardTemplate}/edit', \App\Http\Controllers\Admin\CardTemplate\Edit\AdminCardTemplateEditController::class)
            ->name('admin.card-templates.edit');

        Route::get('/admin/card-templates/{cardTemplate}/back', \App\Http\Controllers\Admin\CardTemplate\Back\AdminCardTemplateBackPageController::class)
            ->name('admin.card-templates.back.edit');
        Route::post('/api/card-templates/{cardTemplate}/back', \App\Http\Controllers\Admin\CardTemplate\Back\AdminCardTemplateBackController::class)
            ->name('admin.card-templates.back');
        Route::post('/api/card-templates/{cardTemplate}/duplicate', \App\Http\Controllers\Admin\CardTemplate\Duplicate\AdminCardTemplateDuplicateController::class)
            ->name('admin.card-templates.duplicate');
        Route::post('/api/card-templates', \App\Http\Controllers\Admin\CardTemplate\Store\AdminCardTemplateStoreController::class)
            ->name('admin.card-templates.store');
        Route::post('/api/card-templates/{cardTemplate}', \App\Http\Controllers\Admin\CardTemplate\Update\AdminCardTemplateUpdateController::class)
            ->name('admin.card-templates.update');
        Route::delete('/api/card-templates/{cardTemplate}', \App\Http\Controllers\Admin\CardTemplate\Delete\AdminCardTemplateDeleteController::class)
            ->name('admin.card-templates.destroy');
    });

    Route::middleware('permission:manage card templates')->group(function () {
        Route::get('/admin/patch-designs', [\App\Http\Controllers\Admin\PatchDesign\AdminPatchDesignController::class, 'index'])->name('admin.patch-designs.index');
        Route::post('/api/patch-designs/defaults', [\App\Http\Controllers\Admin\PatchDesign\AdminPatchDesignController::class, 'setDefault'])->name('admin.patch-designs.defaults');
        Route::post('/api/patch-designs/move', [\App\Http\Controllers\Admin\PatchDesign\AdminPatchDesignController::class, 'move'])->name('admin.patch-designs.move');
    });

    Route::middleware('permission:manage card templates|view card templates')->group(function () {
        Route::get('/admin/card-templates', \App\Http\Controllers\Admin\CardTemplate\Index\AdminCardTemplateIndexController::class)
            ->name('admin.card-templates.index');
        Route::get('/admin/card-templates/{cardTemplate}', \App\Http\Controllers\Admin\CardTemplate\Show\AdminCardTemplatePageController::class)
            ->name('admin.card-templates.show');

        Route::get('/api/card-templates/statuses', \App\Http\Controllers\Admin\CardTemplate\Meta\AdminCardTemplateStatusesController::class)
            ->name('admin.card-templates.statuses');
        Route::get('/api/card-templates/layout-defaults', \App\Http\Controllers\Admin\CardTemplate\Meta\AdminCardTemplateLayoutDefaultsController::class)
            ->name('admin.card-templates.layout-defaults');
        Route::get('/api/card-templates', \App\Http\Controllers\Admin\CardTemplate\List\AdminCardTemplateListController::class)
            ->name('admin.card-templates.list');
        // The layout editor reads one template as JSON; the page above renders
        // the same record for a human.
        Route::get('/api/card-templates/{cardTemplate}', \App\Http\Controllers\Admin\CardTemplate\Show\AdminCardTemplateShowController::class)
            ->name('admin.card-templates.api.show');
    });

    // ---- Membership Card Patches (batch generation) ----
    // Permissions split into view/create pairs. Row-level filtering is enforced
    // inside each controller via ScopesByMembershipCardCreator.
    // IMPORTANT: static /create route MUST come before the wildcard /{card} route.
    Route::middleware('permission:create membership card patches|create own membership card patches|create partner membership card patches')->group(function () {
        Route::get('/admin/membership-card-patches/create', AdminMembershipCardCreateController::class)->name('admin.membership-card-patches.create');
        Route::get('/admin/membership-card-patches/check', AdminMembershipCardCheckController::class)->name('admin.membership-card-patches.check');
        Route::post('/admin/membership-card-patches', AdminMembershipCardStoreController::class)->name('admin.membership-card-patches.store');
    });
    Route::middleware('permission:view membership card patches|view own membership card patches|view partner membership card patches')->group(function () {
        Route::get('/admin/membership-card-patches', AdminMembershipCardListController::class)->name('admin.membership-card-patches.list');
        Route::get('/admin/membership-card-patches/{card}', AdminMembershipCardShowController::class)->name('admin.membership-card-patches.show');
        Route::get('/admin/membership-card-patches/{card}/sheet-exports/{name}', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetExportController::class, 'file'])->name('admin.membership-card-patches.sheet-exports.file');
        Route::get('/admin/membership-card-patches/{card}/excel', \App\Http\Controllers\Admin\MembershipCard\Export\AdminMembershipCardExcelController::class)->name('admin.membership-card-patches.excel');
        Route::get('/admin/membership-card-patches/{card}/print-pages', [\App\Http\Controllers\Admin\MembershipCard\PrintPages\AdminMembershipCardPrintPagesController::class, 'show'])->name('admin.membership-card-patches.print-pages');
        Route::get('/admin/membership-card-patches/{card}/sheet', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetController::class, 'show'])->name('admin.membership-card-patches.sheet');
    });
    Route::middleware('permission:view membership card patches|view own membership card patches|view partner membership card patches|create membership card patches|create own membership card patches|create partner membership card patches')->group(function () {
        Route::get('/admin/card-sheets', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'index'])->name('admin.card-sheets.index');
        Route::get('/admin/card-sheets/{sheet}/edit', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'edit'])->name('admin.card-sheets.edit');
    });
    Route::middleware('permission:create membership card patches|create own membership card patches|create partner membership card patches')->group(function () {
        Route::post('/admin/card-sheets', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'store'])->name('admin.card-sheets.store');
        Route::post('/admin/card-sheets/{sheet}/make-default', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'makeDefault'])->name('admin.card-sheets.make-default');
        Route::post('/admin/card-sheets/{sheet}/duplicate', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'duplicate'])->name('admin.card-sheets.duplicate');
        Route::post('/admin/card-sheets/cut-frame', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'cutFrame'])->name('admin.card-sheets.cut-frame');
        Route::put('/admin/card-sheets/{sheet}', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'update'])->name('admin.card-sheets.update');
        Route::delete('/admin/card-sheets/{sheet}', [\App\Http\Controllers\Admin\MembershipCard\Sheets\AdminCardSheetsController::class, 'destroy'])->name('admin.card-sheets.destroy');
    });
    Route::middleware('permission:create membership card patches|create own membership card patches|create partner membership card patches')->group(function () {
        Route::post('/admin/membership-card-patches/{card}/pdf', AdminMembershipCardUploadPdfController::class)->name('admin.membership-card-patches.upload-pdf');
        Route::post('/admin/membership-card-patches/{card}/sheet-exports/check', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetExportController::class, 'check'])->name('admin.membership-card-patches.sheet-exports.check');
        Route::post('/admin/membership-card-patches/{card}/sheet-exports', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetExportController::class, 'store'])->name('admin.membership-card-patches.sheet-exports.store');
        Route::post('/admin/membership-card-patches/{card}/template', [\App\Http\Controllers\Admin\MembershipCard\Template\AdminMembershipCardTemplateController::class, 'update'])->name('admin.membership-card-patches.template.update');
        Route::post('/admin/membership-card-patches/{card}/sheet', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetController::class, 'save'])->name('admin.membership-card-patches.sheet.save');
        Route::post('/admin/membership-card-patches/{card}/sheet-cut-frame', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetController::class, 'saveCutFrame'])->name('admin.membership-card-patches.sheet.cut-frame');
        Route::post('/admin/membership-card-patches/{card}/print-pages/mark', [\App\Http\Controllers\Admin\MembershipCard\PrintPages\AdminMembershipCardPrintPagesController::class, 'mark'])->name('admin.membership-card-patches.print-pages.mark');
        Route::post('/admin/membership-card-patches/{card}/print-pages/undo', [\App\Http\Controllers\Admin\MembershipCard\PrintPages\AdminMembershipCardPrintPagesController::class, 'undo'])->name('admin.membership-card-patches.print-pages.undo');
        Route::post('/admin/membership-card-patches/{card}/sheet-templates', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetController::class, 'storeTemplate'])->name('admin.membership-card-patches.sheet.templates.store');
        Route::delete('/admin/membership-card-patches/{card}/sheet-templates/{template}', [\App\Http\Controllers\Admin\MembershipCard\Sheet\AdminMembershipCardSheetController::class, 'destroyTemplate'])->name('admin.membership-card-patches.sheet.templates.destroy');
        Route::post('/admin/membership-card-patches/bulk-delete', [\App\Http\Controllers\Admin\MembershipCard\Delete\AdminMembershipCardBulkDeleteController::class, '__invoke'])->name('admin.membership-card-patches.bulk-destroy');
        Route::delete('/admin/membership-card-patches/{card}/numbers', \App\Http\Controllers\Admin\MembershipCard\Delete\AdminMembershipCardNumberDeleteController::class)->name('admin.membership-card-patches.numbers.destroy');
        Route::delete('/admin/membership-card-patches/{card}', AdminMembershipCardDeleteController::class)->name('admin.membership-card-patches.destroy');
    });

    // ---- Membership CRUD (manage memberships, manage own memberships, or manage partner memberships) ----
    // Row-level filtering (creator-scoped or partner-scoped) is enforced inside
    // each controller via ScopesByMembershipCreator.
    Route::middleware('permission:manage memberships|manage own memberships|manage partner memberships')->group(function () {
        // User Membership Management, write side. The list/show/logs routes
        // live in the read group below so `view memberships` reaches them.
        // /create and /export are registered here, ahead of that group's
        // /{user} wildcard, so their static segments win the match.
        Route::get('/admin/user/membership/create', AdminUserMembershipCreateController::class)->name('admin.user.membership.create');
        Route::post('/admin/user/membership', AdminUserMembershipStoreController::class)->name('admin.user.membership.store');
        Route::get('/admin/user/membership/export', AdminUserMembershipExportController::class)->name('admin.user.membership.export');
        Route::post('/admin/user/membership/{user}/restore', AdminUserMembershipRestoreController::class)->name('admin.user.membership.restore');
        Route::delete('/admin/user/membership/{user}/force-delete', AdminUserMembershipForceDeleteController::class)->name('admin.user.membership.force-delete');

        /* The storefront login's code policy. Ahead of the /{user} wildcard
           below for the same reason /create and /export are: otherwise `otp`
           is read as a member's key and this is never reachable.

           `manage settings` rather than this group's permission, and so
           registered with its own middleware: turning SMS off weakens the
           login for every member at once, which is a settings decision, not
           membership administration. Giving ONE member a fixed code is the
           latter, and stays in this group. */
        Route::put('/admin/user/membership/otp', [AdminMembershipOtpController::class, 'site'])
            ->middleware('permission:manage settings')
            ->name('admin.user.membership.otp.site');
        Route::put('/admin/user/membership/otp/master', [AdminMembershipOtpController::class, 'master'])
            ->middleware('permission:manage settings')
            ->name('admin.user.membership.otp.master');
        Route::put('/admin/user/membership/{user}/otp', [AdminMembershipOtpController::class, 'member'])->name('admin.user.membership.otp.member');

        Route::get('/admin/user/membership/{user}/edit', AdminUserMembershipEditController::class)->name('admin.user.membership.edit');
        Route::put('/admin/user/membership/{user}', AdminUserMembershipUpdateController::class)->name('admin.user.membership.update');
        Route::put('/admin/user/membership/{user}/password', AdminUserMembershipUpdatePasswordController::class)->name('admin.user.membership.password.update');
        Route::put('/admin/user/membership/{user}/password-set', AdminUserMembershipPasswordSetController::class)->name('admin.user.membership.password-set.update');
        Route::post('/admin/user/membership/{user}/remove-trial', AdminUserMembershipRemoveTrialController::class)->name('admin.user.membership.remove-trial');
        Route::post('/admin/user/membership/{user}/trial/extend', AdminUserMembershipExtendTrialController::class)->name('admin.user.membership.trial.extend');
        Route::delete('/admin/user/membership/{user}', AdminUserMembershipDeleteController::class)->name('admin.user.membership.destroy');

        // Membership number helpers (called from the admin form via axios).
        // Registered under web.php so they share the admin session/auth stack;
        // routes/api.php has no session middleware in Laravel 11 by default.
        Route::get('/api/membership-number/check', [MembershipNumberController::class, 'check'])
            ->name('admin.membership-number.check');
        Route::post('/api/membership-number/release', [MembershipNumberController::class, 'release'])
            ->name('admin.membership-number.release');
        Route::get('/api/member-field/check', [MembershipNumberController::class, 'checkField'])
            ->name('admin.member-field.check');
        Route::post('/api/member-field/phone/release', [MembershipNumberController::class, 'releasePhone'])
            ->name('admin.member-phone.release');
        Route::get('/api/membership-number/generate', [MembershipNumberController::class, 'generateUnique'])
            ->name('admin.membership-number.generate');

        // Card generator (dashboard page) + partner card-layout persistence.
        // The page is grouped with the writes it performs: on its own it is a
        // dead end, since every save behind it needs a manage permission.
        Route::get('/admin/card-generator', \App\Http\Controllers\Admin\CardGenerator\AdminCardGeneratorController::class)
            ->name('admin.card-generator');
        Route::patch('/api/partners/{partner}/card-layout', \App\Http\Controllers\Api\PartnerCardLayoutController::class)
            ->name('admin.partners.card-layout');
        Route::patch('/api/memberships/{membershipNumber}/card-data', \App\Http\Controllers\Api\MembershipCardDataUpdateController::class)
            ->name('admin.memberships.card-data');
        Route::post('/api/memberships/{membershipNumber}/card-layout', \App\Http\Controllers\Api\CardLayoutController::class)
            ->name('admin.memberships.card-layout');

        // Family Member Management
        /* Membership payments: the receipts and cash collections customer services must check, and every Paymob attempt. */
        Route::get('/admin/subscription', [\App\Http\Controllers\Admin\MembershipSubscriptionController::class, 'index'])->middleware('permission:manage memberships')->name('admin.subscription.index');
        Route::post('/admin/subscription/{subscription}/confirm', [\App\Http\Controllers\Admin\MembershipSubscriptionController::class, 'confirm'])->whereNumber('subscription')->middleware('permission:manage memberships')->name('admin.subscription.confirm');
        Route::post('/admin/subscription/{subscription}/reject', [\App\Http\Controllers\Admin\MembershipSubscriptionController::class, 'reject'])->whereNumber('subscription')->middleware('permission:manage memberships')->name('admin.subscription.reject');

        /* Loyalty points: the quiz badges (what earns them, what they pay, who holds them) and points given by hand. */
        Route::middleware('permission:manage memberships')->prefix('admin/loyalty')->name('admin.loyalty.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'index'])->name('index');
            Route::post('/badges', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'storeBadge'])->name('badges.store');
            Route::put('/badges/{definition}', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'updateBadge'])->whereNumber('definition')->name('badges.update');
            Route::get('/badges/{definition}/holders', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'holders'])->whereNumber('definition')->name('badges.holders');
            Route::post('/grants', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'grant'])->name('grants.store');
            Route::post('/wallet', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'adjustWallet'])->name('wallet.adjust');
            Route::post('/transfer', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'transfer'])->name('transfer');
            Route::post('/convert', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'convertPoints'])->name('convert');
            Route::get('/members/{user}/ledger', [\App\Http\Controllers\Admin\QuizLoyaltyController::class, 'ledger'])->whereNumber('user')->name('members.ledger');
        });
        /* Wallet cash-outs to Vodafone Cash: top admin only (checked in the controller). */
        Route::get('/admin/withdrawals', [\App\Http\Controllers\Admin\WalletWithdrawalController::class, 'index'])->name('admin.withdrawals.index');
        Route::post('/admin/withdrawals/{withdrawal}/approve', [\App\Http\Controllers\Admin\WalletWithdrawalController::class, 'approve'])->name('admin.withdrawals.approve');
        Route::post('/admin/withdrawals/{withdrawal}/reject', [\App\Http\Controllers\Admin\WalletWithdrawalController::class, 'reject'])->name('admin.withdrawals.reject');
        Route::post('/admin/withdrawals/{withdrawal}/refresh', [\App\Http\Controllers\Admin\WalletWithdrawalController::class, 'refresh'])->name('admin.withdrawals.refresh');
        /* An admin enters a referral code for a member (previewed, then confirmed). */
        Route::get('/admin/user/membership/{user}/referral', [\App\Http\Controllers\Admin\MemberReferralEntryController::class, 'show'])->whereNumber('user')->middleware('permission:manage memberships')->name('admin.member.referral.show');
        Route::post('/admin/user/membership/{user}/referral', [\App\Http\Controllers\Admin\MemberReferralEntryController::class, 'store'])->whereNumber('user')->middleware('permission:manage memberships')->name('admin.member.referral.store');
        /* Referrals: who brought whom, who paid, what each side got. Read only. */
        Route::get('/admin/referrals', [\App\Http\Controllers\Admin\ReferralController::class, 'index'])->middleware('permission:manage memberships')->name('admin.referrals.index');
        /* Promo codes: the codes, the main switch, who used them and every refused try. */
        Route::middleware('permission:manage promo codes')->prefix('admin/promo-codes')->name('admin.promo-codes.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PromoCodeController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Admin\PromoCodeController::class, 'create'])->name('create');
            Route::get('/export', [\App\Http\Controllers\Admin\PromoCodeController::class, 'export'])->name('export');
            Route::post('/', [\App\Http\Controllers\Admin\PromoCodeController::class, 'store'])->name('store');
            Route::post('/enabled', [\App\Http\Controllers\Admin\PromoCodeController::class, 'enabled'])->name('enabled');
            Route::get('/{promoCode}', [\App\Http\Controllers\Admin\PromoCodeController::class, 'show'])->whereNumber('promoCode')->name('show');
            Route::get('/{promoCode}/edit', [\App\Http\Controllers\Admin\PromoCodeController::class, 'edit'])->whereNumber('promoCode')->name('edit');
            Route::put('/{promoCode}', [\App\Http\Controllers\Admin\PromoCodeController::class, 'update'])->whereNumber('promoCode')->name('update');
            Route::post('/{promoCode}/toggle', [\App\Http\Controllers\Admin\PromoCodeController::class, 'toggle'])->whereNumber('promoCode')->name('toggle');
            Route::delete('/{promoCode}', [\App\Http\Controllers\Admin\PromoCodeController::class, 'destroy'])->whereNumber('promoCode')->name('destroy');
        });

        /* Everything an admin gave or took (loyalty points + wallet money): its own page, apart from /admin/loyalty. */
        Route::get('/admin/points-wallet-log', [\App\Http\Controllers\Admin\LoyaltyAdjustmentLogController::class, 'index'])->middleware('permission:manage memberships')->name('admin.points-wallet-log');
        // Extra physical / soft cards of ONE member (primary or relative): same number or a different one.
        Route::post('/admin/member-extra-cards', [\App\Http\Controllers\Admin\User\Membership\ExtraCard\AdminMemberExtraCardController::class, 'store'])->name('admin.member-extra-cards.store');
        Route::put('/admin/member-extra-cards/{card}', [\App\Http\Controllers\Admin\User\Membership\ExtraCard\AdminMemberExtraCardController::class, 'update'])->whereNumber('card')->name('admin.member-extra-cards.update');
        Route::delete('/admin/member-extra-cards/{card}', [\App\Http\Controllers\Admin\User\Membership\ExtraCard\AdminMemberExtraCardController::class, 'destroy'])->whereNumber('card')->name('admin.member-extra-cards.destroy');
        Route::post('/admin/user/membership/{user}/{membership}/family-member', AdminFamilyMemberStoreController::class)->name('admin.user.membership.family-member.store');
        Route::put('/admin/user/membership/{user}/{membership}/family-member/{familyMember}', AdminFamilyMemberUpdateController::class)->name('admin.user.membership.family-member.update');
        Route::delete('/admin/user/membership/{user}/{membership}/family-member/{familyMember}', AdminFamilyMemberDeleteController::class)->name('admin.user.membership.family-member.destroy');
        Route::post('/admin/user/membership/{user}/{membership}/family-member/{familyMember}/payment', \App\Http\Controllers\Admin\User\Membership\FamilyMember\Payment\AdminFamilyMemberPaymentController::class)->name('admin.user.membership.family-member.payment');
        Route::post('/admin/user/membership/{user}/{membership}/family-member/{familyMember}/approve', [AdminFamilyMemberApprovalController::class, 'approve'])->name('admin.user.membership.family-member.approve');
        Route::post('/admin/user/membership/{user}/{membership}/family-member/{familyMember}/reject', [AdminFamilyMemberApprovalController::class, 'reject'])->name('admin.user.membership.family-member.reject');
        Route::get('/admin/user/membership/{user}/{membership}/family-member/{familyMember}/id/{side}', [AdminFamilyMemberApprovalController::class, 'document'])->whereIn('side', ['front', 'back'])->name('admin.user.membership.family-member.id');

        // Address Management
        Route::post('/admin/user/membership/{user}/{membership}/address', AdminAddressStoreController::class)->name('admin.user.membership.address.store');
        Route::put('/admin/user/membership/{user}/{membership}/address/{address}', AdminAddressUpdateController::class)->name('admin.user.membership.address.update');
        Route::delete('/admin/user/membership/{user}/{membership}/address/{address}', AdminAddressDeleteController::class)->name('admin.user.membership.address.destroy');
    });

    // ---- Membership read screens ----
    // Reachable by the manage/own/partner trio above and by `view memberships`.
    // Row-level scoping still runs inside each controller, so an own/partner
    // admin sees their slice; a plain viewer is unscoped and sees every row.
    // /trash is listed before /{user} so the wildcard does not swallow it.
    Route::middleware('permission:manage memberships|manage own memberships|manage partner memberships|view memberships')->group(function () {
        Route::get('/admin/user/membership', AdminUserMembershipListController::class)->name('admin.user.membership.list');
        Route::get('/admin/user/membership/trash', AdminUserMembershipTrashController::class)->name('admin.user.membership.trash');
        Route::get('/admin/user/membership/print-cards', \App\Http\Controllers\Admin\User\Membership\PrintCards\AdminMembershipPrintCardsSelectController::class)->name('admin.user.membership.print-cards');
        Route::get('/admin/user/membership/print-cards/sheet', [\App\Http\Controllers\Admin\User\Membership\PrintCards\AdminMembershipPrintCardsSheetController::class, 'page'])->name('admin.user.membership.print-cards.sheet');
        Route::post('/admin/user/membership/print-cards/data', [\App\Http\Controllers\Admin\User\Membership\PrintCards\AdminMembershipPrintCardsSheetController::class, 'data'])->name('admin.user.membership.print-cards.data');
        Route::get('/admin/user/membership/{user}', AdminUserMembershipShowController::class)->name('admin.user.membership.show');
        Route::get('/admin/user/membership/{user}/logs', AdminUserMembershipLogsController::class)->name('admin.user.membership.logs');
        Route::get('/admin/user/membership/{user}/trials', \App\Http\Controllers\Admin\User\Membership\Trials\AdminUserMembershipTrialsController::class)->name('admin.user.membership.trials');
        Route::get('/admin/user/membership/{user}/active-history', AdminUserMembershipActiveHistoryController::class)->name('admin.user.membership.active-history');

    });

    // ---- Active status history (view-only) ----
    // Top-level rather than nested under the membership group: its own
    // permission is the whole gate, so a read-only account can hold it alone.
    Route::get('/admin/active-history', AdminActiveHistoryController::class)
        ->middleware('permission:'.\App\Enums\User\UserPermissionEnum::VIEW_MEMBER_ACTIVE_HISTORIES)
        ->name('admin.active-history.list');

    // ---- Membership Usage Management (manage membership usages OR manage own membership usages) ----
    // Gated separately from the memberships area so an admin can be granted
    // usage-only access without also seeing every membership record.
    Route::middleware('permission:manage membership usages|manage own membership usages')->group(function () {
        Route::get('/admin/membership-usage/create', AdminMembershipUsageCreateController::class)->name('admin.membership-usage.create');
        Route::post('/admin/membership-usage', AdminMembershipUsageStoreController::class)->name('admin.membership-usage.store');
        Route::get('/admin/membership-usage/{membershipUsage}/edit', AdminMembershipUsageEditController::class)->name('admin.membership-usage.edit');
        Route::put('/admin/membership-usage/{membershipUsage}', AdminMembershipUsageUpdateController::class)->name('admin.membership-usage.update');
        Route::delete('/admin/membership-usage/{membershipUsage}', AdminMembershipUsageDeleteController::class)->name('admin.membership-usage.destroy');
    });
    Route::middleware('permission:manage membership usages|manage own membership usages|view membership usages')->group(function () {
        Route::get('/admin/membership-usage', AdminMembershipUsageListController::class)->name('admin.membership-usage.list');
        Route::get('/admin/membership-usage/{membershipUsage}', AdminMembershipUsageShowController::class)->name('admin.membership-usage.show');
    });

    // ---- Member Payment Management (manage member payments OR manage own member payments) ----
    Route::middleware('permission:manage member payments|manage own member payments|manage partner member payments')->group(function () {
        // Export/import must come BEFORE /{memberPayment} so static segments don't get caught.
        Route::get('/admin/member-payment/export-to-pay', AdminMemberPaymentExportToPayController::class)->name('admin.member-payment.export-to-pay');
        Route::get('/admin/member-payment/import', AdminMemberPaymentImportPageController::class)->name('admin.member-payment.import.page');
        Route::post('/admin/member-payment/import/preview', AdminMemberPaymentImportPreviewController::class)->name('admin.member-payment.import.preview');
        Route::post('/admin/member-payment/import/commit', AdminMemberPaymentImportCommitController::class)->name('admin.member-payment.import.commit');
        Route::get('/admin/member-payment/create', AdminMemberPaymentCreateController::class)->name('admin.member-payment.create');
        Route::post('/admin/member-payment', AdminMemberPaymentStoreController::class)->name('admin.member-payment.store');
        Route::get('/admin/member-payment/{memberPayment}/edit', AdminMemberPaymentEditController::class)->name('admin.member-payment.edit');
        Route::put('/admin/member-payment/{memberPayment}', AdminMemberPaymentUpdateController::class)->name('admin.member-payment.update');
        Route::delete('/admin/member-payment/{memberPayment}', AdminMemberPaymentDeleteController::class)->name('admin.member-payment.destroy');
    });
    Route::middleware('permission:manage member payments|manage own member payments|manage partner member payments|view member payments')->group(function () {
        Route::get('/admin/member-payment', AdminMemberPaymentListController::class)->name('admin.member-payment.list');
        Route::get('/admin/member-payment/{memberPayment}', AdminMemberPaymentShowController::class)->name('admin.member-payment.show');
    });

    // ---- Facility management (manage facilities OR manage own facilities) ----
    Route::middleware('permission:manage facilities|manage own facilities')->group(function () {
        Route::get('/admin/facility/create', AdminFacilityCreateController::class)->name('admin.facility.create');
        Route::post('/admin/facility', AdminFacilityStoreController::class)->name('admin.facility.store');
        // Import/export must come BEFORE /{facility} so /export, /import, etc. don't get caught.
        Route::get('/admin/facility/export', AdminFacilityExportController::class)->name('admin.facility.export');
        Route::get('/admin/facility/import', AdminFacilityImportPageController::class)->name('admin.facility.import.page');
        Route::post('/admin/facility/import/preview', AdminFacilityImportPreviewController::class)->name('admin.facility.import.preview');
        Route::post('/admin/facility/import/commit', AdminFacilityImportCommitController::class)->name('admin.facility.import.commit');
        // Site-to-site migration: a lossless package (data + image files) rather
        // than the human-readable xlsx report above.
        Route::get('/admin/facility/migration', AdminFacilityMigrationPageController::class)->name('admin.facility.migration.page');
        Route::get('/admin/facility/migration/export', AdminFacilityMigrationExportController::class)->name('admin.facility.migration.export');
        Route::get('/admin/facility/migration/export/plan', [AdminFacilityMigrationExportController::class, 'plan'])->name('admin.facility.migration.export.plan');
        Route::get('/admin/facility/migration/template/example', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationTemplateController::class, 'example'])->name('admin.facility.migration.template.example');
        Route::get('/admin/facility/migration/template/blank', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationTemplateController::class, 'blank'])->name('admin.facility.migration.template.blank');
        Route::get('/admin/facility/migration/template/zip/example', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationTemplateController::class, 'zipExample'])->name('admin.facility.migration.template.zip.example');
        Route::get('/admin/facility/migration/template/zip/blank', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationTemplateController::class, 'zipBlank'])->name('admin.facility.migration.template.zip.blank');
        // Packages this site exported (and any dropped in over FTP) stay in
        // storage/app/facility-migration and can be imported straight from there.
        Route::get('/admin/facility/migration/packages', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationPackagesController::class, 'index'])->name('admin.facility.migration.packages.index');
        Route::get('/admin/facility/migration/packages/download', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationPackagesController::class, 'download'])->name('admin.facility.migration.packages.download');
        Route::delete('/admin/facility/migration/packages', [\App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationPackagesController::class, 'destroy'])->name('admin.facility.migration.packages.destroy');
        // The restore runs as a session the browser steps through, so neither the
        // request nor the progress bar has to survive the whole package at once.
        Route::post('/admin/facility/migration/inspect', [AdminFacilityMigrationImportController::class, 'inspect'])->name('admin.facility.migration.inspect');
        Route::post('/admin/facility/migration/preview', [AdminFacilityMigrationImportController::class, 'preview'])->name('admin.facility.migration.preview');
        // The same preview, streamed line by line so the screen can show how far
        // through a big package it is instead of a spinner.
        Route::post('/admin/facility/migration/preview/stream', [AdminFacilityMigrationImportController::class, 'previewStream'])->name('admin.facility.migration.preview.stream');
        Route::post('/admin/facility/migration/edit', [AdminFacilityMigrationImportController::class, 'edit'])->name('admin.facility.migration.edit');
        // Recompute the new/already-here match for a facility edited in the preview.
        Route::post('/admin/facility/migration/rematch', [AdminFacilityMigrationImportController::class, 'rematch'])->name('admin.facility.migration.rematch');
        // The pictures a package carries, shown on the preview before anything
        // is written. They live only inside the open session's extraction.
        Route::get('/admin/facility/migration/media', [AdminFacilityMigrationImportController::class, 'media'])->name('admin.facility.migration.media');
        // And the other direction: a picture the operator adds during the review,
        // for a facility whose package brought none — the only route a
        // spreadsheet import has to an image at all.
        Route::post('/admin/facility/migration/media', [AdminFacilityMigrationImportController::class, 'uploadMedia'])->name('admin.facility.migration.media.upload');
        // AI: translate the English inputs on the preview to Arabic (one field or a sweep).
        Route::post('/admin/facility/migration/translate', \App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationTranslateController::class)->name('admin.facility.migration.translate');
        Route::post('/admin/facility/migration/options', [AdminFacilityMigrationImportController::class, 'options'])->name('admin.facility.migration.options');
        Route::post('/admin/facility/migration/begin', [AdminFacilityMigrationImportController::class, 'begin'])->name('admin.facility.migration.begin');
        Route::post('/admin/facility/migration/step', [AdminFacilityMigrationImportController::class, 'step'])->name('admin.facility.migration.step');
        Route::post('/admin/facility/migration/finish', [AdminFacilityMigrationImportController::class, 'finish'])->name('admin.facility.migration.finish');
        Route::post('/admin/facility/migration/cancel', [AdminFacilityMigrationImportController::class, 'cancel'])->name('admin.facility.migration.cancel');
        // The review so far, written back out as a package — so hours of edits
        // survive the tab being closed.
        Route::get('/admin/facility/migration/session/export', [AdminFacilityMigrationImportController::class, 'exportSession'])->name('admin.facility.migration.session.export');
        // The preview refuses to import a branch pointing at a governorate or
        // city this site lacks; this makes the missing one without leaving it.
        Route::post('/admin/facility/migration/lookup', \App\Http\Controllers\Admin\Facility\Migration\AdminFacilityMigrationLookupController::class)->name('admin.facility.migration.lookup.store');
        // What the browser saw, written into the same log as what the server
        // saw — the only way to line the two halves of a failed import up.
        Route::post('/admin/facility/migration/client-log', [AdminFacilityMigrationImportController::class, 'clientLog'])->name('admin.facility.migration.client.log');
        // AI metadata helper for the form's SEO tab (called via axios, answers JSON).
        Route::post('/admin/facility/seo/generate', AdminFacilitySeoGenerateController::class)->name('admin.facility.seo.generate');
        // "Fill SEO with AI" sweep on the list — browser-stepped begin/step.
        Route::post('/admin/facility/seo/bulk/begin', [AdminFacilitySeoBulkController::class, 'begin'])->name('admin.facility.seo.bulk.begin');
        Route::post('/admin/facility/seo/bulk/step', [AdminFacilitySeoBulkController::class, 'step'])->name('admin.facility.seo.bulk.step');
        // "Fill locations with AI" sweep on the list — browser-stepped begin/step.
        Route::post('/admin/facility/location/bulk/begin', [AdminFacilityLocationBulkController::class, 'begin'])->name('admin.facility.location.bulk.begin');
        Route::post('/admin/facility/location/bulk/step', [AdminFacilityLocationBulkController::class, 'step'])->name('admin.facility.location.bulk.step');
        // Phone repair: the branch numbers that are not 11-digit mobiles or
        // 8-digit landlines, listed with their correction for an admin to
        // confirm one row at a time.
        Route::get('/admin/facility/phones', \App\Http\Controllers\Admin\Facility\Phones\AdminFacilityPhoneFixPageController::class)->name('admin.facility.phones.page');
        // Bulk "managed by": filter facilities, then point many at one admin user.
        // `preview` is the read-only confirmation step; `assign` does the write.
        Route::get('/admin/facility/managed-by', [\App\Http\Controllers\Admin\Facility\ManagedBy\AdminFacilityManagedByController::class, 'index'])->name('admin.facility.managed-by.page');
        Route::post('/admin/facility/managed-by/preview', [\App\Http\Controllers\Admin\Facility\ManagedBy\AdminFacilityManagedByController::class, 'preview'])->name('admin.facility.managed-by.preview');
        Route::post('/admin/facility/managed-by/assign', [\App\Http\Controllers\Admin\Facility\ManagedBy\AdminFacilityManagedByController::class, 'assign'])->name('admin.facility.managed-by.assign');
        Route::post('/admin/facility/phones/fix', \App\Http\Controllers\Admin\Facility\Phones\AdminFacilityPhoneFixApplyController::class)->name('admin.facility.phones.fix');
        // "Fix English with AI" — one facility (button on the form) and the
        // browser-stepped sweep on the list.
        Route::post('/admin/facility/english/bulk/begin', [AdminFacilityEnglishBulkController::class, 'begin'])->name('admin.facility.english.bulk.begin');
        Route::post('/admin/facility/english/bulk/step', [AdminFacilityEnglishBulkController::class, 'step'])->name('admin.facility.english.bulk.step');
        Route::post('/admin/facility/{facility}/english/fix', AdminFacilityEnglishFixController::class)->name('admin.facility.english.fix');
        // The same button on the create page, where there is no saved row to
        // read: it translates the boxes as they stand — facility and the
        // branches typed into the form — and writes nothing.
        Route::post('/admin/facility/translate', \App\Http\Controllers\Admin\Facility\English\AdminFacilityTranslateController::class)->name('admin.facility.translate');
        // "Enhance with AI" on the description: same text, laid out with short
        // icon headings and bullets. Works on the open form, writes nothing.
        // "Suggest with AI" on the banner card: ribbon message + colours fitted
        // to the facility. Works on the open form, writes nothing.
        Route::post('/admin/facility/banner/suggest', \App\Http\Controllers\Admin\Facility\Banner\AdminFacilityBannerSuggestController::class)->name('admin.facility.banner.suggest');
        // Tags card: "Pick tags with AI" (chooses among existing tags, or
        // proposes one new tag for the popup — writes nothing) and the
        // "Quick add tag" popup, which creates the tag and answers JSON.
        Route::post('/admin/facility/tag/suggest', \App\Http\Controllers\Admin\Facility\Tag\AdminFacilityTagSuggestController::class)->name('admin.facility.tag.suggest');
        Route::post('/admin/facility/tag', \App\Http\Controllers\Admin\Facility\Tag\AdminFacilityTagQuickStoreController::class)->name('admin.facility.tag.quick-store');
        // Branch add/edit from the facility form's modal — writes the one branch
        // immediately and answers JSON (called via axios).
        Route::post('/admin/facility/{facility}/branch', \App\Http\Controllers\Admin\Facility\Branch\AdminFacilityBranchSaveController::class)->name('admin.facility.branch.save');
        // Manager add/edit from the facility form's modal — same deal: the one
        // manager is written immediately and answered as JSON.
        Route::post('/admin/facility/{facility}/manager', \App\Http\Controllers\Admin\Facility\Manager\AdminFacilityManagerSaveController::class)->name('admin.facility.manager.save');
        // Puts back a manager removed from the form (directly, or cascaded
        // with the whole facility) — the "Removed managers" list's own action.
        Route::post('/admin/facility/{facility}/manager/{manager}/restore', AdminFacilityManagerRestoreController::class)->name('admin.facility.manager.restore');
        Route::get('/admin/facility/{facility}/edit', AdminFacilityEditController::class)->name('admin.facility.edit');
        Route::put('/admin/facility/{facility}', AdminFacilityUpdateController::class)->name('admin.facility.update');
        // Soft delete — moves the facility, its branches and its managers to
        // the trash together. Bound by slug like every other facility route.
        Route::delete('/admin/facility/{facility}', AdminFacilityDeleteController::class)->name('admin.facility.destroy');
        // The two trash actions: only the trash page offers them.
        Route::post('/admin/facility/{facility}/restore', AdminFacilityRestoreController::class)->name('admin.facility.restore');
        Route::delete('/admin/facility/{facility}/force-delete', AdminFacilityForceDeleteController::class)->name('admin.facility.force-delete');
    });

    // Facility read screens. Registered after the group above so every static
    // segment (/create, /export, /import, /migration) is matched first.
    Route::middleware('permission:manage facilities|manage own facilities|view facilities')->group(function () {
        Route::get('/admin/facility', AdminFacilityListController::class)->name('admin.facility.list');
        // Ahead of /{facility}: "trash" would otherwise be looked up as a
        // facility slug.
        Route::get('/admin/facility/trash', AdminFacilityTrashController::class)->name('admin.facility.trash');
        Route::get('/admin/facility/{facility}', AdminFacilityShowController::class)->name('admin.facility.show');
        Route::get('/admin/facility/{facility}/logs', AdminFacilityLogsController::class)->name('admin.facility.logs');
    });

    // ---- Facility branch management (manage facility branches OR own) ----
    Route::middleware('permission:manage facility branches|manage own facility branches')->group(function () {
        Route::get('/admin/facility-branch/create', AdminFacilityBranchCreateController::class)->name('admin.facility-branch.create');
        Route::post('/admin/facility-branch', AdminFacilityBranchStoreController::class)->name('admin.facility-branch.store');
        // Import/export must come BEFORE /{facilityBranch} so static segments don't get caught.
        Route::get('/admin/facility-branch/export', AdminFacilityBranchExportController::class)->name('admin.facility-branch.export');
        Route::get('/admin/facility-branch/import', AdminFacilityBranchImportPageController::class)->name('admin.facility-branch.import.page');
        Route::post('/admin/facility-branch/import/preview', AdminFacilityBranchImportPreviewController::class)->name('admin.facility-branch.import.preview');
        Route::post('/admin/facility-branch/import/commit', AdminFacilityBranchImportCommitController::class)->name('admin.facility-branch.import.commit');
        Route::get('/admin/facility-branch/{facilityBranch}/edit', AdminFacilityBranchEditController::class)->name('admin.facility-branch.edit');
        Route::put('/admin/facility-branch/{facilityBranch}', AdminFacilityBranchUpdateController::class)->name('admin.facility-branch.update');
        Route::delete('/admin/facility-branch/{facilityBranch}', AdminFacilityBranchDeleteController::class)->name('admin.facility-branch.destroy');
        // The two trash actions: only the trash page offers them.
        Route::post('/admin/facility-branch/{facilityBranch}/restore', AdminFacilityBranchRestoreController::class)->name('admin.facility-branch.restore');
        Route::delete('/admin/facility-branch/{facilityBranch}/force-delete', AdminFacilityBranchForceDeleteController::class)->name('admin.facility-branch.force-delete');
        /* The two AI sweeps on the branch list — browser-stepped begin/step, so
           no single request has to outlive a shared-hosting timeout. One fills
           the governorate and city a branch's address names; the other its
           coordinates and map link. Both read the address and neither
           overwrites a field that already has something in it. */
        Route::post('/admin/facility-branch/place/bulk/begin', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchPlaceBulkController::class, 'begin'])->name('admin.facility-branch.place.bulk.begin');
        Route::post('/admin/facility-branch/place/bulk/step', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchPlaceBulkController::class, 'step'])->name('admin.facility-branch.place.bulk.step');
        Route::post('/admin/facility-branch/location/bulk/begin', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchLocationBulkController::class, 'begin'])->name('admin.facility-branch.location.bulk.begin');
        Route::post('/admin/facility-branch/location/bulk/step', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchLocationBulkController::class, 'step'])->name('admin.facility-branch.location.bulk.step');
        /* "Fix branch names" — no AI, but stepped the same way: names every
           branch "<facility> - <city>", numbered so no two branches of one
           facility clash. Works a facility at a time, because the numbering
           can only be decided with the whole facility in hand. */
        Route::post('/admin/facility-branch/rename/bulk/begin', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchRenameBulkController::class, 'begin'])->name('admin.facility-branch.rename.bulk.begin');
        Route::post('/admin/facility-branch/rename/bulk/step', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchRenameBulkController::class, 'step'])->name('admin.facility-branch.rename.bulk.step');
        /* "Fix translations with AI" — fixes the Arabic and English of every
           branch's name and address that is missing, in the wrong language or a
           copy of the other side. Stepped like the sweeps above; it only ever
           writes what is wrong, so there is no "redo everything" mode. */
        Route::post('/admin/facility-branch/translate/bulk/begin', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchTranslateBulkController::class, 'begin'])->name('admin.facility-branch.translate.bulk.begin');
        Route::post('/admin/facility-branch/translate/bulk/step', [\App\Http\Controllers\Admin\FacilityBranch\Bulk\AdminFacilityBranchTranslateBulkController::class, 'step'])->name('admin.facility-branch.translate.bulk.step');
    });
    /* The two AI helpers the branch form uses. They live outside both groups
       because both forms offer them: the branch modal on the facility page and
       the standalone branch form, which are reached by different permissions.
       Neither writes anything — values are handed back for the admin to check
       and save — so the permission to edit a branch either way is enough. */
    Route::middleware('permission:manage facilities|manage own facilities|manage facility branches|manage own facility branches|manage stores|manage own stores')->group(function () {
        // "Enhance with AI" on a description (facility and store forms): same text, laid out
        // with short icon headings and bullets. Works on the open form, writes nothing.
        Route::post('/admin/store/seo/generate', \App\Http\Controllers\Admin\Store\Seo\AdminStoreSeoGenerateController::class)->name('admin.store.seo.generate');
        Route::post('/admin/store/tags/suggest', \App\Http\Controllers\Admin\Store\Tags\AdminStoreTagSuggestController::class)->name('admin.store.tags.suggest');
        Route::post('/admin/facility/description/enhance', \App\Http\Controllers\Admin\Facility\Description\AdminFacilityDescriptionEnhanceController::class)->name('admin.facility.description.enhance');
        // AI geocoder: address in, coordinates and a Google Maps link out
        // (called via axios, answers JSON).
        Route::post('/admin/facility/branch/locate', AdminFacilityBranchLocateController::class)->name('admin.facility.branch.locate');
        // "Fix English with AI" — translates the boxes as they stand and answers
        // JSON; nothing is written until the admin saves.
        Route::post('/admin/facility/branch/translate', \App\Http\Controllers\Admin\Facility\English\AdminFacilityBranchTranslateController::class)->name('admin.facility.branch.translate');
        // "Fix languages with AI" on the branch form: a problem on either side
        // has both the Arabic and the English fixed together.
        Route::post('/admin/facility/branch/fix-languages', \App\Http\Controllers\Admin\FacilityBranch\Languages\AdminFacilityBranchFixLanguagesController::class)->name('admin.facility.branch.fix-languages');
        // "Fill governorate & city from the address" — reads the typed address
        // and picks the two rows it belongs to, from the ones that exist.
        Route::post('/admin/facility/branch/place', \App\Http\Controllers\Admin\Facility\Place\AdminFacilityBranchPlaceController::class)->name('admin.facility.branch.place');
        // The chosen city's areas for the branch form's optional "Area" picker (names only, `{city}` is the id).
        Route::get('/admin/facility/branch/city-areas/{city}', \App\Http\Controllers\Admin\Facility\Place\AdminFacilityBranchCityAreasController::class)->name('admin.facility.branch.city-areas');
    });

    Route::middleware('permission:manage facility branches|manage own facility branches|view facility branches')->group(function () {
        Route::get('/admin/facility-branch', AdminFacilityBranchListController::class)->name('admin.facility-branch.list');
        // Map view's data feed. Must come before /{facilityBranch} so the
        // static segment is not swallowed by the wildcard.
        Route::get('/admin/facility-branch/map-data', \App\Http\Controllers\Admin\FacilityBranch\List\AdminFacilityBranchMapDataController::class)->name('admin.facility-branch.map-data');
        // Border of a governorate, drawn on the map when filtering by governorate.
        Route::get('/admin/facility-branch/governorate-boundary/{governorate}', \App\Http\Controllers\Admin\FacilityBranch\List\AdminFacilityBranchGovernorateBoundaryController::class)->name('admin.facility-branch.governorate-boundary');
        Route::get('/admin/facility-branch/city-boundary/{city}', \App\Http\Controllers\Admin\FacilityBranch\List\AdminFacilityBranchCityBoundaryController::class)->name('admin.facility-branch.city-boundary');
        // Ahead of /{facilityBranch}: "trash" would otherwise be looked up as
        // a branch slug.
        Route::get('/admin/facility-branch/trash', AdminFacilityBranchTrashController::class)->name('admin.facility-branch.trash');
        Route::get('/admin/facility-branch/{facilityBranch}', AdminFacilityBranchShowController::class)->name('admin.facility-branch.show');
        Route::get('/admin/facility-branch/{facilityBranch}/logs', AdminFacilityBranchLogsController::class)->name('admin.facility-branch.logs');
    });

    // ---- Governorate (manage governorates OR own) ----
    Route::middleware('permission:manage governorates|manage own governorates')->group(function () {
        Route::get('/admin/governorate/create', AdminGovernorateCreateController::class)->name('admin.governorate.create');
        Route::post('/admin/governorate', AdminGovernorateStoreController::class)->name('admin.governorate.store');
        // "Fix English with AI" — one governorate (button on the form) and the
        // browser-stepped sweep on the list.
        Route::post('/admin/governorate/english/bulk/begin', [\App\Http\Controllers\Admin\Governorate\English\AdminGovernorateEnglishBulkController::class, 'begin'])->name('admin.governorate.english.bulk.begin');
        Route::post('/admin/governorate/english/bulk/step', [\App\Http\Controllers\Admin\Governorate\English\AdminGovernorateEnglishBulkController::class, 'step'])->name('admin.governorate.english.bulk.step');
        Route::post('/admin/governorate/{governorate}/english/fix', \App\Http\Controllers\Admin\Governorate\English\AdminGovernorateEnglishFixController::class)->name('admin.governorate.english.fix');
        // The same button on the create page, where there is no saved row to
        // read: it translates the name as typed and writes nothing.
        Route::post('/admin/governorate/translate', \App\Http\Controllers\Admin\Governorate\English\AdminGovernorateTranslateController::class)->name('admin.governorate.translate');
        Route::get('/admin/governorate/{governorate}/edit', AdminGovernorateEditController::class)->name('admin.governorate.edit');
        Route::put('/admin/governorate/{governorate}', AdminGovernorateUpdateController::class)->name('admin.governorate.update');
        Route::delete('/admin/governorate/{governorate}', AdminGovernorateDeleteController::class)->name('admin.governorate.destroy');
        // Save the governorate's own border from the map editor of the edit page (`{governorate}` is the id).
        Route::put('/admin/governorate/{governorate}/boundary', [\App\Http\Controllers\Admin\Governorate\Boundary\AdminBoundaryController::class, 'governorate'])->name('admin.governorate.boundary.update');
    });

    // ---- Cities and areas: their own permissions, apart from the governorates' ----
    Route::middleware('permission:manage cities')->group(function () {
        Route::post('/admin/city', [\App\Http\Controllers\Admin\City\AdminCityController::class, 'store'])->name('admin.city.store');
        Route::put('/admin/city/{city}', [\App\Http\Controllers\Admin\City\AdminCityController::class, 'update'])->name('admin.city.update');
        Route::delete('/admin/city/{city}', [\App\Http\Controllers\Admin\City\AdminCityController::class, 'destroy'])->name('admin.city.destroy');
        Route::put('/admin/city/{city}/boundary', [\App\Http\Controllers\Admin\Governorate\Boundary\AdminBoundaryController::class, 'city'])->name('admin.city.boundary.update');
    });
    Route::middleware('permission:manage areas')->group(function () {
        Route::post('/admin/city/{city}/areas', [\App\Http\Controllers\Admin\Area\AdminAreaController::class, 'store'])->name('admin.area.store');
        Route::put('/admin/area/{area}', [\App\Http\Controllers\Admin\Area\AdminAreaController::class, 'update'])->name('admin.area.update');
        Route::delete('/admin/area/{area}', [\App\Http\Controllers\Admin\Area\AdminAreaController::class, 'destroy'])->name('admin.area.destroy');
        Route::put('/admin/area/{area}/boundary', [\App\Http\Controllers\Admin\Governorate\Boundary\AdminBoundaryController::class, 'area'])->name('admin.area.boundary.update');
    });
    Route::middleware('permission:manage cities|view cities')->group(function () {
        Route::get('/admin/city', \App\Http\Controllers\Admin\City\AdminCityListController::class)->name('admin.city.list');
        Route::get('/admin/city/{city}', \App\Http\Controllers\Admin\City\AdminCityShowController::class)->whereNumber('city')->name('admin.city.show');
    });
    Route::middleware('permission:manage areas|view areas')->group(function () {
        Route::get('/admin/area', \App\Http\Controllers\Admin\Area\AdminAreaListController::class)->name('admin.area.list');
    });
    // The map feeds are shared: the governorate map and edit page read them, and so do the city and area pages.
    Route::middleware('permission:manage governorates|manage own governorates|view governorates|manage cities|view cities')->group(function () {
        // The selected governorate's cities and their borders (`{governorate}` is the id).
        Route::get('/admin/governorate/{governorate}/city-borders', \App\Http\Controllers\Admin\Governorate\List\AdminGovernorateCityBordersController::class)->name('admin.governorate.city-borders');
    });
    Route::middleware('permission:manage governorates|manage own governorates|view governorates|manage areas|view areas')->group(function () {
        // One city's areas (admin level 3) and their borders (`{city}` is the id).
        Route::get('/admin/city/{city}/area-borders', \App\Http\Controllers\Admin\Governorate\List\AdminGovernorateAreaBordersController::class)->name('admin.city.area-borders');
    });
    Route::middleware('permission:manage governorates|manage own governorates|view governorates')->group(function () {
        Route::get('/admin/governorate', AdminGovernorateListController::class)->name('admin.governorate.list');
        // Facilities-in-this-governorate popup on the list (axios, answers JSON).
        // Every governorate's border for the list's map view. A literal path: it has to sit above the `{governorate}` show route.
        Route::get('/admin/governorate/borders', \App\Http\Controllers\Admin\Governorate\List\AdminGovernorateBordersController::class)->name('admin.governorate.borders');
        Route::get('/admin/governorate/{governorate}/facilities', AdminGovernorateFacilitiesController::class)->name('admin.governorate.facilities');
        Route::get('/admin/governorate/{governorate}', AdminGovernorateShowController::class)->name('admin.governorate.show');
    });

    // ---- FacilityType (manage facilities — same perm as facilities) ----
    Route::middleware('permission:manage facilities|manage own facilities')->group(function () {
        Route::get('/admin/facility-type/create', AdminFacilityTypeCreateController::class)->name('admin.facility-type.create');
        Route::post('/admin/facility-type', AdminFacilityTypeStoreController::class)->name('admin.facility-type.store');
        // "Fix English with AI" — one facility type (button on the form) and
        // the browser-stepped sweep on the list.
        Route::post('/admin/facility-type/english/bulk/begin', [AdminFacilityTypeEnglishBulkController::class, 'begin'])->name('admin.facility-type.english.bulk.begin');
        Route::post('/admin/facility-type/english/bulk/step', [AdminFacilityTypeEnglishBulkController::class, 'step'])->name('admin.facility-type.english.bulk.step');
        Route::post('/admin/facility-type/{facilityType}/english/fix', AdminFacilityTypeEnglishFixController::class)->name('admin.facility-type.english.fix');
        // The same button on the create page, where there is no saved row to
        // read: it translates the name as typed and writes nothing.
        Route::post('/admin/facility-type/translate', AdminFacilityTypeTranslateController::class)->name('admin.facility-type.translate');
        Route::get('/admin/facility-type/{facilityType}/edit', AdminFacilityTypeEditController::class)->name('admin.facility-type.edit');
        Route::put('/admin/facility-type/{facilityType}', AdminFacilityTypeUpdateController::class)->name('admin.facility-type.update');
        Route::delete('/admin/facility-type/{facilityType}', AdminFacilityTypeDeleteController::class)->name('admin.facility-type.destroy');
    });
    Route::middleware('permission:manage facilities|manage own facilities|view facilities')->group(function () {
        Route::get('/admin/facility-type', AdminFacilityTypeListController::class)->name('admin.facility-type.list');
        Route::get('/admin/facility-type/{facilityType}', AdminFacilityTypeShowController::class)->name('admin.facility-type.show');
    });

    // ---- ProductType (manage product types OR own) ----
    Route::middleware('permission:manage product types|manage own product types')->group(function () {
        Route::get('/admin/product-type/create', AdminProductTypeCreateController::class)->name('admin.product-type.create');
        Route::post('/admin/product-type', AdminProductTypeStoreController::class)->name('admin.product-type.store');
        Route::get('/admin/product-type/{productType}/edit', AdminProductTypeEditController::class)->name('admin.product-type.edit');
        Route::put('/admin/product-type/{productType}', AdminProductTypeUpdateController::class)->name('admin.product-type.update');
        Route::delete('/admin/product-type/{productType}', AdminProductTypeDeleteController::class)->name('admin.product-type.destroy');
    });
    Route::middleware('permission:manage product types|manage own product types|view product types')->group(function () {
        Route::get('/admin/product-type', AdminProductTypeListController::class)->name('admin.product-type.list');
        Route::get('/admin/product-type/{productType}', AdminProductTypeShowController::class)->name('admin.product-type.show');
    });

    // ---- StoreCategory (manage store categories OR own) ----
    Route::middleware('permission:manage store categories|manage own store categories')->group(function () {
        Route::get('/admin/store-category/create', AdminStoreCategoryCreateController::class)->name('admin.store-category.create');
        Route::post('/admin/store-category', AdminStoreCategoryStoreController::class)->name('admin.store-category.store');
        Route::get('/admin/store-category/{storeCategory}/edit', AdminStoreCategoryEditController::class)->name('admin.store-category.edit');
        Route::put('/admin/store-category/{storeCategory}', AdminStoreCategoryUpdateController::class)->name('admin.store-category.update');
        Route::delete('/admin/store-category/{storeCategory}', AdminStoreCategoryDeleteController::class)->name('admin.store-category.destroy');
        // "Fix translations with AI": preview / single write nothing, apply saves the ticked ones. (Before the {storeCategory} wildcards.)
        Route::post('/admin/store-category/translations/preview', [\App\Http\Controllers\Admin\StoreCategory\Translation\AdminStoreCategoryTranslationFixController::class, 'preview'])->name('admin.store-category.translations.preview');
        Route::post('/admin/store-category/translations/apply', [\App\Http\Controllers\Admin\StoreCategory\Translation\AdminStoreCategoryTranslationFixController::class, 'apply'])->name('admin.store-category.translations.apply');
        Route::post('/admin/store-category/translations/single', [\App\Http\Controllers\Admin\StoreCategory\Translation\AdminStoreCategoryTranslationFixController::class, 'single'])->name('admin.store-category.translations.single');
    });
    Route::middleware('permission:manage store categories|manage own store categories|view store categories')->group(function () {
        Route::get('/admin/store-category', AdminStoreCategoryListController::class)->name('admin.store-category.list');
        Route::get('/admin/store-category/{storeCategory}', AdminStoreCategoryShowController::class)->name('admin.store-category.show');
    });

    // ---- Push notifications to the mobile apps (super admin by default) ----
    Route::middleware('permission:send push notifications')->group(function () {
        Route::get('/admin/push', [\App\Http\Controllers\Admin\Push\PushNotificationController::class, 'index'])->name('admin.push.index');
        Route::post('/admin/push', [\App\Http\Controllers\Admin\Push\PushNotificationController::class, 'store'])
            ->middleware('throttle:10,1,admin.push.store')->name('admin.push.store');
        Route::get('/admin/push/count', [\App\Http\Controllers\Admin\Push\PushNotificationController::class, 'count'])
            ->middleware('throttle:60,1,admin.push.count')->name('admin.push.count');
        Route::patch('/admin/push/schedules/{schedule}', [\App\Http\Controllers\Admin\Push\PushNotificationController::class, 'toggleSchedule'])
            ->middleware('throttle:30,1,admin.push.schedules.toggle')->name('admin.push.schedules.toggle');
        Route::delete('/admin/push/schedules/{schedule}', [\App\Http\Controllers\Admin\Push\PushNotificationController::class, 'destroySchedule'])
            ->middleware('throttle:30,1,admin.push.schedules.destroy')->name('admin.push.schedules.destroy');
    });

    // ---- Visitors: who opened the website / apps, and which products they looked at ----
    Route::middleware('permission:view visitors')->group(function () {
        Route::get('/admin/visitors', [AdminVisitorController::class, 'index'])->name('admin.visitors.index');
        Route::get('/admin/visitors/stats', [AdminVisitorController::class, 'stats'])->name('admin.visitors.stats');
        Route::get('/admin/visitors/{visitor}', [AdminVisitorController::class, 'show'])->name('admin.visitors.show');
        Route::get('/admin/product/{product}/visitors', [AdminVisitorController::class, 'product'])->name('admin.product.visitors');
    });

    // ---- Product (manage products OR own) ----
    Route::middleware('permission:manage products|manage own products')->group(function () {
        Route::get('/admin/product/create', AdminProductCreateController::class)->name('admin.product.create');
        Route::post('/admin/product', AdminProductStoreController::class)->name('admin.product.store');
        // Images uploaded from inside the description editor (create and edit alike).
        Route::post('/admin/product/editor-image', AdminProductEditorImageUploadController::class)->name('admin.product.editor-image');
        // AI metadata helper for the form's SEO tab (called via axios, answers JSON).
        Route::post('/admin/product/seo/generate', AdminProductSeoGenerateController::class)->name('admin.product.seo.generate');
        // "Fill SEO with AI" sweep on the list — browser-stepped begin/step.
        Route::post('/admin/product/seo/bulk/begin', [AdminProductSeoBulkController::class, 'begin'])->name('admin.product.seo.bulk.begin');
        Route::post('/admin/product/seo/bulk/step', [AdminProductSeoBulkController::class, 'step'])->name('admin.product.seo.bulk.step');
        // "Fix English with AI" — one product (button on the form) and the
        // list-wide sweep (browser-stepped begin/step).
        Route::post('/admin/product/english/bulk/begin', [AdminProductEnglishBulkController::class, 'begin'])->name('admin.product.english.bulk.begin');
        Route::post('/admin/product/english/bulk/step', [AdminProductEnglishBulkController::class, 'step'])->name('admin.product.english.bulk.step');
        Route::post('/admin/product/{product}/english/fix', AdminProductEnglishFixController::class)->name('admin.product.english.fix');
        // One field changed on the rows ticked in the list.
        Route::post('/admin/product/bulk-update', AdminProductBulkUpdateController::class)
            ->middleware('throttle:30,1,admin.product.bulk-update')->name('admin.product.bulk-update');
        Route::get('/admin/product/{product}/edit', AdminProductEditController::class)->name('admin.product.edit');
        Route::put('/admin/product/{product}', AdminProductUpdateController::class)->name('admin.product.update');
        Route::delete('/admin/product/{product}', AdminProductDeleteController::class)->name('admin.product.destroy');
    });
    Route::middleware('permission:manage products|manage own products|view products')->group(function () {
        Route::get('/admin/product', AdminProductListController::class)->name('admin.product.list');
        Route::get('/admin/product/{product}', AdminProductShowController::class)->name('admin.product.show');
    });

    // ---- Store team (people linked to a store + merchant-portal permissions): full stores permission only ----
    Route::middleware('permission:manage stores')->group(function () {
        $staff = \App\Http\Controllers\Admin\Store\Staff\AdminStoreStaffController::class;
        Route::post('/admin/store/{store}/staff', [$staff, 'store'])->middleware('throttle:30,1,admin.store.staff.write')->whereNumber('store')->name('admin.store.staff.store');
        Route::put('/admin/store/{store}/staff/{user}', [$staff, 'update'])->middleware('throttle:30,1,admin.store.staff.write')->whereNumber(['store', 'user'])->name('admin.store.staff.update');
        Route::delete('/admin/store/{store}/staff/{user}', [$staff, 'destroy'])->middleware('throttle:30,1,admin.store.staff.write')->whereNumber(['store', 'user'])->name('admin.store.staff.destroy');
    });

    // ---- A new ABS warehouse for a store (writes to the real courier account): full stores permission only ----
    Route::middleware('permission:manage stores')->group(function () {
        $warehouse = \App\Http\Controllers\Admin\Store\Abs\AdminStoreAbsWarehouseController::class;
        Route::get('/admin/abs/places', [$warehouse, 'places'])->name('admin.abs.places');
        Route::get('/admin/store/{store}/abs-warehouse/new', [$warehouse, 'create'])->whereNumber('store')->name('admin.store.abs-warehouse.create');
        Route::post('/admin/store/{store}/abs-warehouse', [$warehouse, 'store'])->middleware('throttle:10,1,admin.store.abs-warehouse')->whereNumber('store')->name('admin.store.abs-warehouse.store');
    });

    // ---- Store (manage stores OR own): the shop a product is catalogued under,
    // with its own branches (address, GPS, phones) ----
    Route::middleware('permission:manage stores|manage own stores')->group(function () {
        // The warehouses on the ABS account: the store form picks the store's own pickup location from them.
        Route::get('/admin/abs/pickup-locations', AdminAbsPickupLocationsController::class)->name('admin.abs.pickup-locations');
        Route::get('/admin/store/create', AdminStoreCreateController::class)->name('admin.store.create');
        Route::post('/admin/store', AdminStoreStoreController::class)->name('admin.store.store');
        // Spreadsheet import (upsert only) — static paths, registered before /admin/store/{store}.
        // Migration packages (data + images, in parts, restored in steps) — full stores permission only.
        Route::get('/admin/store/migration', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'page'])->name('admin.store.migration.page');
        Route::get('/admin/store/migration/plan', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'plan'])->name('admin.store.migration.plan');
        Route::get('/admin/store/migration/export', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'export'])->name('admin.store.migration.export');
        Route::get('/admin/store/migration/packages', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'packages'])->name('admin.store.migration.packages.index');
        Route::get('/admin/store/migration/packages/download', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'download'])->name('admin.store.migration.packages.download');
        Route::delete('/admin/store/migration/packages', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'destroy'])->name('admin.store.migration.packages.destroy');
        Route::post('/admin/store/migration/begin', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'begin'])->middleware('throttle:20,1,admin.store.migration.begin')->name('admin.store.migration.begin');
        Route::post('/admin/store/migration/step', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'step'])->middleware('throttle:240,1,admin.store.migration.step')->name('admin.store.migration.step');
        Route::post('/admin/store/migration/finish', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'finish'])->name('admin.store.migration.finish');
        Route::post('/admin/store/migration/cancel', [\App\Http\Controllers\Admin\Store\Migration\AdminStoreMigrationController::class, 'cancel'])->name('admin.store.migration.cancel');
        Route::get('/admin/store/import/template/blank', [\App\Http\Controllers\Admin\Store\Import\AdminStoreImportTemplateController::class, 'blank'])->name('admin.store.import.template.blank');
        Route::get('/admin/store/import/template/example', [\App\Http\Controllers\Admin\Store\Import\AdminStoreImportTemplateController::class, 'example'])->name('admin.store.import.template.example');
        Route::get('/admin/store/import', \App\Http\Controllers\Admin\Store\Import\AdminStoreImportPageController::class)->name('admin.store.import.page');
        Route::post('/admin/store/import/preview', \App\Http\Controllers\Admin\Store\Import\AdminStoreImportPreviewController::class)->middleware('throttle:30,1,admin.store.import.preview')->name('admin.store.import.preview');
        Route::post('/admin/store/import/commit', \App\Http\Controllers\Admin\Store\Import\AdminStoreImportCommitController::class)->middleware('throttle:10,1,admin.store.import.commit')->name('admin.store.import.commit');
        Route::get('/admin/store/{store}/edit', AdminStoreEditController::class)->name('admin.store.edit');
        Route::put('/admin/store/{store}', AdminStoreUpdateController::class)->name('admin.store.update');
        Route::delete('/admin/store/{store}', AdminStoreDeleteController::class)->name('admin.store.destroy');
        Route::post('/admin/store/{store}/manager/{manager}/restore', \App\Http\Controllers\Admin\Store\Manager\AdminStoreManagerRestoreController::class)->name('admin.store.manager.restore');
    });
    // Description-editor image upload, shared by the product, store and facility forms.
    Route::post('/admin/editor-image', AdminProductEditorImageUploadController::class)
        ->middleware('permission:manage products|manage own products|manage stores|manage own stores|manage facilities|manage own facilities')
        ->name('admin.editor-image');
    Route::middleware('permission:manage stores|manage own stores|view stores')->group(function () {
        Route::get('/admin/store', AdminStoreListController::class)->name('admin.store.list');
        Route::get('/admin/store/export', \App\Http\Controllers\Admin\Store\Export\AdminStoreExportController::class)->name('admin.store.export');
        Route::get('/admin/store/{store}', AdminStoreShowController::class)->name('admin.store.show');
    });

    // ---- Order (manage orders OR own) ----
    Route::middleware('permission:manage orders|manage own orders')->group(function () {
        /* Declared before `/admin/order/{order}` below so the show route's
           `[A-Za-z0-9-]+` binding cannot swallow `export`. */
        Route::get('/admin/order/export', AdminOrderExportController::class)->name('admin.order.export');
        /* Same reason: a POST path under `/admin/order` that the show route's
           binding must never claim. */
        Route::post('/admin/order/bulk-status', AdminOrderBulkStatusController::class)->name('admin.order.bulk-status');
        /*
         * ABS cities for one governorate, read by the ship dialog when an admin
         * corrects the governorate it guessed. A literal path under
         * `/admin/order`, so it goes above the `{order}` routes for the same
         * reason `export` does.
         */
        Route::get('/admin/order/ship/cities', AdminOrderShipCitiesController::class)->name('admin.order.ship.cities');
        Route::get('/admin/order/{order}/edit', AdminOrderEditController::class)->name('admin.order.edit');
        /*
         * Handing an order to the courier, in two halves. The GET books
         * nothing: it reads the ABS dropdowns, guesses the destination and
         * returns the exact body the POST would send, for a human to check.
         * Only the POST creates a shipment — see ShipOrderAction for why the
         * two ids it needs come from the dialog and never from the order.
         */
        Route::get('/admin/order/{order}/ship', AdminOrderShipPageController::class)
            ->where('order', '[A-Za-z0-9\\-]+')
            ->name('admin.order.ship.page');
        Route::get('/admin/order/{order}/ship/preview', AdminOrderShipPreviewController::class)
            ->where('order', '[A-Za-z0-9\\-]+')
            ->name('admin.order.ship.preview');
        Route::post('/admin/order/{order}/ship', AdminOrderShipController::class)
            ->where('order', '[A-Za-z0-9\\-]+')
            ->name('admin.order.ship');
        /* Online payment: look it up at Paymob, refund it, re-mail the receipt. */
        Route::post('/admin/order/{order}/payment/check', [\App\Http\Controllers\Admin\Order\Payment\AdminOrderPaymentController::class, 'check'])
            ->where('order', '[A-Za-z0-9\\-]+')->name('admin.order.payment.check');
        Route::post('/admin/order/{order}/payment/refund', [\App\Http\Controllers\Admin\Order\Payment\AdminOrderPaymentController::class, 'refund'])
            ->where('order', '[A-Za-z0-9\\-]+')->name('admin.order.payment.refund');
        Route::post('/admin/order/{order}/payment/resend-receipt', [\App\Http\Controllers\Admin\Order\Payment\AdminOrderPaymentController::class, 'resendReceipt'])
            ->where('order', '[A-Za-z0-9\\-]+')->name('admin.order.payment.resend-receipt');
        Route::post('/admin/order/{order}/mark', \App\Http\Controllers\Admin\Order\AdminOrderMarkController::class)
            ->where('order', '[A-Za-z0-9\\-]+')->name('admin.order.mark');
        Route::put('/admin/order/{order}', AdminOrderUpdateController::class)->name('admin.order.update');
        /* Soft delete — bound by `order_code` like the edit and update above it,
           and constrained the same way so it cannot answer for `/export`. */
        Route::delete('/admin/order/{order}', AdminOrderDeleteController::class)
            ->where('order', '[A-Za-z0-9\\-]+')
            ->name('admin.order.destroy');
        /* The two trash actions take an id, not a code: only the trash page
           offers them, and it lists ids. `whereNumber` keeps them off the
           `{order}` code routes entirely. */
        Route::post('/admin/order/{order}/restore', AdminOrderRestoreController::class)
            ->whereNumber('order')
            ->name('admin.order.restore');
        Route::delete('/admin/order/{order}/force-delete', AdminOrderForceDeleteController::class)
            ->whereNumber('order')
            ->name('admin.order.force-delete');
    });
    Route::middleware('permission:manage orders|manage own orders|view orders')->group(function () {
        Route::get('/admin/notifications', [\App\Http\Controllers\Admin\Notification\AdminNotificationController::class, 'index'])->name('admin.notifications.index');
        Route::post('/admin/notifications/read', [\App\Http\Controllers\Admin\Notification\AdminNotificationController::class, 'read'])->name('admin.notifications.read');
        Route::get('/admin/order', AdminOrderListController::class)->name('admin.order.list');
        /* Ahead of `/admin/order/{order}`: `trash` matches that route's binding
           character for character, so the wildcard would otherwise look for an
           order coded "trash". */
        Route::get('/admin/order/trash', AdminOrderTrashController::class)->name('admin.order.trash');
        /* Bound by `order_code`, the key the order is known by everywhere else.
           Constrained so it cannot swallow a future `/admin/order/create`. */
        Route::get('/admin/order/{order}', AdminOrderShowController::class)
            ->where('order', '[A-Za-z0-9\\-]+')
            ->name('admin.order.show');
    });

    // ---- Offer (manage offers OR own) ----
    Route::middleware('permission:manage offers|manage own offers')->group(function () {
        Route::get('/admin/offer/create', AdminOfferCreateController::class)->name('admin.offer.create');
        Route::post('/admin/offer', AdminOfferStoreController::class)->name('admin.offer.store');
        // "Fix English with AI" — one offer (button on the form) and the
        // browser-stepped sweep on the list.
        Route::post('/admin/offer/english/bulk/begin', [AdminOfferEnglishBulkController::class, 'begin'])->name('admin.offer.english.bulk.begin');
        Route::post('/admin/offer/english/bulk/step', [AdminOfferEnglishBulkController::class, 'step'])->name('admin.offer.english.bulk.step');
        Route::post('/admin/offer/{offer}/english/fix', AdminOfferEnglishFixController::class)->name('admin.offer.english.fix');
        Route::get('/admin/offer/{offer}/edit', AdminOfferEditController::class)->name('admin.offer.edit');
        Route::put('/admin/offer/{offer}', AdminOfferUpdateController::class)->name('admin.offer.update');
        Route::delete('/admin/offer/{offer}', AdminOfferDeleteController::class)->name('admin.offer.destroy');
    });
    Route::middleware('permission:manage offers|manage own offers|view offers')->group(function () {
        Route::get('/admin/offer', AdminOfferListController::class)->name('admin.offer.list');
        Route::get('/admin/offer/{offer}', AdminOfferShowController::class)->name('admin.offer.show');
    });

    // ---- Contract (manage contracts OR own) ----
    Route::middleware('permission:manage contracts|manage own contracts')->group(function () {
        Route::get('/admin/contract/create', AdminContractCreateController::class)->name('admin.contract.create');
        Route::post('/admin/contract', AdminContractStoreController::class)->name('admin.contract.store');
        Route::get('/admin/contract/{contract}/edit', AdminContractEditController::class)->name('admin.contract.edit');
        Route::put('/admin/contract/{contract}', AdminContractUpdateController::class)->name('admin.contract.update');
        Route::delete('/admin/contract/{contract}', AdminContractDeleteController::class)->name('admin.contract.destroy');
    });
    Route::middleware('permission:manage contracts|manage own contracts|view contracts')->group(function () {
        Route::get('/admin/contract', AdminContractListController::class)->name('admin.contract.list');
        Route::get('/admin/contract/{contract}', AdminContractShowController::class)->name('admin.contract.show');
    });

    // ---- FAQ (manage faqs OR own) ----
    Route::middleware('permission:manage faqs|manage own faqs')->group(function () {
        Route::get('/admin/faq/create', AdminFaqCreateController::class)->name('admin.faq.create');
        Route::post('/admin/faq', AdminFaqStoreController::class)->name('admin.faq.store');
        Route::get('/admin/faq/{faq}/edit', AdminFaqEditController::class)->name('admin.faq.edit');
        Route::put('/admin/faq/{faq}', AdminFaqUpdateController::class)->name('admin.faq.update');
        Route::delete('/admin/faq/{faq}', AdminFaqDeleteController::class)->name('admin.faq.destroy');
    });
    Route::middleware('permission:manage faqs|manage own faqs|view faqs')->group(function () {
        Route::get('/admin/faq', AdminFaqListController::class)->name('admin.faq.list');
        Route::get('/admin/faq/{faq}', AdminFaqShowController::class)->name('admin.faq.show');
    });

    // ---- News Ticker (manage news tickers OR own) ----
    Route::middleware('permission:manage news tickers|manage own news tickers')->group(function () {
        Route::get('/admin/news-ticker/create', AdminNewsTickerCreateController::class)->name('admin.news-ticker.create');
        Route::post('/admin/news-ticker', AdminNewsTickerStoreController::class)->name('admin.news-ticker.store');
        Route::get('/admin/news-ticker/{newsTicker}/edit', AdminNewsTickerEditController::class)->name('admin.news-ticker.edit');
        Route::put('/admin/news-ticker/{newsTicker}', AdminNewsTickerUpdateController::class)->name('admin.news-ticker.update');
        Route::delete('/admin/news-ticker/{newsTicker}', AdminNewsTickerDeleteController::class)->name('admin.news-ticker.destroy');
    });
    Route::middleware('permission:manage news tickers|manage own news tickers|view news tickers')->group(function () {
        Route::get('/admin/news-ticker', AdminNewsTickerListController::class)->name('admin.news-ticker.list');
        Route::get('/admin/news-ticker/{newsTicker}', AdminNewsTickerShowController::class)->name('admin.news-ticker.show');
    });

    // ---- Partner (manage partners OR own) ----
    Route::middleware('permission:manage partners|manage own partners')->group(function () {
        Route::get('/admin/partner/create', AdminPartnerCreateController::class)->name('admin.partner.create');
        Route::post('/admin/partner', AdminPartnerStoreController::class)->name('admin.partner.store');
        Route::get('/admin/partner/{partner}/edit', AdminPartnerEditController::class)->name('admin.partner.edit');
        Route::put('/admin/partner/{partner}', AdminPartnerUpdateController::class)->name('admin.partner.update');
        Route::delete('/admin/partner/{partner}', AdminPartnerDeleteController::class)->name('admin.partner.destroy');
    });
    Route::middleware('permission:manage partners|manage own partners|view partners')->group(function () {
        Route::get('/admin/partner', AdminPartnerListController::class)->name('admin.partner.list');
        Route::get('/admin/partner/{partner}', AdminPartnerShowController::class)->name('admin.partner.show');
    });

    // ---- Partner Offer (manage partner offers OR own) ----
    Route::middleware('permission:manage partner offers|manage own partner offers')->group(function () {
        Route::get('/admin/partner-offer/create', AdminPartnerOfferCreateController::class)->name('admin.partner-offer.create');
        Route::post('/admin/partner-offer', AdminPartnerOfferStoreController::class)->name('admin.partner-offer.store');
        Route::get('/admin/partner-offer/{partnerOffer}/edit', AdminPartnerOfferEditController::class)->name('admin.partner-offer.edit');
        Route::put('/admin/partner-offer/{partnerOffer}', AdminPartnerOfferUpdateController::class)->name('admin.partner-offer.update');
        Route::delete('/admin/partner-offer/{partnerOffer}', AdminPartnerOfferDeleteController::class)->name('admin.partner-offer.destroy');
        Route::post('/admin/partner-offer/{partnerOffer}/restore', AdminPartnerOfferRestoreController::class)->name('admin.partner-offer.restore');
        Route::delete('/admin/partner-offer/{partnerOffer}/force-delete', AdminPartnerOfferForceDeleteController::class)->name('admin.partner-offer.force-delete');

        Route::delete('/admin/partner-offer-request/{partnerOfferRequest}', AdminPartnerOfferRequestDeleteController::class)->name('admin.partner-offer-request.destroy');
    });

    // Partner offer read screens, plus the read-only offer-request pair.
    // /trash is listed ahead of /{partnerOffer} so the wildcard leaves it alone.
    Route::middleware('permission:manage partner offers|manage own partner offers|view partner offers')->group(function () {
        Route::get('/admin/partner-offer', AdminPartnerOfferListController::class)->name('admin.partner-offer.list');
        Route::get('/admin/partner-offer/trash', AdminPartnerOfferTrashController::class)->name('admin.partner-offer.trash');
        Route::get('/admin/partner-offer/{partnerOffer}', AdminPartnerOfferShowController::class)->name('admin.partner-offer.show');

        Route::get('/admin/partner-offer-request', AdminPartnerOfferRequestListController::class)->name('admin.partner-offer-request.list');
        Route::get('/admin/partner-offer-request/{partnerOfferRequest}', AdminPartnerOfferRequestShowController::class)->name('admin.partner-offer-request.show');
    });

    // ---- Service (manage services OR own) ----
    Route::middleware('permission:manage services|manage own services')->group(function () {
        Route::get('/admin/service/create', AdminServiceCreateController::class)->name('admin.service.create');
        Route::post('/admin/service', AdminServiceStoreController::class)->name('admin.service.store');
        Route::get('/admin/service/{service}/edit', AdminServiceEditController::class)->name('admin.service.edit');
        Route::put('/admin/service/{service}', AdminServiceUpdateController::class)->name('admin.service.update');
        Route::delete('/admin/service/{service}', AdminServiceDeleteController::class)->name('admin.service.destroy');
    });
    Route::middleware('permission:manage services|manage own services|view services')->group(function () {
        Route::get('/admin/service', AdminServiceListController::class)->name('admin.service.list');
        Route::get('/admin/service/{service}', AdminServiceShowController::class)->name('admin.service.show');
    });

    // ---- Service Type / Category (manage services OR own) ----
    Route::middleware('permission:manage services|manage own services')->group(function () {
        Route::get('/admin/service-type/create', AdminServiceTypeCreateController::class)->name('admin.service-type.create');
        Route::post('/admin/service-type', AdminServiceTypeStoreController::class)->name('admin.service-type.store');
        Route::get('/admin/service-type/{serviceType}/edit', AdminServiceTypeEditController::class)->name('admin.service-type.edit');
        Route::put('/admin/service-type/{serviceType}', AdminServiceTypeUpdateController::class)->name('admin.service-type.update');
        Route::delete('/admin/service-type/{serviceType}', AdminServiceTypeDeleteController::class)->name('admin.service-type.destroy');
    });
    Route::middleware('permission:manage services|manage own services|view services')->group(function () {
        Route::get('/admin/service-type', AdminServiceTypeListController::class)->name('admin.service-type.list');
        Route::get('/admin/service-type/{serviceType}', AdminServiceTypeShowController::class)->name('admin.service-type.show');
    });

    // ---- Settings (site details: name, phone, address, logo, links) ----
    // Global rows with no creator, so there is no "own" variant: `manage
    // settings` writes, `view settings` reads.
    Route::middleware('permission:manage settings')->group(function () {
        Route::get('/admin/setting/create', AdminSettingCreateController::class)->name('admin.setting.create');
        Route::post('/admin/setting', AdminSettingStoreController::class)->name('admin.setting.store');
        Route::post('/admin/setting-logo', AdminSettingLogoController::class)->name('admin.setting.logo');
        Route::delete('/admin/setting/{setting}', AdminSettingDeleteController::class)->name('admin.setting.destroy');
    });
    // Edit/update: `manage settings`, OR the quick-add message templates permission (then only the quick_msg_* rows — see SettingAccess).
    Route::middleware('permission:manage settings|edit quick add message templates|edit whatsapp message templates')->group(function () {
        Route::get('/admin/setting/{setting}/edit', AdminSettingEditController::class)->name('admin.setting.edit');
        Route::put('/admin/setting/{setting}', AdminSettingUpdateController::class)->name('admin.setting.update');
    });
    Route::middleware('permission:manage settings|view settings|edit quick add message templates|edit whatsapp message templates')->group(function () {
        Route::get('/admin/setting', AdminSettingListController::class)->name('admin.setting.list');
        Route::get('/admin/setting/{setting}', AdminSettingShowController::class)->name('admin.setting.show');
    });

    // ---- Tag (manage tags OR own) ----
    Route::middleware('permission:manage tags|manage own tags')->group(function () {
        Route::get('/admin/tag/create', AdminTagCreateController::class)->name('admin.tag.create');
        Route::post('/admin/tag', AdminTagStoreController::class)->name('admin.tag.store');
        // "Fix translations with AI": preview writes nothing, apply saves the ticked ones.
        Route::post('/admin/tag/translations/preview', [\App\Http\Controllers\Admin\Tag\Translation\AdminTagTranslationFixController::class, 'preview'])->name('admin.tag.translations.preview');
        Route::post('/admin/tag/translations/apply', [\App\Http\Controllers\Admin\Tag\Translation\AdminTagTranslationFixController::class, 'apply'])->name('admin.tag.translations.apply');
        Route::post('/admin/tag/quick', [AdminTagQuickController::class, 'store'])->name('admin.tag.quick.store');
        Route::put('/admin/tag/{tag}/quick', [AdminTagQuickController::class, 'update'])->name('admin.tag.quick.update');
        Route::get('/admin/tag/{tag}/edit', AdminTagEditController::class)->name('admin.tag.edit');
        Route::put('/admin/tag/{tag}', AdminTagUpdateController::class)->name('admin.tag.update');
        Route::delete('/admin/tag/{tag}', AdminTagDeleteController::class)->name('admin.tag.destroy');
    });
    Route::middleware('permission:manage tags|manage own tags|view tags')->group(function () {
        Route::get('/admin/tag', AdminTagListController::class)->name('admin.tag.list');
        Route::get('/admin/tag/{tag}', AdminTagShowController::class)->name('admin.tag.show');
    });

    // ---- Sales (manage sales OR own) ----
    Route::middleware('permission:manage sales|manage own sales')->group(function () {
        Route::get('/admin/sales/export', AdminSalesExportController::class)->name('admin.sales.export');
        Route::get('/admin/sales/import/template', AdminSalesImportTemplateController::class)->name('admin.sales.import.template');
        Route::get('/admin/sales/import', AdminSalesImportPageController::class)->name('admin.sales.import.page');
        Route::post('/admin/sales/import/preview', AdminSalesImportPreviewController::class)->name('admin.sales.import.preview');
        Route::post('/admin/sales/import/commit', AdminSalesImportCommitController::class)->name('admin.sales.import.commit');
        Route::get('/admin/sales/create', AdminSalesCreateController::class)->name('admin.sales.create');
        Route::post('/admin/sales', AdminSalesStoreController::class)->name('admin.sales.store');
        Route::get('/admin/sales/{sale}/edit', AdminSalesEditController::class)->name('admin.sales.edit');
        Route::put('/admin/sales/{sale}', AdminSalesUpdateController::class)->name('admin.sales.update');
        Route::delete('/admin/sales/{sale}', AdminSalesDeleteController::class)->name('admin.sales.destroy');
    });
    Route::middleware('permission:manage sales|manage own sales|view sales')->group(function () {
        Route::get('/admin/sales', AdminSalesListController::class)->name('admin.sales.list');
        Route::get('/admin/sales/{sale}', AdminSalesShowController::class)->name('admin.sales.show');
    });

    // ---- Company (manage companies OR own) ----
    Route::middleware('permission:manage companies|manage own companies')->group(function () {
        Route::get('/admin/company/export', AdminCompanyExportController::class)->name('admin.company.export');
        Route::get('/admin/company/import', AdminCompanyImportPageController::class)->name('admin.company.import');
        Route::get('/admin/company/import/template', AdminCompanyImportTemplateController::class)->name('admin.company.import.template');
        Route::post('/admin/company/import/preview', AdminCompanyImportPreviewController::class)->name('admin.company.import.preview');
        Route::post('/admin/company/import', AdminCompanyImportCommitController::class)->name('admin.company.import.run');
        Route::get('/admin/company/create', AdminCompanyCreateController::class)->name('admin.company.create');
        Route::post('/admin/company', AdminCompanyStoreController::class)->name('admin.company.store');
        Route::get('/admin/company/{company}/edit', AdminCompanyEditController::class)->name('admin.company.edit');
        Route::put('/admin/company/{company}', AdminCompanyUpdateController::class)->name('admin.company.update');
        Route::delete('/admin/company/{company}', AdminCompanyDeleteController::class)->name('admin.company.destroy');
        Route::get('/admin/company/{company}/members/export', AdminCompanyMembersExportController::class)->name('admin.company.members.export');
    });
    Route::middleware('permission:manage companies|manage own companies|view companies')->group(function () {
        Route::get('/admin/company', AdminCompanyListController::class)->name('admin.company.list');
        Route::get('/admin/company/{company}', AdminCompanyShowController::class)->name('admin.company.show');
        Route::get('/admin/company/{company}/members', AdminCompanyMembersController::class)->name('admin.company.members');
    });

    // ---- Client error logs (super_admin only) ----
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/admin/client-error-logs', [\App\Http\Controllers\Admin\ClientErrorLogController::class, 'index'])->name('admin.client-error-logs.index');
        Route::delete('/admin/client-error-logs/{clientErrorLog}', [\App\Http\Controllers\Admin\ClientErrorLogController::class, 'destroy'])->name('admin.client-error-logs.destroy');
    });

    // ---- Database backups (super_admin only) ----
    Route::middleware('role:super_admin')->group(function () {
        Route::get('/admin/database-backup', [\App\Http\Controllers\Admin\DatabaseBackup\AdminDatabaseBackupController::class, 'index'])->name('admin.database-backup.index');
        Route::get('/admin/database-backup/{filename}/download', [\App\Http\Controllers\Admin\DatabaseBackup\AdminDatabaseBackupController::class, 'download'])->name('admin.database-backup.download');
    });

    // ---- Admin user management (permission-based) ----
    Route::middleware('permission:manage users|manage admin users')->group(function () {
        Route::get('/admin/admin-users/create', \App\Http\Controllers\Admin\AdminUser\Create\AdminUserCreateController::class)->name('admin.admin-users.create');
        Route::post('/admin/admin-users', \App\Http\Controllers\Admin\AdminUser\Store\AdminUserStoreController::class)->name('admin.admin-users.store');
        Route::get('/admin/admin-users/{adminUser}/edit', \App\Http\Controllers\Admin\AdminUser\Edit\AdminUserEditController::class)->name('admin.admin-users.edit');
        Route::put('/admin/admin-users/{adminUser}', \App\Http\Controllers\Admin\AdminUser\Update\AdminUserUpdateController::class)->name('admin.admin-users.update');
        Route::put('/admin/admin-users/{adminUser}/ledger-limits', \App\Http\Controllers\Admin\AdminUser\LedgerLimits\AdminUserLedgerLimitsController::class)->name('admin.admin-users.ledger-limits');
        Route::delete('/admin/admin-users/{adminUser}', \App\Http\Controllers\Admin\AdminUser\Delete\AdminUserDeleteController::class)->name('admin.admin-users.destroy');
    });
    Route::middleware('permission:manage users|manage admin users|view admin users')->group(function () {
        Route::get('/admin/admin-users', \App\Http\Controllers\Admin\AdminUser\Index\AdminUserIndexController::class)->name('admin.admin-users.index');
        Route::get('/admin/admin-users/{userId}/logs', \App\Http\Controllers\Admin\AdminUser\Logs\AdminUserLogsController::class)->whereNumber('userId')->name('admin.admin-users.logs');
        Route::get('/admin/admin-users/{adminUser}', \App\Http\Controllers\Admin\AdminUser\Show\AdminUserShowController::class)->name('admin.admin-users.show');
    });

    // ---- Role management (permission-based) ----
    Route::middleware('permission:manage roles')->group(function () {
        Route::get('/admin/roles/create', \App\Http\Controllers\Admin\Role\Create\AdminRoleCreateController::class)->name('admin.roles.create');
        Route::post('/admin/roles', \App\Http\Controllers\Admin\Role\Store\AdminRoleStoreController::class)->name('admin.roles.store');
        Route::get('/admin/roles/{role}/edit', \App\Http\Controllers\Admin\Role\Edit\AdminRoleEditController::class)->name('admin.roles.edit');
        Route::put('/admin/roles/{role}', \App\Http\Controllers\Admin\Role\Update\AdminRoleUpdateController::class)->name('admin.roles.update');
        Route::put('/admin/roles/{role}/ledger-limits', \App\Http\Controllers\Admin\Role\LedgerLimits\AdminRoleLedgerLimitsController::class)->name('admin.roles.ledger-limits');
        Route::delete('/admin/roles/{role}', \App\Http\Controllers\Admin\Role\Delete\AdminRoleDeleteController::class)->name('admin.roles.destroy');
    });
    Route::middleware('permission:manage roles|view roles')->group(function () {
        Route::get('/admin/roles', \App\Http\Controllers\Admin\Role\Index\AdminRoleIndexController::class)->name('admin.roles.index');
        Route::get('/admin/roles/{role}', \App\Http\Controllers\Admin\Role\Show\AdminRoleShowController::class)->name('admin.roles.show');
    });
});

// Temporary DB backup download — remove after use
Route::get('/download-db-backup', function () {
    $file = storage_path('app/ashhealthcare_backup_20260521_232602.sql');

    return response()->download($file, 'ashhealthcare_backup_20260521_232602.sql');
})->name('db.backup.download');
