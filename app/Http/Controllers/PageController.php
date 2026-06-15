<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PageController extends Controller
{
    public function index(): View
    {
        if (Auth::check()) {
            return view('layouts.app');
        }

        return view('auth.login');
    }
}
