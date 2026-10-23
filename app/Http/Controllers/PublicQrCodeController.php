<?php

namespace App\Http\Controllers;

use App\Models\Peripheral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PublicQrCodeController extends Controller
{
    public function show($token)
    {
        $peripheral = Peripheral::where('token', $token)->firstOrFail();
        
        return view('public.peripheral-qr-code', [
            'peripheral' => $peripheral,
            'isAuthenticated' => Auth::check()
        ]);
    }
}