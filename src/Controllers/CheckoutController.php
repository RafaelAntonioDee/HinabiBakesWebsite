<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Address;
use App\Models\Cart;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\User;

class CheckoutController extends Controller {
    private const MIN_ORDER_SUBTOTAL = 100.00;

    /**
     * Display the checkout page
     */
    public function index(): void {
        if (!Session::check()) {
            flash('error', 'Please log in to proceed to checkout.');
            $this->redirect('/login');
            return;
        }

        $userId = Session::id();
        $cartModel = new Cart();
        $cart = $cartModel->getByUserId($userId);
        if (empty($cart)) {
            flash('error', 'Your cart is empty.');
            $this->redirect('/products');
            return;
        }

        // Validate every cart item is still active and within available stock before showing checkout
        $stockError = $this->validateCartStock($cart);
        if ($stockError !== null) {
            flash('error', $stockError);
            $this->redirect('/cart');
            return;
        }

        $user = (new User())->findById($userId) ?? ['full_name' => Session::name(), 'phone_number' => ''];
        $addressModel = new Address();
        $addresses = $addressModel->getAllByUserId($userId);

        $totals = $cartModel->calculateTotals($cart);
        $subtotal = $totals['subtotal'];
        if ($subtotal < self::MIN_ORDER_SUBTOTAL) {
            flash('error', 'Minimum order amount is ₱100.00 before checkout.');
            $this->redirect('/cart');
            return;
        }
        $defaultAddress = null;
        foreach ($addresses as $addr) {
            if (!empty($addr['is_default'])) {
                $defaultAddress = $addr;
                break;
            }
        }
        $defaultAddress = $defaultAddress ?? ($addresses[0] ?? null);
        $deliveryFee = Order::calculateDeliveryFeeFromAddress($defaultAddress);
        $total = round($subtotal + $deliveryFee, 2);

        $this->view('pages/checkout', [
            'pageTitle'   => 'Checkout - Hinabi Bakes',
            'user'        => $user,
            'cart'        => $cart,
            'addresses'   => $addresses,
            'subtotal'    => $subtotal,
            'deliveryFee' => $deliveryFee,
            'total'       => $total,
        ]);
    }

