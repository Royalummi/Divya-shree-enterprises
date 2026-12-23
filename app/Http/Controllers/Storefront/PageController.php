<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('storefront.pages.about');
    }

    public function warrantyPolicy(): View
    {
        return view('storefront.pages.warranty');
    }

    public function contact(): View
    {
        return view('storefront.pages.contact');
    }
}
