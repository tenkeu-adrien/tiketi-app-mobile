<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\BusCompany;
use App\Models\Ticket;

class AdminController   extends \Illuminate\Routing\Controller
{
    public function dashboard($companyId)
    {
        $company = BusCompany::findOrFail($companyId);
        $this->authorize('view', $company); // Assume policy

        $sales = Ticket::whereHas('schedule.route', function($q) use ($companyId) {
            $q->where('company_id', $companyId);
        })->where('status', 'confirmed')->count();

        // Add more stats: revenue, etc.
        return response()->json(['sales' => $sales, 'company' => $company]);
    }
}