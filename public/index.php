<?php

/**
 * Hinabi Bakes - Front Controller
 */

// 1. Bootstrap configuration & autoloading
require_once dirname(__DIR__) . '/config/app.php';

use App\Core\Router;
use App\Controllers\HomeController;
use App\Controllers\ProductController;
use App\Controllers\AboutController;
use App\Controllers\ContactController;
use App\Controllers\AuthController;
use App\Controllers\ProfileController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\PreOrderController;
use App\Controllers\OrderController;
use App\Controllers\BakerController;
use App\Controllers\AdminController;

// 2. Initialize Router
$router = new Router();

// 3. Public Routes
$router->get('/', [HomeController::class, 'index']);
$router->get('/products', [ProductController::class, 'index']);
$router->post('/products/review', [ProductController::class, 'submitReview']);
$router->get('/about', [AboutController::class, 'index']);
$router->get('/contact', [ContactController::class, 'index']);
$router->post('/contact', [ContactController::class, 'submit']);

// 4. Authentication & Customer Routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/register/verify-otp', [AuthController::class, 'showVerifyOtp']);
$router->post('/register/verify-otp', [AuthController::class, 'verifyOtp']);
$router->post('/register/resend-otp', [AuthController::class, 'resendOtp']);
$router->post('/register/cancel-otp', [AuthController::class, 'cancelPendingRegistration']);
$router->get('/logout', [AuthController::class, 'logout']);
$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile/name', [ProfileController::class, 'updateName']);
$router->post('/profile/email', [ProfileController::class, 'updateEmail']);
$router->post('/profile/phone', [ProfileController::class, 'updatePhone']);
$router->post('/api/address/save', [ProfileController::class, 'saveAddress']);
$router->post('/api/address/default', [ProfileController::class, 'setDefaultAddress']);
$router->post('/api/address/delete', [ProfileController::class, 'deleteAddress']);

// 5. Cart Routes
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);
$router->post('/cart/clear', [CartController::class, 'clear']);
$router->get('/cart/json', [CartController::class, 'getCartJson']);

// 6. Checkout & Pre-Order Routes
$router->get('/checkout', [CheckoutController::class, 'index']);
$router->post('/checkout', [CheckoutController::class, 'placeOrder']);
$router->get('/preorder', [PreOrderController::class, 'index']);
$router->post('/preorder', [PreOrderController::class, 'placePreOrder']);
$router->post('/api/discount/validate', [CheckoutController::class, 'validateDiscount']);

// 7. Order Routes
$router->get('/orders', [OrderController::class, 'index']);
$router->get('/orders/show', [OrderController::class, 'show']);
$router->post('/orders/cancel', [OrderController::class, 'cancel']);
$router->post('/orders/pay-gcash', [OrderController::class, 'payGcash']);

// 8. Baker Kitchen Routes (RBAC: Baker & Admin)
$router->get('/baker', [BakerController::class, 'index']);
$router->get('/baker/dashboard/live', [BakerController::class, 'liveData']);
$router->get('/baker/orders', [BakerController::class, 'orders']);
$router->post('/baker/orders/status', [BakerController::class, 'updateOrderStatus']);
$router->post('/baker/orders/accept-preorder', [BakerController::class, 'acceptPreOrder']);
$router->post('/baker/orders/decline-preorder', [BakerController::class, 'declinePreOrder']);
$router->post('/baker/orders/verify-payment', [BakerController::class, 'verifyPayment']);
$router->post('/baker/orders/decline-payment', [BakerController::class, 'declinePayment']);
$router->get('/baker/inventory', [BakerController::class, 'inventory']);
$router->post('/baker/inventory/toggle', [BakerController::class, 'toggleStock']);
$router->post('/baker/inventory/add-stock', [BakerController::class, 'addStock']);

// 9. Administrator Routes (RBAC: Admin Only)
$router->get('/admin', [AdminController::class, 'index']);
$router->get('/admin/users', [AdminController::class, 'users']);
$router->post('/admin/users/role', [AdminController::class, 'updateUserRole']);
$router->post('/admin/users/create', [AdminController::class, 'createUser']);
$router->post('/admin/users/delete', [AdminController::class, 'deleteUser']);
$router->get('/admin/orders', [AdminController::class, 'orders']);
$router->post('/admin/orders/status', [AdminController::class, 'updateOrderStatus']);
$router->post('/admin/orders/accept-preorder', [AdminController::class, 'acceptPreOrder']);
$router->post('/admin/orders/decline-preorder', [AdminController::class, 'declinePreOrder']);
$router->post('/admin/orders/verify-payment', [AdminController::class, 'verifyPayment']);
$router->post('/admin/orders/decline-payment', [AdminController::class, 'declinePayment']);
$router->get('/admin/products', [AdminController::class, 'products']);
$router->post('/admin/products/save', [AdminController::class, 'saveProduct']);
$router->post('/admin/products/delete', [AdminController::class, 'deleteProduct']);
$router->get('/admin/inquiries', [AdminController::class, 'inquiries']);
$router->get('/admin/audit-logs', [AdminController::class, 'auditLogs']);
$router->get('/admin/discounts', [AdminController::class, 'discounts']);
$router->post('/admin/discounts/save', [AdminController::class, 'saveDiscount']);
$router->post('/admin/qr/upload', [AdminController::class, 'uploadGcashQr']);
$router->post('/admin/store-location/save', [AdminController::class, 'saveStoreLocation']);

// 10. Dispatch Request
$router->dispatch();
