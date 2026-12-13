<?php

namespace App\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /**
     * Show the page where a customer checks a Nova Poshta parcel by its waybill number.
     */
    public function index(): View
    {
        return view('shop-extras.tracking');
    }
}
