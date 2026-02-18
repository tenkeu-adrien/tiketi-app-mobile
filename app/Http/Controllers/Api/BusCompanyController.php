<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use App\Models\BusCompany;

class BusCompanyController   extends \Illuminate\Routing\Controller
{
    public function index()
    {
        return BusCompany::all();
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|unique:bus_companies',
            'logo' => 'nullable|string',
            'description' => 'nullable|text',
            'contact_email' => 'nullable|email',
            'contact_phone' => 'nullable|string',
        ]);

        return BusCompany::create($request->all());
    }

    public function show($id)
    {
        return BusCompany::findOrFail($id);
    }

    public function update(Request $request, $id)
    {
        $company = BusCompany::findOrFail($id);
        $company->update($request->all());

        return $company;
    }

    public function destroy($id)
    {
        BusCompany::findOrFail($id)->delete();

        return response()->json(['message' => 'Company deleted']);
    }
}