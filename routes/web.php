<?php

use App\Http\Controllers\Account\AddressController as AccountAddressController;
use App\Http\Controllers\Account\AppointmentController as AccountAppointmentController;
use App\Http\Controllers\Account\AuthController as AccountAuthController;
use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Account\EnquiryController as AccountEnquiryController;
use App\Http\Controllers\Account\FavouriteController as AccountFavouriteController;
use App\Http\Controllers\Account\FeedbackController as AccountFeedbackController;
use App\Http\Controllers\Account\InvoiceController as AccountInvoiceController;
use App\Http\Controllers\Account\MeasurementController as AccountMeasurementController;
use App\Http\Controllers\Account\NotificationController as AccountNotificationController;
use App\Http\Controllers\Account\OrderController as AccountOrderController;
use App\Http\Controllers\Account\PasswordResetController as AccountPasswordResetController;
use App\Http\Controllers\Account\ProfileController as AccountProfileController;
use App\Http\Controllers\Account\QuotationController as AccountQuotationController;
use App\Http\Controllers\Account\SettingsController as AccountSettingsController;
use App\Http\Controllers\Admin\AppointmentController as AdminAppointmentController;
use App\Http\Controllers\Admin\AuditController as AdminAuditController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\AvailabilityController as AdminAvailabilityController;
use App\Http\Controllers\Admin\CalendarController as AdminCalendarController;
use App\Http\Controllers\Admin\ContentController as AdminContentController;
use App\Http\Controllers\Admin\CustomerController as AdminCustomerController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EmailLogController as AdminEmailLogController;
use App\Http\Controllers\Admin\EnquiryController as AdminEnquiryController;
use App\Http\Controllers\Admin\FabricController as AdminFabricController;
use App\Http\Controllers\Admin\FeedbackController as AdminFeedbackController;
use App\Http\Controllers\Admin\GalleryController as AdminGalleryController;
use App\Http\Controllers\Admin\InstitutionController as AdminInstitutionController;
use App\Http\Controllers\Admin\InventoryController as AdminInventoryController;
use App\Http\Controllers\Admin\InvoiceController as AdminInvoiceController;
use App\Http\Controllers\Admin\MeasurementController as AdminMeasurementController;
use App\Http\Controllers\Admin\MessageController as AdminMessageController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\QuotationController as AdminQuotationController;
use App\Http\Controllers\Admin\ReportController as AdminReportController;
use App\Http\Controllers\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AssistantController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Admin\CompanyProductController as AdminCompanyProductController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\FuelCompanyController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaymentWebhookController;
use App\Http\Controllers\PublicDocumentController;
use App\Http\Controllers\ResendWebhookController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\ShopOrderController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TrackOrderController;
use App\Http\Controllers\Admin\ShopOrderController as AdminShopOrderController;
use App\Http\Controllers\Admin\ShopPaymentController as AdminShopPaymentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/about-us', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');

Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
Route::get('/services/{service}', [ServiceController::class, 'show'])->name('services.show');

Route::get('/school-uniforms', [ServiceController::class, 'show'])
    ->defaults('service', 'school-uniform-tailoring')->name('services.school');
Route::get('/corporate-uniforms', [ServiceController::class, 'show'])
    ->defaults('service', 'corporate-uniforms')->name('services.corporate');
Route::get('/hotel-uniforms', [ServiceController::class, 'show'])
    ->defaults('service', 'hotel-staff-uniform-tailoring')->name('services.hotel');
Route::get('/hospital-uniforms', [ServiceController::class, 'show'])
    ->defaults('service', 'hospital-staff-uniform-tailoring')->name('services.hospital');
Route::get('/custom-suits', [ServiceController::class, 'show'])
    ->defaults('service', 'custom-suits')->name('services.suits');

/*
|--------------------------------------------------------------------------
| Petrol pump uniform collections
|--------------------------------------------------------------------------
| One independent collection per company: HPCL, BPCL, IndianOil and MNGL.
| The old "iocl" address redirects to the IndianOil collection.
*/

