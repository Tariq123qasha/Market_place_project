<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Services\BannerService;
use Illuminate\Http\JsonResponse;

class BannerTrackingController extends Controller
{
    public function __construct(protected BannerService $bannerService) {}

    public function trackClick(Banner $banner): JsonResponse
    {
        $this->bannerService->trackClick($banner);
        return response()->json(['success' => true]);
    }
}