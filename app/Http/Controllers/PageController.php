<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('public.home');
    }

    public function services(): View
    {
        return view('public.services');
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function careers(): View
    {
        return view('public.careers');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }
}
