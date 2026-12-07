<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Address;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class PreOrderController extends Controller {
    private const MIN_ORDER_SUBTOTAL = 100.00;

    /**
     * Display the Pre-Order page
     */
    public function index(): void {
        if (!Session::check()) {
            flash('error', 'Please log in to place a pre-order.');
            $this->redirect('/login');
            return;
        }

        $userId = Session::id();
        $products = (new Product())->all();
        $user = (new User())->findById($userId) ?? ['full_name' => Session::name(), 'phone_number' => ''];
        $addresses = (new Address())->getAllByUserId($userId);

        $preselectId = (int)($_GET['product_id'] ?? 0);
        $preselectQty = max(1, min(200, (int)($_GET['qty'] ?? 1)));

        $this->view('pages/preorder', [
            'pageTitle'    => 'Pre-Order - Hinabi Bakes',
            'products'     => $products,
            'user'         => $user,
            'addresses'    => $addresses,
            'preselectId'  => $preselectId,
            'preselectQty' => $preselectQty,
        ]);
    }

    /**
     * Submit a Pre-Order (POST / AJAX)
     */
    public function placePreOrder(): void {
        if (!Session::check()) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Please log in to place a pre-order.'], 401);
            }
            flash('error', 'Please log in to place a pre-order.');
            $this->redirect('/login');
            return;
        }

        $userId = Session::id();
        $addressId = (int)($_POST['address_id'] ?? 0);
        $deadlineRaw = trim((string)($_POST['preorder_deadline'] ?? ''));
        $customerNote = trim((string)($_POST['customer_note'] ?? $_POST['notes'] ?? ''));
        $paymentMethodRaw = strtolower(trim((string)($_POST['payment_method'] ?? 'gcash')));

        if ($paymentMethodRaw !== '2' && $paymentMethodRaw !== 'gcash') {
            $err = 'Pre-orders only accept GCash payment.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/preorder');
            return;
        }

        $paymentTypeId = 2; // GCash only (payment_status = 3 Pending)

        $address = (new Address())->findByIdForUser($addressId, $userId);
        if ($addressId <= 0 || !$address) {
            $err = 'Please pin and select a valid delivery address.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/preorder');
            return;
        }

        $deadlineTs = strtotime($deadlineRaw);
        if ($deadlineRaw === '' || $deadlineTs === false || $deadlineTs < (time() + 86400)) {
            $err = 'Pre-orders must be scheduled at least 1 day (24 hours) in advance.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/preorder');
            return;
        }

        $itemsRaw = json_decode((string)($_POST['preorder_items'] ?? '[]'), true);
        if (!is_array($itemsRaw) || empty($itemsRaw)) {
            $err = 'Please add at least one bakery item to your pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/preorder');
            return;
        }

        $formattedDeadline = date('Y-m-d H:i:sP', $deadlineTs);
        $deliveryFee = Order::calculateDeliveryFeeFromAddress($address);
        $discountCode = trim((string)($_POST['discount_code'] ?? ''));
        $orderModel = new Order();
        $result = $orderModel->createPreOrder($userId, $addressId, $itemsRaw, $formattedDeadline, $paymentTypeId, $deliveryFee, $customerNote, $discountCode);

        if (!$result['success']) {
            $err = $result['error'] ?? 'Could not place pre-order.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/preorder');
            return;
        }

        $orderNumber = $result['order_number'] ?? '';
        $message = "Your pre-order {$orderNumber} has been scheduled for " . date('M d, Y g:i A', $deadlineTs) . '.';

        if ($this->isAjax()) {
            $this->json([
                'success'      => true,
                'message'      => $message,
                'order_number' => $orderNumber,
                'total'        => number_format((float)($result['total'] ?? 0), 2, '.', ''),
                'deadline'     => date('M d, Y, g:i A', $deadlineTs),
                'redirect'     => url('/orders'),
            ]);
        }

        flash('success', $message);
        $this->redirect('/orders');
    }
}
