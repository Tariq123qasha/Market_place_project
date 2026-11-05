<?php

namespace App\Http\Middleware;

use App\Models\Banner;
use App\Services\BannerService;
use Closure;
use Illuminate\Http\Request;

class TrackBannerClick
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->has('banner_id')) {
            $banner = Banner::find($request->banner_id);
            if ($banner) {
                app(BannerService::class)->trackClick($banner);
            }
        }

        return $next($request);
    }
}