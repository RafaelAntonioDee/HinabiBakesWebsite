<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Product;
use App\Models\ProductReview;

class ProductController extends Controller {
    public function index(): void {
        $productModel = new Product();
        $products = $productModel->all();
        $categories = $productModel->getCategories();

        $userId = Session::id();
        $reviewModel = new ProductReview();
        $reviewsData = $reviewModel->getAllReviewsData($userId);
        $orderedProductIds = $userId ? $reviewModel->getOrderedProductIds((int)$userId) : [];

        $this->view('pages/products', [
            'pageTitle'         => 'Cookies & Cakes Menu - Hinabi Bakes',
            'products'          => $products,
            'categories'        => $categories,
            'reviewsData'       => $reviewsData,
            'orderedProductIds' => $orderedProductIds,
        ]);
    }

    public function submitReview(): void {
        $input = json_decode(file_get_contents('php://input'), true);
        if (!$input) {
            $input = $_POST;
        }

        $productId = (int)($input['product_id'] ?? 0);
        $rating = (int)($input['rating'] ?? 5);
        $comment = trim($input['comment'] ?? '');

        if ($productId <= 0 || empty($comment)) {
            $this->json(['success' => false, 'error' => 'Please provide a valid comment and rating.'], 400);
            return;
        }

        if (!Session::check() || !Session::id()) {
            $this->json([
                'success' => false,
                'error' => 'You must be logged in to leave a review.',
                'requires_login' => true
            ], 401);
            return;
        }

        $userId = (int)Session::id();

        $reviewModel = new ProductReview();
        if (!$reviewModel->hasUserOrderedProduct($userId, $productId)) {
            $this->json(['success' => false, 'error' => 'You can only review products you have ordered.'], 403);
            return;
        }
        $saved = $reviewModel->saveReview($productId, $userId, $rating, $comment);

        if (!$saved) {
            $err = $reviewModel->getLastError() ?: 'Failed to save review.';
            $this->json(['success' => false, 'error' => $err], 422);
            return;
        }

        $summary = $reviewModel->getSummary($productId);
        $reviews = $reviewModel->getReviews($productId);

        $this->json([
            'success' => true,
            'message' => 'Review successfully saved!',
            'data' => [
                'total_count'    => $summary['total_count'],
                'average_rating' => $summary['average_rating'],
                'stars'          => $summary['stars'],
                'reviews'        => $reviews,
                'user_review'    => [
                    'rating'  => $rating,
                    'comment' => $comment,
                ]
            ]
        ]);
    }
}
