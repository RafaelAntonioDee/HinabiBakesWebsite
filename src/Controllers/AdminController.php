<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Core\SupabaseStorage;
use App\Models\AuditLog;
use App\Models\DiscountCode;
use App\Models\StoreSetting;
use App\Models\User;
use App\Models\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\ContactInquiry;

class AdminController extends Controller {
    private User $userModel;
    private Role $roleModel;
    private Order $orderModel;
    private Product $productModel;
    private ContactInquiry $inquiryModel;
    private AuditLog $auditLog;

    public function __construct() {
        // Enforce RBAC: Strictly Admin accounts only!
        Session::requireRole(['admin']);
        $this->userModel = new User();
        $this->roleModel = new Role();
        $this->orderModel = new Order();
        $this->productModel = new Product();
        $this->inquiryModel = new ContactInquiry();
        $this->auditLog = new AuditLog();
    }

    /**
     * Admin Dashboard Overview
     */
    public function index(): void {
        $allowedPeriods = ['today', 'week', 'month', 'year', 'all'];
        $period = strtolower(trim((string)($_GET['period'] ?? 'all')));
        if (!in_array($period, $allowedPeriods, true)) {
            $period = 'all';
        }

        $userStats = $this->userModel->getUserStats();
        $orderStats = $this->orderModel->getOrderStats($period);
        $recentOrders = $this->orderModel->getAllOrders(null, 5);
        $recentUsers = $this->userModel->getAllUsers(null, null);
        $recentUsers = array_slice($recentUsers, 0, 5);
        $products = $this->productModel->allForManagement();
        $inquiriesCount = $this->inquiryModel->count();

        $this->view('admin/dashboard', [
            'pageTitle'      => 'Admin Portal - Hinabi Bakes',
            'userStats'      => $userStats,
            'orderStats'     => $orderStats,
            'revenuePeriod'  => $period,
            'recentOrders'   => $recentOrders,
            'recentUsers'    => $recentUsers,
            'totalProducts'  => count($products),
            'inquiriesCount' => $inquiriesCount,
        ], false);
    }

    /**
     * User Management: List, Search, and Role Assignment
     */
    public function users(): void {
        $search = trim($_GET['search'] ?? '');
        $roleFilter = isset($_GET['role']) && $_GET['role'] !== '' ? (int)$_GET['role'] : null;

        $users = $this->userModel->getAllUsers($search, $roleFilter);
        $roles = $this->roleModel->getAll();
        $userStats = $this->userModel->getUserStats();

        $this->view('admin/users', [
            'pageTitle'    => 'User Management - Hinabi Bakes',
            'users'        => $users,
            'roles'        => $roles,
            'userStats'    => $userStats,
            'search'       => $search,
            'roleFilter'   => $roleFilter,
        ], false);
    }

    /**
     * Update a user's role (Promote to Baker/Admin, or Demote to Customer)
     */
    public function updateUserRole(): void {
        $userId = (int)($_POST['user_id'] ?? 0);
        $roleId = (int)($_POST['role_id'] ?? 0);

        if ($userId <= 0 || $roleId <= 0) {
            $err = 'Invalid user or role selection.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/users');
            return;
        }

