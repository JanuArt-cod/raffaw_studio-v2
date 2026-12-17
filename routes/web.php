<?php

use App\Http\Controllers\Admin\Auth\AdminAuthController;
use App\Http\Controllers\Admin\Catalog\AdminBlogController;
use App\Http\Controllers\Admin\Catalog\AdminServiceController;
use App\Http\Controllers\Admin\Catalog\AdminServiceFormFieldController;
use App\Http\Controllers\Admin\Catalog\AdminServiceWorkflowController;
use App\Http\Controllers\Admin\Catalog\AdminShowcaseController;
use App\Http\Controllers\Admin\Operations\AdminCustomerController;
use App\Http\Controllers\Admin\Operations\AdminInquiryController;
use App\Http\Controllers\Admin\Operations\AdminOrderController;
use App\Http\Controllers\Admin\Operations\AdminOrderPaymentController;
use App\Http\Controllers\Admin\Operations\AdminQuotationController;
use App\Http\Controllers\Admin\System\AdminDashboardController;
use App\Http\Controllers\Admin\System\AdminSiteSettingController;
use App\Http\Controllers\Admin\System\AdminUserRoleController;
use App\Http\Controllers\PublicSite\PublicBlogController;
use App\Http\Controllers\PublicSite\PublicInquiryController;
use App\Http\Controllers\PublicSite\PublicPageController;
use App\Http\Controllers\PublicSite\PublicStatusCheckController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/', [PublicPageController::class, 'home'])->name('public.home');
Route::get('/layanan', [PublicPageController::class, 'services'])->name('public.services');
Route::get('/layanan/{service:slug}', [PublicPageController::class, 'serviceDetail'])->name('public.services.show');
Route::get('/portofolio', [PublicPageController::class, 'portfolios'])->name('public.portfolios');
Route::get('/produk-digital', [PublicPageController::class, 'digitalProducts'])->name('public.digital-products');
Route::get('/tentang-kami', [PublicPageController::class, 'about'])->name('public.about');
Route::get('/kontak', [PublicPageController::class, 'contact'])->name('public.contact');

Route::get('/blog', [PublicBlogController::class, 'index'])->name('public.blog.index');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('public.blog.show');
Route::get('/sitemap.xml', [PublicBlogController::class, 'sitemap'])->name('public.sitemap');

