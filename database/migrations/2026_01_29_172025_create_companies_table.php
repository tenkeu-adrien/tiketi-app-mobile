<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('legal_name')->nullable();
            $table->string('registration_number')->unique()->nullable();
            $table->string('tax_id')->unique()->nullable();
            $table->text('description')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('email')->unique();
            $table->string('phone')->unique();
            $table->string('phone_secondary')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country')->default('Côte d\'Ivoire');
            $table->string('postal_code')->nullable();
            $table->string('website')->nullable();
            $table->string('industry')->default('transport');
            $table->year('founded_year')->nullable();
            
            // Configuration financière
            $table->string('currency')->default('FCFA');
            $table->decimal('default_ticket_price', 10, 2)->default(0);
            $table->decimal('commission_rate', 5, 2)->default(10.00);
            $table->json('payment_methods')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();
            $table->string('bank_account_holder')->nullable();
            $table->decimal('balance', 15, 2)->default(0);
            
            // Statut et contrôle
            $table->enum('status', ['active', 'inactive', 'suspended', 'pending'])->default('pending');
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->json('verification_data')->nullable();
            $table->json('settings')->nullable();
            $table->json('permissions')->nullable();
            
            // Métadonnées
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->softDeletes();
            $table->timestamps();
            
            // Index
            $table->index(['status', 'created_at']);
            $table->index(['email', 'phone']);
            $table->index('created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};