        // Safety: Prevent admin from accidentally demoting their own current session
        if ($userId === Session::id() && $roleId !== 3) {
            $err = 'Safety protection: You cannot demote your own administrator account while logged in.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 403);
            }
            flash('error', $err);
            $this->redirect('/admin/users');
            return;
        }

        $targetUser = $this->userModel->findById($userId);
        if (!$targetUser) {
            $err = 'User not found.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 404);
            }
            flash('error', $err);
            $this->redirect('/admin/users');
            return;
        }

        $success = $this->userModel->updateRole($userId, $roleId);
        if ($success) {
            $roleNames = [1 => 'Customer', 2 => 'Baker', 3 => 'Admin'];
            $newRoleName = $roleNames[$roleId] ?? "Role #{$roleId}";
            $msg = "Updated role for '{$targetUser['full_name']}' to {$newRoleName}!";
            $this->auditLog->log('Updated User Role', 'user', $userId, "Changed '{$targetUser['full_name']}' role to {$newRoleName}");
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg, 'user_id' => $userId, 'role_id' => $roleId, 'role_name' => $newRoleName]);
            }
            flash('success', $msg);
        } else {
            $err = 'Failed to update user role.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/users');
    }

    /**
     * Create a new user or staff account directly
     */
    public function createUser(): void {
        $fullName = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $roleId = (int)($_POST['role_id'] ?? 1);

        $errors = [];
        if ($fullName === '') {
            $errors['full_name'] = 'Full name is required.';
        }
        if ($email === '') {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        } elseif ($this->userModel->findByEmail($email)) {
            $errors['email'] = 'Email already exists.';
        }
        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => $errors, 'error' => reset($errors)], 400);
            }
            flash('error', implode(' ', $errors));
            $this->redirect('/admin/users');
            return;
        }

        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        $created = $this->userModel->create($fullName, $email, $hashedPassword, $roleId);

        if ($created) {
            $msg = "Account for '{$fullName}' created successfully!";
            $this->auditLog->log('Created User', 'user', null, "Created account for '{$fullName}' ({$email})");
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'redirect' => url('/admin/users')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Failed to create user account.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/users');
    }

    /**
     * Delete a user account
     */
    public function deleteUser(): void {
        $userId = (int)($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            $err = 'Invalid user.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/users');
            return;
        }

        // Safety: Cannot delete self
        if ($userId === Session::id()) {
            $err = 'You cannot delete your own account while logged in.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 403);
            }
            flash('error', $err);
            $this->redirect('/admin/users');
            return;
        }

        $deleted = $this->userModel->delete($userId);
        if ($deleted) {
            $msg = 'User removed successfully.';
            $this->auditLog->log('Deleted User', 'user', $userId, "Deleted user account #{$userId}");
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg, 'user_id' => $userId]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not delete user account.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/users');
    }

    /**
     * Full System Orders Oversight
     */
    public function orders(): void {
        $statusFilter = isset($_GET['status']) && $_GET['status'] !== '' ? (int)$_GET['status'] : null;
        $orders = $this->orderModel->getAllOrders($statusFilter);
        $statuses = $this->orderModel->getAllStatuses();
        $stats = $this->orderModel->getOrderStats();

        $this->view('admin/orders', [
            'pageTitle'    => 'Order Management - Hinabi Bakes',
            'orders'       => $orders,
            'statuses'     => $statuses,
            'currentFilter'=> $statusFilter,
            'stats'        => $stats,
        ], false);
    }

    /**
     * Update order status from Admin panel
     */
    public function updateOrderStatus(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $statusId = (int)($_POST['status_id'] ?? 0);

        if ($orderId <= 0 || $statusId <= 0) {
            $err = 'Invalid order or status.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/orders');
            return;
        }

        $updated = $this->orderModel->updateStatus($orderId, $statusId);
        if ($updated) {
            $statusLabels = [
                1 => 'Pending',
                2 => 'Baking',
                3 => 'Ready for Delivery',
                4 => 'Completed',
            ];
            $statusName = $statusLabels[$statusId] ?? "Status #{$statusId}";
            $msg = "Order #{$orderId} status updated to {$statusName}.";
            $this->auditLog->log('Updated Order Status', 'order', $orderId, "Order #{$orderId} changed to {$statusName}");
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'status_id' => $statusId, 'status_name' => $statusName]);
            }
            flash('success', $msg);
        } else {
            $err = 'Failed to update order status.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/orders');
    }

    /**
     * Decline a pre-order (sets preorder_accepted = FALSE)
     */
    public function declinePreOrder(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $reason = trim((string)($_POST['decline_reason'] ?? ''));
        if ($orderId <= 0) {
            $err = 'Invalid pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/orders');
            return;
        }

        $declined = $this->orderModel->declinePreOrder($orderId, $reason);
        if ($declined) {
            $msg = "Pre-order #{$orderId} has been declined.";
            $detail = $reason !== '' ? "Declined pre-order #{$orderId} (Reason: {$reason})" : "Declined pre-order #{$orderId}";
            $this->auditLog->log('Declined Pre-Order', 'order', $orderId, $detail);
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/admin/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not decline pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/orders');
    }

    /**
     * Accept/verify a pre-order so the customer can proceed to GCash payment
     */
    public function acceptPreOrder(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $err = 'Invalid pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/orders');
            return;
        }

        $accepted = $this->orderModel->acceptPreOrder($orderId);
        if ($accepted) {
            $msg = "Pre-order #{$orderId} accepted! Customer can now complete GCash payment.";
            $this->auditLog->log('Accepted Pre-Order', 'order', $orderId, "Verified and accepted pre-order #{$orderId}");
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/admin/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not accept pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/orders');
    }

    /**
     * Verify GCash payment for an order (sets payment_status = 2 Paid)
     */
    public function verifyPayment(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        if ($orderId <= 0) {
            $err = 'Invalid order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/orders');
            return;
        }

        $verified = $this->orderModel->verifyPayment($orderId);
        if ($verified) {
            $msg = "Payment verified for Order #{$orderId}!";
            $this->auditLog->log('Verified GCash Payment', 'order', $orderId, "Verified GCash payment for Order #{$orderId}");
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/admin/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not verify payment.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/orders');
    }

    /**
     * Decline a GCash payment with a reason so the customer can re-submit
     */
    public function declinePayment(): void {
        $orderId = (int)($_POST['order_id'] ?? 0);
        $reason = trim((string)($_POST['decline_reason'] ?? ''));
        if ($orderId <= 0) {
            $err = 'Invalid order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/orders');
            return;
        }

        $declined = $this->orderModel->declinePayment($orderId, $reason);
        if ($declined) {
            $msg = "GCash payment declined for Order #{$orderId}. Customer can submit a new reference.";
            $this->auditLog->log('Declined GCash Payment', 'order', $orderId, "Declined GCash payment for Order #{$orderId}" . ($reason !== '' ? " — Reason: {$reason}" : ''));
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'order_id' => $orderId, 'redirect' => url('/admin/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not decline payment.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
        }

        $this->redirect('/admin/orders');
    }

    /**
     * Menu & Product Catalog Management
     */
    public function products(): void {
        $categoryId = isset($_GET['category']) && $_GET['category'] !== '' ? (int)$_GET['category'] : null;
        $search = trim($_GET['search'] ?? '');

        $products = $this->productModel->allForManagement($categoryId, $search);
        $categories = $this->productModel->getCategories();

        $this->view('admin/products', [
            'pageTitle'       => 'Product Catalog - Hinabi Bakes',
            'products'        => $products,
            'categories'      => $categories,
            'selectedCategory'=> $categoryId,
            'search'          => $search,
        ], false);
    }

    /**
     * Create or update product
     */
    public function saveProduct(): void {
        $id = (int)($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $allergens = trim($_POST['allergens'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 1);
        $price = (float)($_POST['price'] ?? 0.00);
        $imageUrl = trim($_POST['image_url'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        $existingProduct = $id > 0 ? $this->productModel->findById($id) : null;
        if ($id > 0 && !$existingProduct) {
            $err = 'Product not found.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 404);
            }
            flash('error', $err);
            $this->redirect('/admin/products');
            return;
        }

        $uploadedFile = $_FILES['image_file'] ?? null;
        $hasNewUpload = is_array($uploadedFile) && (($uploadedFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);

        $errors = [];
        if ($name === '') {
            $errors['name'] = 'Product name is required.';
        }

        if (!$hasNewUpload) {
            if ($imageUrl === '' && $existingProduct) {
                $imageUrl = (string)($existingProduct['image_url'] ?? '');
            }
            if ($imageUrl === '') {
                $errors['image_file'] = 'Please upload a product image.';
            }
        }

        $storage = new SupabaseStorage();
        $uploadedNewUrl = null;

        if (empty($errors) && $hasNewUpload) {
            $uploadResult = $storage->uploadUploadedFile($uploadedFile, 'products', $name);
            if (!$uploadResult['success']) {
                $errors['image_file'] = $uploadResult['error'] ?? 'Failed to upload product image.';
            } else {
                $imageUrl = $uploadResult['url'];
                $uploadedNewUrl = $imageUrl;
            }
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => $errors, 'error' => reset($errors)], 400);
            }
            flash('error', implode(' ', $errors));
            $this->redirect('/admin/products');
            return;
        }

        $data = [
            'name'         => $name,
            'description'  => $description,
            'allergens'    => $allergens,
            'category_id'  => $categoryId,
            'price'        => $price,
            'image_url'    => $imageUrl,
            'is_active'    => $isActive,
        ];

        if ($id > 0) {
            $saved = $this->productModel->updateProduct($id, $data);
            $msg = $saved ? "Updated '{$name}'!" : 'Failed to update product.';
        } else {
            $data['stock'] = 0;
            $saved = $this->productModel->createProduct($data);
            $msg = $saved ? "Created new item '{$name}'!" : 'Failed to create product.';
        }

        if ($saved) {
            $this->auditLog->log(
                $id > 0 ? 'Updated Product' : 'Created Product',
                'product',
                $id > 0 ? $id : null,
                ($id > 0 ? "Updated '{$name}'" : "Created '{$name}'") . ' (₱' . number_format($price, 2) . ')'
            );
            // If an existing product's image was replaced with a new upload, clean up the old bucket object
            if ($uploadedNewUrl !== null && $existingProduct) {
                $oldUrl = (string)($existingProduct['image_url'] ?? '');
                if ($oldUrl !== '' && $oldUrl !== $uploadedNewUrl) {
                    $storage->deleteByPublicUrl($oldUrl);
                }
            }
        } elseif ($uploadedNewUrl !== null) {
            // Roll back uploaded file if database save failed
            $storage->deleteByPublicUrl($uploadedNewUrl);
        }

        if ($this->isAjax()) {
            if ($saved) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'redirect' => url('/admin/products')]);
            }
            $this->json(['success' => false, 'error' => $msg], 500);
        }

        flash($saved ? 'success' : 'error', $msg);
        $this->redirect('/admin/products');
    }

    /**
     * Soft-delete (deactivate) a product if it is not in any active order.
     */
    public function deleteProduct(): void {
        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            $err = 'Invalid product.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 400);
            }
            flash('error', $err);
            $this->redirect('/admin/products');
            return;
        }

        $existingProduct = $this->productModel->findById($id);
        if (!$existingProduct) {
            $err = 'Product not found.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 404);
            }
            flash('error', $err);
            $this->redirect('/admin/products');
            return;
        }

        $prodName = $existingProduct['name'] ?? "#{$id}";

        $deactivated = $this->productModel->deleteProduct($id);
        if ($deactivated) {
            $this->auditLog->log('Deactivated Product', 'product', $id, "Soft-deleted (set inactive) product '{$prodName}'");
        }
        $msg = $deactivated
            ? "'{$prodName}' has been set to inactive (hidden from menu)."
            : ($this->productModel->getLastError() ?: 'Failed to deactivate product.');
        if ($this->isAjax()) {
            if ($deactivated) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'id' => $id, 'redirect' => url('/admin/products')]);
            }
            $this->json(['success' => false, 'error' => $msg], 422);
        }
        flash($deactivated ? 'success' : 'error', $msg);
        $this->redirect('/admin/products');
    }

    /**
     * View Contact Inquiries
     */
    public function inquiries(): void {
        $inquiries = $this->inquiryModel->getAll();

        $this->view('admin/inquiries', [
            'pageTitle' => 'Contact Inquiries - Hinabi Bakes',
            'inquiries' => $inquiries,
        ], false);
    }

    /**
     * View Audit Logs (Admin & Baker actions)
     */
    public function auditLogs(): void {
        $roleFilter = trim((string)($_GET['role'] ?? ''));
        $targetFilter = trim((string)($_GET['target'] ?? ''));
        $search = trim((string)($_GET['search'] ?? ''));

        $logs = $this->auditLog->getLogs(
            $roleFilter !== '' ? $roleFilter : null,
            $targetFilter !== '' ? $targetFilter : null,
            $search !== '' ? $search : null,
            200
        );

        $this->view('admin/audit_logs', [
            'pageTitle'    => 'Audit Logs - Hinabi Bakes',
            'logs'         => $logs,
            'roleFilter'   => $roleFilter,
            'targetFilter' => $targetFilter,
            'search'       => $search,
        ], false);
    }

    /**
     * Promo & Discount Codes Management
     */
    public function discounts(): void {
        $discounts = (new DiscountCode())->getAll();
        $this->view('admin/discounts', [
            'pageTitle' => 'Promo & Discount Codes - Hinabi Bakes',
            'discounts' => $discounts,
        ], false);
    }

    /**
     * Create or update a promo/discount code
     */
    public function saveDiscount(): void {
        $id = (int)($_POST['id'] ?? 0);
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $discount = (float)($_POST['discount'] ?? 0);
        $useCount = (int)($_POST['use_count'] ?? 0);
        $isActive = isset($_POST['is_active']);

        $errors = [];
        if ($code === '' || !preg_match('/^[A-Z0-9_-]{2,32}$/', $code)) {
            $errors['code'] = 'Code must be 2-32 letters, numbers, dashes, or underscores.';
        }
        if ($discount <= 0 || $discount > 100) {
            $errors['discount'] = 'Discount percentage must be between 1 and 100.';
        }
        if ($useCount < 0) {
            $errors['use_count'] = 'Use count cannot be negative.';
        }

        if (!empty($errors)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'errors' => $errors, 'error' => reset($errors)], 400);
            }
            flash('error', implode(' ', $errors));
            $this->redirect('/admin/discounts');
            return;
        }

        $model = new DiscountCode();
        if ($id > 0) {
            $saved = $model->update($id, $code, $discount, $useCount, $isActive);
            $msg = $saved ? "Updated promo code '{$code}'!" : 'Failed to update promo code.';
            if ($saved) {
                $this->auditLog->log('Updated Promo Code', 'product', $id, "Updated code '{$code}' ({$discount}% off, uses: {$useCount})");
            }
        } else {
            $saved = $model->create($code, $discount, $useCount, $isActive);
            $msg = $saved ? "Created promo code '{$code}'!" : 'Failed to create promo code (code may already exist).';
            if ($saved) {
                $this->auditLog->log('Created Promo Code', 'product', null, "Created code '{$code}' ({$discount}% off, uses: {$useCount})");
            }
        }

        if ($this->isAjax()) {
            if ($saved) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'redirect' => url('/admin/discounts')]);
            }
            $this->json(['success' => false, 'error' => $msg], 500);
        }

        flash($saved ? 'success' : 'error', $msg);
        $this->redirect('/admin/discounts');
    }

    /**
     * Upload / replace the shop's GCash QR code image
     */
    public function uploadGcashQr(): void {
        if (empty($_FILES['qr_image']) || ($_FILES['qr_image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'Please select a valid QR image file to upload.');
            $this->redirect('/admin');
            return;
        }

        $file = $_FILES['qr_image'];
        if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
            flash('error', 'QR image must be 5 MB or smaller.');
            $this->redirect('/admin');
            return;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $extMap = [
            'image/png'  => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
        ];
        if (!isset($extMap[$mime])) {
            flash('error', 'Only PNG, JPG, or WEBP images are allowed for the GCash QR.');
            $this->redirect('/admin');
            return;
        }

        $ext = $extMap[$mime];
        $storage = new SupabaseStorage();

        if ($storage->isConfigured()) {
            $bucketReady = $storage->ensureBucketExists();
            if (empty($bucketReady['success'])) {
                flash('error', $bucketReady['error'] ?? 'Could not prepare Supabase Storage bucket.');
                $this->redirect('/admin');
                return;
            }

            $bytes = @file_get_contents($file['tmp_name']);
            if ($bytes === false) {
                flash('error', 'Could not read uploaded QR image.');
                $this->redirect('/admin');
                return;
            }

            $uploadRes = $storage->uploadBytes($bytes, 'qr/gcash-qr.' . $ext, $mime);
            if (empty($uploadRes['success'])) {
                flash('error', $uploadRes['error'] ?? 'Failed to upload QR image to Supabase bucket.');
                $this->redirect('/admin');
                return;
            }

            $qrPublicUrl = $uploadRes['url'] . '?v=' . time();
            $savedSetting = (new StoreSetting())->set('gcash_qr_url', $qrPublicUrl);
            if (!$savedSetting) {
                $err = 'QR uploaded, but failed to save QR setting in database.';
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'error' => $err], 500);
                }
                flash('error', $err);
                $this->redirect('/admin');
                return;
            }

            // Optional local fallback mirror when filesystem is writable
            $storageDir = dirname(__DIR__, 2) . '/storage';
            if ((is_dir($storageDir) && is_writable($storageDir)) || @mkdir($storageDir, 0775, true)) {
                @file_put_contents($storageDir . '/gcash_qr_url.txt', $qrPublicUrl);
            }

            $this->auditLog->log('Updated GCash QR', 'system', null, 'Uploaded new GCash QR code to Supabase bucket (' . $ext . ')');
            $msg = 'GCash QR code uploaded to Supabase bucket!';
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg, 'url' => $qrPublicUrl]);
            }
            flash('success', $msg);
            $this->redirect('/admin');
            return;
        }

        // Local fallback when Supabase Storage is not configured
        $targetDir = dirname(__DIR__, 2) . '/public/assets/images';
        if (!is_dir($targetDir) && !mkdir($targetDir, 0775, true)) {
            flash('error', 'Could not create upload directory.');
            $this->redirect('/admin');
            return;
        }

        foreach (['png', 'jpg', 'jpeg', 'webp'] as $oldExt) {
            $oldFile = $targetDir . '/gcash-qr.' . $oldExt;
            if (is_file($oldFile)) {
                @unlink($oldFile);
            }
        }

        $dest = $targetDir . '/gcash-qr.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            flash('error', 'Failed to save uploaded QR image.');
            $this->redirect('/admin');
            return;
        }

        $this->auditLog->log('Updated GCash QR', 'system', null, 'Uploaded new GCash QR code image locally (' . $ext . ')');
        $msg = 'GCash QR code updated successfully!';
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => $msg, 'url' => gcashQrUrl()]);
        }
        flash('success', $msg);
        $this->redirect('/admin');
    }

    /**
     * Save the pinned store location (latitude, longitude, address) for delivery fee calculation
     */
    public function saveStoreLocation(): void {
        $lat = isset($_POST['latitude']) && is_numeric($_POST['latitude']) ? (float)$_POST['latitude'] : null;
        $lng = isset($_POST['longitude']) && is_numeric($_POST['longitude']) ? (float)$_POST['longitude'] : null;
        $address = trim((string)($_POST['address'] ?? ''));

        if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            $err = 'Please pin a valid store location on the map.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/admin');
            return;
        }

        $payload = [
            'latitude'  => round($lat, 6),
            'longitude' => round($lng, 6),
            'address'   => $address !== '' ? $address : 'Custom Store Pin',
        ];
        if (!(new StoreSetting())->set('store_location', json_encode($payload))) {
            $err = 'Failed to save store location.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 500);
            }
            flash('error', $err);
            $this->redirect('/admin');
            return;
        }

        // Optional local fallback mirror when filesystem is writable
        $storageDir = dirname(__DIR__, 2) . '/storage';
        if ((is_dir($storageDir) && is_writable($storageDir)) || @mkdir($storageDir, 0775, true)) {
            @file_put_contents($storageDir . '/store_location.json', json_encode($payload, JSON_PRETTY_PRINT));
        }

        $this->auditLog->log('Updated Store Location', 'system', null, "Updated store pin to {$payload['latitude']}, {$payload['longitude']} ({$payload['address']})");
        $msg = 'Store location updated! Delivery fees will now calculate from this pin.';
        if ($this->isAjax()) {
            $this->json(['success' => true, 'message' => $msg, 'location' => $payload]);
        }
        flash('success', $msg);
        $this->redirect('/admin');
    }
}
