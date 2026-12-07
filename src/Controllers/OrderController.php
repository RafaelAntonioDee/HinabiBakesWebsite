<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Address;

class OrderController extends Controller {
    /**
     * List all orders for the logged-in user
     */
    public function index(): void {
        if (!Session::check()) {
            flash('error', 'Please log in to view your orders.');
            $this->redirect('/login');
            return;
        }

        $userId = Session::id();
        $orderModel = new Order();
        $orders = $orderModel->findByUser($userId);

        $this->view('pages/orders', [
            'pageTitle' => 'My Orders - Hinabi Bakes',
            'orders'    => $orders,
        ]);
    }

    /**
     * Cancel a pending order (POST)
     */
    public function cancel(): void {
        if (!Session::check()) {
            flash('error', 'Please log in.');
            $this->redirect('/login');
            return;
        }

        $orderId = $_POST['order_id'] ?? null;
        if (!$orderId) {
            flash('error', 'Invalid order.');
            $this->redirect('/orders');
            return;
        }

        $userId = Session::id();
        $orderModel = new Order();
        $cancelled = $orderModel->cancel($orderId, $userId);

        if ($cancelled) {
            $msg = 'Pending order #' . (int)$orderId . ' has been cancelled.';
            if ($this->isAjax()) {
                $this->json(['success' => true, 'message' => $msg, 'order_id' => (int)$orderId]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not cancel this order. It may have already been processed.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 422);
            }
            flash('error', $err);
        }

        $this->redirect('/orders');
    }

    /**
     * Submit GCash payment reference for an accepted pre-order (POST / AJAX)
     */
    public function payGcash(): void {
        if (!Session::check()) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => 'Please log in first.'], 401);
            }
            flash('error', 'Please log in first.');
            $this->redirect('/login');
            return;
        }

        $orderId = (int)($_POST['order_id'] ?? 0);
        $txNumber = trim((string)($_POST['transaction_number'] ?? ''));

        if ($orderId <= 0 || strlen($txNumber) < 4) {
            $err = 'Please enter a valid GCash reference number.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 422);
            }
            flash('error', $err);
            $this->redirect('/orders');
            return;
        }

        $orderModel = new Order();
        $paid = $orderModel->submitGcashPayment($orderId, (int)Session::id(), $txNumber);
        if ($paid) {
            $msg = 'GCash payment submitted! Thank you.';
            if ($this->isAjax()) {
                flash('success', $msg);
                $this->json(['success' => true, 'message' => $msg, 'redirect' => url('/orders')]);
            }
            flash('success', $msg);
        } else {
            $err = 'Could not submit payment. Make sure the pre-order has been accepted first.';
            if ($this->isAjax()) {
                $this->json(['success' => false, 'error' => $err], 422);
            }
            flash('error', $err);
        }

        $this->redirect('/orders');
    }
}