    /**
     * Process checkout and transfer Supabase cart items to orders + order_items
     */
    public function placeOrder(): void {
        if (!Session::check()) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Please log in to place an order.'], 401);
            }
            flash('error', 'Please log in to place an order.');
            $this->redirect('/login');
            return;
        }

        $userId = Session::id();
        $cartModel = new Cart();
        $cart = $cartModel->getByUserId($userId);
        if (empty($cart)) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Your cart is empty.'], 422);
            }
            flash('error', 'Your cart is empty.');
            $this->redirect('/products');
            return;
        }

        $stockError = $this->validateCartStock($cart);
        if ($stockError !== null) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $stockError], 422);
            }
            flash('error', $stockError);
            $this->redirect('/cart');
            return;
        }

        $addressId = $_POST['address_id'] ?? null;
        $paymentMethodRaw = strtolower(trim((string)($_POST['payment_method'] ?? '1')));
        if ($paymentMethodRaw === '3' || $paymentMethodRaw === 'bank') {
            $err = 'Bank Transfer is not available yet. Please choose Cash on Delivery or GCash.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/checkout');
            return;
        }
        $paymentTypeId = match ($paymentMethodRaw) {
            '2', 'gcash' => 2,
            default      => 1,
        };

        // Handle inline new address during checkout
        if (empty($addressId) || $addressId === 'new') {
            $addressId = $this->createInlineAddress($userId);
            if (!$addressId) {
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'message' => 'Please provide a valid delivery address.'], 422);
                }
                flash('error', 'Please provide a valid delivery address.');
                $this->redirect('/checkout');
                return;
            }
        }

        $addressModel = new Address();
        $address = $addressModel->findByIdForUser($addressId, $userId);
        if (!$address) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Invalid delivery address selected.'], 422);
            }
            flash('error', 'Invalid delivery address selected.');
            $this->redirect('/checkout');
            return;
        }

        $totals = $cartModel->calculateTotals($cart);
        if ($totals['subtotal'] < self::MIN_ORDER_SUBTOTAL) {
            $err = 'Minimum order amount is ₱100.00 before checkout.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/cart');
            return;
        }
        $deliveryFee = Order::calculateDeliveryFeeFromAddress($address);
        $customerNote = trim((string)($_POST['customer_note'] ?? $_POST['notes'] ?? ''));
        $discountCode = trim((string)($_POST['discount_code'] ?? ''));
        $transactionNumber = trim((string)($_POST['transaction_number'] ?? ''));

        $discountAmount = 0.0;
        if ($discountCode !== '') {
            $discRow = (new DiscountCode())->findByCode($discountCode);
            if (!$discRow || empty($discRow['is_active'])) {
                $err = "Promo code '{$discountCode}' is invalid or inactive.";
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'message' => $err], 422);
                }
                flash('error', $err);
                $this->redirect('/checkout');
                return;
            }
            if ((int)($discRow['use_count'] ?? 0) <= 0) {
                $err = "Promo code '{$discountCode}' has reached its maximum uses.";
                if ($this->isAjax()) {
                    $this->json(['success' => false, 'message' => $err], 422);
                }
                flash('error', $err);
                $this->redirect('/checkout');
                return;
            }
            $discountAmount = round($totals['subtotal'] * ((float)$discRow['discount'] / 100.0), 2);
        }
        $totalAmount = round(max(0.0, $totals['subtotal'] - $discountAmount) + $deliveryFee, 2);

        $orderModel = new Order();
        $result = $orderModel->createFromCart($userId, (int)$addressId, $paymentTypeId, $deliveryFee, $customerNote, $discountCode, $transactionNumber);

        if (!$result['success']) {
            $err = $result['error'] ?? 'Failed to place order. Please try again.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => $err], 500);
            }
            flash('error', $err);
            $this->redirect('/checkout');
            return;
        }

        $orderId = (int)$result['order_id'];
        $orderNumber = $result['order_number'] ?? ('#' . $orderId);
        $statusLabel = $result['status_name'] ?? 'Pending';
        $message = "Your order {$orderNumber} has been received and is now {$statusLabel}.";

        if ($this->isAjax()) {
            $this->json([
                'success'      => true,
                'message'      => $message,
                'order_number' => $orderNumber,
                'total'        => number_format($totalAmount, 2, '.', ''),
                'redirect'     => url('/'),
            ]);
        }

        flash('success', $message);
        $this->redirect('/');
    }

    /**
     * Validate a promo/discount code (POST / AJAX)
     */
    public function validateDiscount(): void {
        $raw = file_get_contents('php://input');
        $json = $raw ? json_decode($raw, true) : null;
        $code = strtoupper(trim((string)($json['code'] ?? $_POST['code'] ?? '')));

        if ($code === '') {
            $this->json(['success' => false, 'error' => 'Please enter a promo code.'], 422);
        }

        $disc = (new DiscountCode())->findByCode($code);
        if (!$disc || empty($disc['is_active'])) {
            $this->json(['success' => false, 'message' => 'Invalid or inactive promo code.', 'error' => 'Invalid or inactive promo code.'], 404);
        }
        if ((int)($disc['use_count'] ?? 0) <= 0) {
            $this->json(['success' => false, 'message' => 'This promo code has reached its maximum uses.', 'error' => 'This promo code has reached its maximum uses.'], 422);
        }

        $this->json([
            'success'          => true,
            'discount_id'      => (int)$disc['id'],
            'code'             => $disc['code'],
            'discount_percent' => (float)$disc['discount'],
        ]);
    }

    private function calculateDeliveryFee(float $subtotal): float {
        return 40.00;
    }

    /**
     * Ensure every item in the cart is active and total requested quantity per product does not exceed stock.
     */
    private function validateCartStock(array $cart): ?string {
        $qtyByProduct = [];
        $metaByProduct = [];
        foreach ($cart as $item) {
            $pid = (int)($item['product_id'] ?? 0);
            $qtyByProduct[$pid] = ($qtyByProduct[$pid] ?? 0) + (int)($item['quantity'] ?? 0);
            $metaByProduct[$pid] = [
                'name'      => $item['name'] ?? 'Item',
                'is_active' => !empty($item['is_active']),
                'stock'     => max(0, (int)($item['stock'] ?? 0)),
            ];
        }

        foreach ($qtyByProduct as $pid => $requestedQty) {
            $meta = $metaByProduct[$pid];
            if (!$meta['is_active'] || $meta['stock'] <= 0) {
                return "{$meta['name']} is currently sold out. Please remove it from your cart before checking out.";
            }
            if ($requestedQty > $meta['stock']) {
                return "Only {$meta['stock']} {$meta['name']} left in stock (you have {$requestedQty} in your cart). Please adjust your cart.";
            }
        }

        return null;
    }

    /**
     * Create a new address from inline checkout form fields
     */
    private function createInlineAddress(int|string $userId): int|string|false {
        $recipientName = trim($_POST['recipient_name'] ?? $_POST['full_name'] ?? '');
        $streetAddress = trim($_POST['street_address'] ?? '');
        $barangay      = trim($_POST['barangay'] ?? '');
        $city          = trim($_POST['city'] ?? '');
        $postalCode    = trim($_POST['postal_code'] ?? $_POST['zip_code'] ?? '');
        $deliveryNotes = trim($_POST['delivery_notes'] ?? $_POST['notes'] ?? '');

        if ((empty($streetAddress) && empty($barangay)) || empty($city)) {
            return false;
        }

        $addressModel = new Address();
        return $addressModel->create([
            'user_id'        => $userId,
            'recipient_name' => $recipientName,
            'street_address' => $streetAddress,
            'barangay'       => $barangay,
            'city'           => $city,
            'postal_code'    => $postalCode,
            'delivery_notes' => $deliveryNotes,
            'is_default'     => false,
        ]);
    }
}