Route::get('/petrol-pump-uniforms', [FuelCompanyController::class, 'index'])->name('fuel.index');
Route::get('/winter-collection', [FuelCompanyController::class, 'winter'])->name('fuel.winter');
Route::get('/petrol-pump-uniforms/{company}', [FuelCompanyController::class, 'show'])->name('fuel.show');
Route::get('/petrol-pump-uniforms/{company}/{product}', [FuelCompanyController::class, 'product'])
    ->whereNumber('product')->name('fuel.product');

Route::get('/gallery', [GalleryController::class, 'index'])->name('gallery');

Route::get('/book-appointment', [AppointmentController::class, 'create'])->name('appointments.create');
Route::post('/book-appointment', [AppointmentController::class, 'store'])
    ->middleware('throttle:12,1')->name('appointments.store');
Route::get('/book-appointment/confirmation/{reference}', [AppointmentController::class, 'confirmation'])
    ->name('appointments.confirmation');

Route::get('/bulk-quotation', [EnquiryController::class, 'create'])->name('quotes.create');
Route::post('/bulk-quotation', [EnquiryController::class, 'store'])
    ->middleware('throttle:12,1')->name('quotes.store');
Route::get('/bulk-quotation/confirmation/{reference}', [EnquiryController::class, 'confirmation'])
    ->name('quotes.confirmation');

// Professional service enquiry form (school, hotel, hospital and corporate
// uniform tailoring). Petrol pump collections keep the bulk quotation form.
Route::get('/enquiry', [EnquiryController::class, 'serviceCreate'])->name('enquiry.create');
Route::post('/enquiry', [EnquiryController::class, 'serviceStore'])
    ->middleware('throttle:12,1')->name('enquiry.store');
Route::get('/enquiry/confirmation/{reference}', [EnquiryController::class, 'serviceConfirmation'])
    ->name('enquiry.confirmation');

Route::get('/contact-us', [ContactController::class, 'index'])->name('contact');
Route::post('/contact-us', [ContactController::class, 'store'])
    ->middleware('throttle:10,1')->name('contact.store');

/*
|--------------------------------------------------------------------------
| Shop: cart, checkout and customer orders
|--------------------------------------------------------------------------
| Only products with a price set by the administrator can be bought. Every
| other product keeps the enquiry workflow.
*/

Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{key}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{key}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');

Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/checkout', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')->name('checkout.store');

Route::get('/shop-orders', [ShopOrderController::class, 'index'])
    ->middleware('auth')->name('shop-orders.index');
Route::get('/shop-orders/{shopOrder}/confirmation', [ShopOrderController::class, 'confirmation'])
    ->name('shop-orders.confirmation');
Route::get('/shop-orders/{shopOrder}/invoice', [ShopOrderController::class, 'invoice'])
    ->name('shop-orders.invoice');
Route::get('/shop-orders/{shopOrder}', [ShopOrderController::class, 'show'])
    ->name('shop-orders.show');

/*
|--------------------------------------------------------------------------
| Online payments
|--------------------------------------------------------------------------
| PhonePe and Razorpay pages redirect back here. Payment status is always
| fetched from the gateway on the server. Webhooks are signed.
*/

Route::get('/payment/{payment}', [PaymentController::class, 'pay'])
    ->middleware('throttle:30,1')->name('payments.pay');
Route::post('/payment/order/{shopOrder}/retry', [PaymentController::class, 'retry'])
    ->middleware('throttle:10,1')->name('payments.retry');
Route::get('/payment/{payment}/return/phonepe', [PaymentController::class, 'phonePeReturn'])
    ->name('payments.phonepe.return');
Route::post('/payment/{payment}/callback/razorpay', [PaymentController::class, 'razorpayCallback'])
    ->name('payments.razorpay.callback');
Route::get('/payment/{payment}/result', [PaymentController::class, 'result'])
    ->name('payments.result');
Route::get('/payment/{payment}/receipt', [PaymentController::class, 'receipt'])
    ->name('payments.receipt');

Route::post('/webhooks/phonepe', [PaymentWebhookController::class, 'phonePe'])
    ->name('webhooks.phonepe');
Route::post('/webhooks/razorpay', [PaymentWebhookController::class, 'razorpay'])
    ->name('webhooks.razorpay');

// Resend delivery updates. Signed with Svix headers.
Route::post('/webhooks/resend', [ResendWebhookController::class, 'handle'])
    ->name('webhooks.resend');

