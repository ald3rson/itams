<?php

namespace App\Http\Controllers;

use App\Models\Peripheral;
use Illuminate\Http\Request;

class PeripheralController extends Controller
{
    public function edit(Peripheral $peripheral)
    {
        // Check if the user has permission to edit this peripheral
        // You may want to add authorization logic here

        // Redirect to Filament's edit page
        return redirect()->to('/admin/peripherals/' . $peripheral->id . '/edit');
    }

    public function showPublic(Peripheral $peripheral)
    {
        // The $peripheral will be automatically resolved using the token
        return view('peripherals.public-view', compact('peripheral'));
    }
}
