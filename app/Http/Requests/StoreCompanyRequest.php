<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['admin', 'company_creator']);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'registration_number' => 'nullable|string|max:100|unique:companies',
            'tax_id' => 'nullable|string|max:100|unique:companies',
            'description' => 'nullable|string|max:1000',
            'logo' => 'nullable|image|max:5120',
            'email' => 'required|email|unique:companies',
            'phone' => 'required|string|unique:companies',
            'phone_secondary' => 'nullable|string',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'website' => 'nullable|url|max:255',
            'industry' => 'nullable|string|max:100',
            'founded_year' => 'nullable|integer|min:1800|max:' . date('Y'),
            
            // Configuration financière
            'currency' => 'nullable|string|max:3',
            'default_ticket_price' => 'nullable|numeric|min:0',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'payment_methods' => 'nullable|array',
            'payment_methods.*' => 'string|in:mobile,card,cash,qr,bank',
            'bank_name' => 'nullable|string|max:100',
            'bank_account' => 'nullable|string|max:100',
            'bank_account_holder' => 'nullable|string|max:255',
            
            // Gestion des accès
            'admin_users' => 'nullable|array',
            'admin_users.*' => 'exists:users,id',
            'permissions' => 'nullable|array',
            'permissions.*' => 'string|in:manage_schedules,manage_buses,manage_tickets,manage_payments,manage_users,view_reports,manage_settings',
            
            // Configuration
            'status' => 'nullable|in:active,inactive,suspended,pending',
            'verification_required' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Le nom de la compagnie est requis',
            'email.required' => 'L\'email est requis',
            'email.unique' => 'Cet email est déjà utilisé par une autre compagnie',
            'phone.required' => 'Le numéro de téléphone est requis',
            'phone.unique' => 'Ce numéro de téléphone est déjà utilisé',
            'logo.max' => 'Le logo ne doit pas dépasser 5MB',
            'payment_methods.*.in' => 'Méthode de paiement invalide',
            'admin_users.*.exists' => 'Certains utilisateurs spécifiés n\'existent pas',
        ];
    }
}