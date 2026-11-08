<?php

namespace App\Http\Controllers;

use App\Services\Navigation\NavigationDataService;
use Illuminate\Http\JsonResponse;

class BadgeCountController extends Controller
{
    public function __construct(
        protected NavigationDataService $navigationData
    ) {}

    /**
     * GET /api/badge-counts
     * يعيد: { cart, wishlist, compare, unread, messages, shipments }
     */
    public function index(): JsonResponse
    {
        return response()->json(
            $this->navigationData->getCounts()
        );
    }
}