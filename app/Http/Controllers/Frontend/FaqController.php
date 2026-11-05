<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\FaqService;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function index(): View
    {
        $sections = app(FaqService::class)->getActiveSectionsWithFaqs();
        return view('frontend.faq', compact('sections'));
    }
}