Route::get('/track-order', [TrackOrderController::class, 'index'])->name('track.index');
Route::post('/track-order', [TrackOrderController::class, 'lookup'])
    ->middleware('throttle:10,1')->name('track.lookup');
Route::get('/track-order/{shopOrder}', [TrackOrderController::class, 'show'])->name('track.show');

Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('legal.terms');
Route::get('/appointment-policy', [PageController::class, 'appointmentPolicy'])->name('legal.appointments');

Route::post('/kings-assistant/message', [AssistantController::class, 'message'])
    ->middleware('throttle:40,1')->name('assistant.message');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::get('/robots.txt', fn () => response(
    "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /account\nDisallow: /book-appointment/confirmation\nDisallow: /bulk-quotation/confirmation\n\nSitemap: ".route('sitemap')."\n",
    200,
    ['Content-Type' => 'text/plain']
))->name('robots');

/*
|--------------------------------------------------------------------------
| Secure customer documents (token links)
|--------------------------------------------------------------------------
*/

Route::get('/quotation/{token}', [PublicDocumentController::class, 'quotation'])->name('quotations.public');
Route::get('/quotation/{token}/pdf', [PublicDocumentController::class, 'quotationPdf'])->name('quotations.public.pdf');
Route::get('/invoice/{token}', [PublicDocumentController::class, 'invoice'])->name('invoices.public');
Route::get('/invoice/{token}/pdf', [PublicDocumentController::class, 'invoicePdf'])->name('invoices.public.pdf');

/*
|--------------------------------------------------------------------------
| Customer account
|--------------------------------------------------------------------------
*/

// Email verification links (signed URLs).
Route::get('/email/verify/{id}/{hash}', [AccountAuthController::class, 'verifyEmail'])
    ->middleware(['auth', 'signed', 'throttle:12,1'])->name('verification.verify');