Route::get('/ajukan', [PublicInquiryController::class, 'create'])->name('public.inquiries.create');
Route::post('/ajukan', [PublicInquiryController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('public.inquiries.store');

Route::get('/cek-status', [PublicStatusCheckController::class, 'index'])
    ->middleware('throttle:30,1')
    ->name('public.status-check');

/*
|--------------------------------------------------------------------------
| Admin Routes (Prefix /admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
    });

    Route::middleware(['auth', 'admin.active'])->group(function () {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        Route::get('/', [AdminDashboardController::class, 'index'])
            ->middleware('permission:dashboard,view')
            ->name('dashboard');

        Route::get('/more', function () {
            return Inertia::render('admin/More');
        })->name('more');

        Route::get('/users-roles', [AdminUserRoleController::class, 'index'])
            ->middleware('permission:users,view')
            ->name('users-roles.index');

        Route::post('/users', [AdminUserRoleController::class, 'storeUser'])
            ->middleware('permission:users,create')
            ->name('users.store');

        Route::put('/users/{user}', [AdminUserRoleController::class, 'updateUser'])
            ->middleware('permission:users,update')
            ->name('users.update');

        Route::post('/roles', [AdminUserRoleController::class, 'storeRole'])
            ->middleware('permission:roles,create')
            ->name('roles.store');

        Route::put('/roles/{role}', [AdminUserRoleController::class, 'updateRole'])
            ->middleware('permission:roles,update')
            ->name('roles.update');

        Route::delete('/roles/{role}', [AdminUserRoleController::class, 'destroyRole'])
            ->middleware('permission:roles,delete')
            ->name('roles.destroy');

        Route::get('/settings', [AdminSiteSettingController::class, 'edit'])
            ->middleware('permission:settings,view')
            ->name('settings.edit');

        Route::put('/settings', [AdminSiteSettingController::class, 'update'])
            ->middleware('permission:settings,update')
            ->name('settings.update');

        Route::post('/settings/reset-public-content', [AdminSiteSettingController::class, 'resetPublicContent'])
            ->middleware('permission:settings,update')
            ->name('settings.reset-public-content');

        Route::get('/services', [AdminServiceController::class, 'index'])
            ->middleware('permission:services,view')
            ->name('services.index');

        Route::post('/services', [AdminServiceController::class, 'store'])
            ->middleware('permission:services,create')
            ->name('services.store');

        Route::put('/services/{service}', [AdminServiceController::class, 'update'])
            ->middleware('permission:services,update')
            ->name('services.update');

        Route::patch('/services/{service}/toggle-status', [AdminServiceController::class, 'toggleStatus'])
            ->middleware('permission:services,update')
            ->name('services.toggle-status');

        Route::post('/service-categories', [AdminServiceController::class, 'storeCategory'])
            ->middleware('permission:services,create')
            ->name('service-categories.store');

        Route::put('/service-categories/{category}', [AdminServiceController::class, 'updateCategory'])
            ->middleware('permission:services,update')
            ->name('service-categories.update');

        Route::post('/services/{service}/fields', [AdminServiceFormFieldController::class, 'store'])
            ->middleware('permission:services,update')
            ->name('services.fields.store');

        Route::put('/services/{service}/fields/{field}', [AdminServiceFormFieldController::class, 'update'])
            ->middleware('permission:services,update')
            ->name('services.fields.update');

        Route::patch('/services/{service}/fields/{field}/reorder', [AdminServiceFormFieldController::class, 'reorder'])
            ->middleware('permission:services,update')
            ->name('services.fields.reorder');

        Route::delete('/services/{service}/fields/{field}', [AdminServiceFormFieldController::class, 'destroy'])
            ->middleware('permission:services,update')
            ->name('services.fields.destroy');

        Route::patch('/services/{service}/toggle-featured', [AdminServiceController::class, 'toggleFeatured'])
            ->middleware('permission:services,update')
            ->name('services.toggle-featured');

        Route::get('/workflows', [AdminServiceWorkflowController::class, 'index'])
            ->middleware('permission:workflows,view')
            ->name('workflows.index');

        Route::post('/services/{service}/workflows', [AdminServiceWorkflowController::class, 'publish'])
            ->middleware('permission:workflows,update')
            ->name('services.workflows.publish');

        Route::get('/portfolios', [AdminShowcaseController::class, 'index'])
            ->middleware('permission:portfolios,view')
            ->name('portfolios.index');

        Route::post('/portfolios', [AdminShowcaseController::class, 'storePortfolio'])
            ->middleware('permission:portfolios,create')
            ->name('portfolios.store');

        Route::post('/portfolios/{portfolio}', [AdminShowcaseController::class, 'updatePortfolio'])
            ->middleware('permission:portfolios,update')
            ->name('portfolios.update');

        Route::patch('/portfolios/{portfolio}/toggle-publish', [AdminShowcaseController::class, 'togglePortfolioPublish'])
            ->middleware('permission:portfolios,update')
            ->name('portfolios.toggle-publish');

        Route::delete('/portfolios/{portfolio}', [AdminShowcaseController::class, 'destroyPortfolio'])
            ->middleware('permission:portfolios,delete')
            ->name('portfolios.destroy');

        Route::get('/digital-products', [AdminShowcaseController::class, 'index'])
            ->middleware('permission:digital_products,view')
            ->name('digital-products.index');

        Route::post('/digital-products', [AdminShowcaseController::class, 'storeDigitalProduct'])
            ->middleware('permission:digital_products,create')
            ->name('digital-products.store');

        Route::post('/digital-products/{digitalProduct}', [AdminShowcaseController::class, 'updateDigitalProduct'])
            ->middleware('permission:digital_products,update')
            ->name('digital-products.update');

        Route::patch('/digital-products/{digitalProduct}/toggle-publish', [AdminShowcaseController::class, 'toggleDigitalProductPublish'])
            ->middleware('permission:digital_products,update')
            ->name('digital-products.toggle-publish');

        Route::delete('/digital-products/{digitalProduct}', [AdminShowcaseController::class, 'destroyDigitalProduct'])
            ->middleware('permission:digital_products,delete')
            ->name('digital-products.destroy');

        Route::get('/blog', [AdminBlogController::class, 'index'])
            ->middleware('permission:blog,view')
            ->name('blog.index');

        Route::post('/blog', [AdminBlogController::class, 'store'])
            ->middleware('permission:blog,create')
            ->name('blog.store');

        Route::post('/blog/{blogPost}', [AdminBlogController::class, 'update'])
            ->middleware('permission:blog,update')
            ->name('blog.update');

        Route::patch('/blog/{blogPost}/toggle-publish', [AdminBlogController::class, 'togglePublish'])
            ->middleware('permission:blog,update')
            ->name('blog.toggle-publish');

        Route::delete('/blog/{blogPost}', [AdminBlogController::class, 'destroy'])
            ->middleware('permission:blog,delete')
            ->name('blog.destroy');

        Route::get('/inquiries', [AdminInquiryController::class, 'index'])
            ->middleware('permission:inquiries,view')
            ->name('inquiries.index');

        Route::get('/inquiries/{inquiry}', [AdminInquiryController::class, 'show'])
            ->middleware('permission:inquiries,view')
            ->name('inquiries.show');

        Route::patch('/inquiries/{inquiry}/status', [AdminInquiryController::class, 'updateStatus'])
            ->middleware('permission:inquiries,update')
            ->name('inquiries.status');

        Route::post('/inquiries/{inquiry}/link-customer', [AdminInquiryController::class, 'linkCustomer'])
            ->middleware('permission:inquiries,update')
            ->name('inquiries.link-customer');

        Route::post('/inquiries/{inquiry}/create-customer', [AdminInquiryController::class, 'createCustomer'])
            ->middleware('permission:inquiries,update')
            ->name('inquiries.create-customer');

        Route::get('/customers', [AdminCustomerController::class, 'index'])
            ->middleware('permission:customers,view')
            ->name('customers.index');

        Route::post('/customers', [AdminCustomerController::class, 'store'])
            ->middleware('permission:customers,create')
            ->name('customers.store');

        Route::get('/customers/{customer}', [AdminCustomerController::class, 'show'])
            ->middleware('permission:customers,view')
            ->name('customers.show');

        Route::put('/customers/{customer}', [AdminCustomerController::class, 'update'])
            ->middleware('permission:customers,update')
            ->name('customers.update');

        Route::patch('/customers/{customer}/toggle-status', [AdminCustomerController::class, 'toggleStatus'])
            ->middleware('permission:customers,update')
            ->name('customers.toggle-status');

        Route::delete('/customers/{customer}', [AdminCustomerController::class, 'destroy'])
            ->middleware('permission:customers,delete')
            ->name('customers.destroy');

        Route::get('/quotations', [AdminQuotationController::class, 'index'])
            ->middleware('permission:quotations,view')
            ->name('quotations.index');

        Route::get('/quotations/create', [AdminQuotationController::class, 'create'])
            ->middleware('permission:quotations,create')
            ->name('quotations.create');

        Route::post('/quotations', [AdminQuotationController::class, 'store'])
            ->middleware('permission:quotations,create')
            ->name('quotations.store');

        Route::get('/quotations/{quotation}', [AdminQuotationController::class, 'show'])
            ->middleware('permission:quotations,view')
            ->name('quotations.show');

        Route::get('/quotations/{quotation}/edit', [AdminQuotationController::class, 'edit'])
            ->middleware('permission:quotations,update')
            ->name('quotations.edit');

        Route::put('/quotations/{quotation}', [AdminQuotationController::class, 'update'])
            ->middleware('permission:quotations,update')
            ->name('quotations.update');

        Route::patch('/quotations/{quotation}/status', [AdminQuotationController::class, 'updateStatus'])
            ->middleware('permission:quotations,update')
            ->name('quotations.status');

        Route::post('/quotations/{quotation}/revise', [AdminQuotationController::class, 'revise'])
            ->middleware('permission:quotations,create')
            ->name('quotations.revise');

        Route::get('/quotations/{quotation}/pdf', [AdminQuotationController::class, 'pdf'])
            ->middleware('permission:quotations,view')
            ->name('quotations.pdf');

        Route::delete('/quotations/{quotation}', [AdminQuotationController::class, 'destroy'])
            ->middleware('permission:quotations,delete')
            ->name('quotations.destroy');

        Route::get('/orders', [AdminOrderController::class, 'index'])
            ->middleware('permission:orders,view')
            ->name('orders.index');

        Route::get('/orders/create', [AdminOrderController::class, 'create'])
            ->middleware('permission:orders,create')
            ->name('orders.create');

        Route::post('/orders', [AdminOrderController::class, 'store'])
            ->middleware('permission:orders,create')
            ->name('orders.store');

        Route::get('/orders/{order}', [AdminOrderController::class, 'show'])
            ->middleware('permission:orders,view')
            ->name('orders.show');

        Route::put('/orders/{order}', [AdminOrderController::class, 'update'])
            ->middleware('permission:orders,update')
            ->name('orders.update');

        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])
            ->middleware('permission:orders,update')
            ->name('orders.status');

        Route::post('/orders/{order}/stages/{stage}/complete', [AdminOrderController::class, 'completeStage'])
            ->middleware('permission:orders,update')
            ->name('orders.stages.complete');

        Route::delete('/orders/{order}', [AdminOrderController::class, 'destroy'])
            ->middleware('permission:orders,delete')
            ->name('orders.destroy');

        Route::post('/orders/{order}/payments', [AdminOrderPaymentController::class, 'store'])
            ->middleware('permission:orders,update')
            ->name('orders.payments.store');

        Route::get('/payments', [AdminOrderPaymentController::class, 'index'])
            ->middleware('permission:orders,view')
            ->name('payments.index');
    });
});