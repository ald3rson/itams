<?php

namespace App\Http\Controllers;

use App\Models\Peripheral;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TicketController extends Controller
{
    public function createIncident(Peripheral $peripheral)
    {
        // Check if user is authenticated, redirect to Azure login if not
        if (!Auth::check()) {
            return redirect()->route('login.azure');
        }
        
        // Get peripheral type name and serial number
        $typeName = $peripheral->type->name ?? 'Unknown Type';
        $serialNumber = $peripheral->sn ?? 'Unknown SN';
        
        // Build description using peripheral details
        $description = "Issue with {$typeName} (SN: {$serialNumber})";
        
        // Create query parameters for the redirect
        $queryParams = http_build_query([
            'description' => $description,
            'peripheral_id' => $peripheral->id,
            'requested_by_id' => Auth::id(),
        ]);
        
        // Redirect to the incidents create page
        return redirect()->to('https://doeitms.eastus2.cloudapp.azure.com/incidents/create?' . $queryParams);
    }

    public function createServiceRequest(Peripheral $peripheral)
    {
        // Check if user is authenticated, redirect to Azure login if not
        if (!Auth::check()) {
            return redirect()->route('login.azure');
        }
        
        // Get peripheral type name and serial number
        $typeName = $peripheral->type->name ?? 'Unknown Type';
        $serialNumber = $peripheral->sn ?? 'Unknown SN';
        
        // Build description using peripheral details
        $description = "Service request for {$typeName} (SN: {$serialNumber})";
        
        // Create query parameters for the redirect
        $queryParams = http_build_query([
            'description' => $description,
            'peripheral_id' => $peripheral->id,
            'requested_by_id' => Auth::id(),
        ]);
        
        // Redirect to the service requests create page
        return redirect()->to('https://doeitms.eastus2.cloudapp.azure.com/service-requests/create?' . $queryParams);
    }
}