Route::post('/email/verification-notification', [AccountAuthController::class, 'resendVerification'])
    ->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::prefix('account')->name('account.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AccountAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AccountAuthController::class, 'login'])
            ->middleware('throttle:10,1')->name('login.attempt');
        Route::get('register', [AccountAuthController::class, 'showRegister'])->name('register');
        Route::post('register', [AccountAuthController::class, 'register'])
            ->middleware('throttle:6,1')->name('register.store');

        Route::get('forgot-password', [AccountPasswordResetController::class, 'showRequest'])->name('password.request');
        Route::post('forgot-password', [AccountPasswordResetController::class, 'sendLink'])
            ->middleware('throttle:6,1')->name('password.email');
        Route::get('reset-password/{token}', [AccountPasswordResetController::class, 'showReset'])->name('password.reset');
        Route::post('reset-password', [AccountPasswordResetController::class, 'reset'])
            ->middleware('throttle:10,1')->name('password.reset.store');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AccountAuthController::class, 'logout'])->name('logout');
        Route::get('/', [AccountDashboardController::class, 'index'])->name('dashboard');

        Route::get('profile', [AccountProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile', [AccountProfileController::class, 'update'])->name('profile.update');
        Route::put('password', [AccountProfileController::class, 'updatePassword'])->name('password.update');

        Route::get('settings', [AccountSettingsController::class, 'index'])->name('settings');

        Route::get('addresses', [AccountAddressController::class, 'index'])->name('addresses.index');
        Route::post('addresses', [AccountAddressController::class, 'store'])->name('addresses.store');
        Route::put('addresses/{address}', [AccountAddressController::class, 'update'])->name('addresses.update');
        Route::delete('addresses/{address}', [AccountAddressController::class, 'destroy'])->name('addresses.destroy');
        Route::patch('addresses/{address}/default', [AccountAddressController::class, 'setDefault'])->name('addresses.default');

        Route::get('appointments', [AccountAppointmentController::class, 'index'])->name('appointments.index');
        Route::get('enquiries', [AccountEnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [AccountEnquiryController::class, 'show'])->name('enquiries.show');

        Route::get('orders', [AccountOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [AccountOrderController::class, 'show'])->name('orders.show');

        Route::get('measurements', [AccountMeasurementController::class, 'index'])->name('measurements.index');

        Route::get('quotations', [AccountQuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/{quotation}', [AccountQuotationController::class, 'show'])->name('quotations.show');
        Route::get('quotations/{quotation}/pdf', [AccountQuotationController::class, 'pdf'])->name('quotations.pdf');

        Route::get('invoices', [AccountInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{invoice}', [AccountInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/pdf', [AccountInvoiceController::class, 'pdf'])->name('invoices.pdf');

        Route::get('favourites', [AccountFavouriteController::class, 'index'])->name('favourites.index');
        Route::post('favourites/{service}', [AccountFavouriteController::class, 'toggle'])->name('favourites.toggle');

        Route::get('feedback', [AccountFeedbackController::class, 'create'])->name('feedback.create');
        Route::post('feedback', [AccountFeedbackController::class, 'store'])->name('feedback.store');

        Route::get('notifications', [AccountNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [AccountNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [AccountNotificationController::class, 'read'])->name('notifications.read');
    });
});

/*
|--------------------------------------------------------------------------
| Admin dashboard
|--------------------------------------------------------------------------
*/

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [AdminAuthController::class, 'login'])
            ->middleware('throttle:10,1')->name('login.attempt');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
        Route::put('profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

        Route::get('appointments', [AdminAppointmentController::class, 'index'])->name('appointments.index');
        Route::get('appointments/{appointment}', [AdminAppointmentController::class, 'show'])->name('appointments.show');
        Route::patch('appointments/{appointment}/status', [AdminAppointmentController::class, 'updateStatus'])
            ->name('appointments.status');
        Route::patch('appointments/{appointment}/reschedule', [AdminAppointmentController::class, 'reschedule'])
            ->name('appointments.reschedule');

        Route::get('enquiries', [AdminEnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [AdminEnquiryController::class, 'show'])->name('enquiries.show');
        Route::patch('enquiries/{enquiry}', [AdminEnquiryController::class, 'update'])->name('enquiries.update');
        Route::patch('enquiries/{enquiry}/respond', [AdminEnquiryController::class, 'respond'])
            ->middleware('throttle:20,1')->name('enquiries.respond');

        Route::get('messages', [AdminMessageController::class, 'index'])->name('messages.index');
        Route::patch('messages/{message}', [AdminMessageController::class, 'update'])->name('messages.update');

        Route::get('customers', [AdminCustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{phone}', [AdminCustomerController::class, 'show'])->name('customers.show');

        Route::get('institutions', [AdminInstitutionController::class, 'index'])->name('institutions.index');
        Route::get('institutions/create', [AdminInstitutionController::class, 'create'])->name('institutions.create');
        Route::post('institutions', [AdminInstitutionController::class, 'store'])->name('institutions.store');
        Route::get('institutions/{institution}', [AdminInstitutionController::class, 'show'])->name('institutions.show');
        Route::get('institutions/{institution}/edit', [AdminInstitutionController::class, 'edit'])->name('institutions.edit');
        Route::put('institutions/{institution}', [AdminInstitutionController::class, 'update'])->name('institutions.update');
        Route::delete('institutions/{institution}', [AdminInstitutionController::class, 'destroy'])->name('institutions.destroy');

        Route::get('payments', [AdminShopPaymentController::class, 'index'])->name('shop-payments.index');
        Route::get('emails', [AdminEmailLogController::class, 'index'])->name('emails.index');

        Route::get('shop-orders', [AdminShopOrderController::class, 'index'])->name('shop-orders.index');
        Route::get('shop-orders/{shopOrder}', [AdminShopOrderController::class, 'show'])->name('shop-orders.show');
        Route::get('shop-orders/{shopOrder}/invoice', [AdminShopOrderController::class, 'invoice'])->name('shop-orders.invoice');
        Route::patch('shop-orders/{shopOrder}/status', [AdminShopOrderController::class, 'updateStatus'])
            ->name('shop-orders.status');
        Route::patch('shop-orders/{shopOrder}/payment', [AdminShopOrderController::class, 'updatePayment'])
            ->name('shop-orders.payment');
        Route::patch('shop-orders/{shopOrder}/shipping', [AdminShopOrderController::class, 'updateShipping'])
            ->name('shop-orders.shipping');
        Route::patch('shop-orders/{shopOrder}/notes', [AdminShopOrderController::class, 'updateNotes'])
            ->name('shop-orders.notes');

        Route::get('orders', [AdminOrderController::class, 'index'])->name('orders.index');
        Route::get('orders/create', [AdminOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [AdminOrderController::class, 'store'])->name('orders.store');
        Route::get('orders/{order}', [AdminOrderController::class, 'show'])->name('orders.show');
        Route::put('orders/{order}', [AdminOrderController::class, 'update'])->name('orders.update');
        Route::patch('orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
        Route::post('orders/{order}/items', [AdminOrderController::class, 'storeItem'])->name('orders.items.store');
        Route::delete('orders/{order}/items/{item}', [AdminOrderController::class, 'destroyItem'])->name('orders.items.destroy');

        Route::get('measurements', [AdminMeasurementController::class, 'index'])->name('measurements.index');
        Route::get('measurements/create', [AdminMeasurementController::class, 'create'])->name('measurements.create');
        Route::post('measurements', [AdminMeasurementController::class, 'store'])->name('measurements.store');
        Route::get('measurements/{measurement}', [AdminMeasurementController::class, 'show'])->name('measurements.show');
        Route::get('measurements/{measurement}/edit', [AdminMeasurementController::class, 'edit'])->name('measurements.edit');
        Route::put('measurements/{measurement}', [AdminMeasurementController::class, 'update'])->name('measurements.update');
        Route::delete('measurements/{measurement}', [AdminMeasurementController::class, 'destroy'])->name('measurements.destroy');

        Route::get('quotations', [AdminQuotationController::class, 'index'])->name('quotations.index');
        Route::get('quotations/create', [AdminQuotationController::class, 'create'])->name('quotations.create');
        Route::post('quotations', [AdminQuotationController::class, 'store'])->name('quotations.store');
        Route::get('quotations/{quotation}', [AdminQuotationController::class, 'show'])->name('quotations.show');
        Route::get('quotations/{quotation}/edit', [AdminQuotationController::class, 'edit'])->name('quotations.edit');
        Route::put('quotations/{quotation}', [AdminQuotationController::class, 'update'])->name('quotations.update');
        Route::patch('quotations/{quotation}/status', [AdminQuotationController::class, 'updateStatus'])->name('quotations.status');
        Route::delete('quotations/{quotation}', [AdminQuotationController::class, 'destroy'])->name('quotations.destroy');
        Route::get('quotations/{quotation}/pdf', [AdminQuotationController::class, 'pdf'])->name('quotations.pdf');
        Route::post('quotations/{quotation}/invoice', [AdminQuotationController::class, 'createInvoice'])->name('quotations.invoice');

        Route::get('invoices', [AdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/create', [AdminInvoiceController::class, 'create'])->name('invoices.create');
        Route::post('invoices', [AdminInvoiceController::class, 'store'])->name('invoices.store');
        Route::get('invoices/{invoice}', [AdminInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/edit', [AdminInvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('invoices/{invoice}', [AdminInvoiceController::class, 'update'])->name('invoices.update');
        Route::patch('invoices/{invoice}/payment', [AdminInvoiceController::class, 'recordPayment'])->name('invoices.payment');
        Route::delete('invoices/{invoice}', [AdminInvoiceController::class, 'destroy'])->name('invoices.destroy');
        Route::get('invoices/{invoice}/pdf', [AdminInvoiceController::class, 'pdf'])->name('invoices.pdf');

        Route::get('inventory', [AdminInventoryController::class, 'index'])->name('inventory.index');
        Route::patch('inventory/{companyProduct}', [AdminInventoryController::class, 'updateStock'])
            ->name('inventory.stock');

        Route::get('fabrics', [AdminFabricController::class, 'index'])->name('fabrics.index');
        Route::get('fabrics/create', [AdminFabricController::class, 'create'])->name('fabrics.create');
        Route::post('fabrics', [AdminFabricController::class, 'store'])->name('fabrics.store');
        Route::get('fabrics/{fabric}', [AdminFabricController::class, 'show'])->name('fabrics.show');
        Route::get('fabrics/{fabric}/edit', [AdminFabricController::class, 'edit'])->name('fabrics.edit');
        Route::put('fabrics/{fabric}', [AdminFabricController::class, 'update'])->name('fabrics.update');
        Route::delete('fabrics/{fabric}', [AdminFabricController::class, 'destroy'])->name('fabrics.destroy');
        Route::post('fabrics/{fabric}/movements', [AdminFabricController::class, 'storeMovement'])->name('fabrics.movements.store');

        Route::get('feedback', [AdminFeedbackController::class, 'index'])->name('feedback.index');
        Route::patch('feedback/{feedback}', [AdminFeedbackController::class, 'update'])->name('feedback.update');

        Route::get('notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/read-all', [AdminNotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('notifications/{notification}/read', [AdminNotificationController::class, 'read'])->name('notifications.read');

        Route::get('reports', [AdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [AdminReportController::class, 'export'])->name('reports.export');

        Route::get('calendar', [AdminCalendarController::class, 'index'])->name('calendar.index');
        Route::get('audit-log', [AdminAuditController::class, 'index'])->name('audit.index');

        Route::get('uniform-collections', [AdminCompanyProductController::class, 'index'])->name('company-products.index');
        Route::get('uniform-collections/create', [AdminCompanyProductController::class, 'create'])->name('company-products.create');
        Route::post('uniform-collections', [AdminCompanyProductController::class, 'store'])->name('company-products.store');
        Route::get('uniform-collections/{companyProduct}/edit', [AdminCompanyProductController::class, 'edit'])->name('company-products.edit');
        Route::put('uniform-collections/{companyProduct}', [AdminCompanyProductController::class, 'update'])->name('company-products.update');
        Route::delete('uniform-collections/{companyProduct}', [AdminCompanyProductController::class, 'destroy'])->name('company-products.destroy');
        Route::delete('uniform-collections/{companyProduct}/cover', [AdminCompanyProductController::class, 'destroyCover'])
            ->name('company-products.cover.destroy');

        Route::delete('uniform-collections/{companyProduct}/images/{image}', [AdminCompanyProductController::class, 'destroyImage'])
            ->name('company-products.images.destroy');

        Route::get('services', [AdminServiceController::class, 'index'])->name('services.index');
        Route::get('services/create', [AdminServiceController::class, 'create'])->name('services.create');
        Route::post('services', [AdminServiceController::class, 'store'])->name('services.store');
        Route::get('services/{service}/edit', [AdminServiceController::class, 'edit'])->name('services.edit');
        Route::put('services/{service}', [AdminServiceController::class, 'update'])->name('services.update');
        Route::delete('services/{service}', [AdminServiceController::class, 'destroy'])->name('services.destroy');

        Route::get('gallery', [AdminGalleryController::class, 'index'])->name('gallery.index');
        Route::post('gallery', [AdminGalleryController::class, 'store'])->name('gallery.store');
        Route::get('gallery/{gallery}/edit', [AdminGalleryController::class, 'edit'])->name('gallery.edit');
        Route::put('gallery/{gallery}', [AdminGalleryController::class, 'update'])->name('gallery.update');
        Route::delete('gallery/{gallery}', [AdminGalleryController::class, 'destroy'])->name('gallery.destroy');

        Route::get('availability', [AdminAvailabilityController::class, 'index'])->name('availability.index');
        Route::post('availability/days', [AdminAvailabilityController::class, 'storeDay'])->name('availability.days.store');
        Route::patch('availability/days/{day}/toggle', [AdminAvailabilityController::class, 'updateDay'])->name('availability.days.toggle');
        Route::delete('availability/days/{day}', [AdminAvailabilityController::class, 'destroyDay'])->name('availability.days.destroy');
        Route::get('availability/days/{day}', [AdminAvailabilityController::class, 'showDay'])->name('availability.days.show');
        Route::post('availability/days/{day}/slots/{slot}', [AdminAvailabilityController::class, 'toggleSlotBlock'])->name('availability.blocks.toggle');
        Route::post('availability/slots', [AdminAvailabilityController::class, 'storeSlot'])->name('availability.slots.store');
        Route::patch('availability/slots/{slot}/toggle', [AdminAvailabilityController::class, 'updateSlot'])->name('availability.slots.toggle');
        Route::delete('availability/slots/{slot}', [AdminAvailabilityController::class, 'destroySlot'])->name('availability.slots.destroy');

        Route::get('content', [AdminContentController::class, 'edit'])->name('content.edit');
        Route::put('content', [AdminContentController::class, 'update'])->name('content.update');
    });
});
