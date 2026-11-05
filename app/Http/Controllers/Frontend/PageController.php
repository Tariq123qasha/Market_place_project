<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Services\PageService;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(string $slug): View
    {
        $page = app(PageService::class)->findBySlug($slug);
        abort_if(!$page, 404);

        return view('frontend.page', compact('page'));
    }
}