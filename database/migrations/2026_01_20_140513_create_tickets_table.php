<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('schedule_id')->constrained('schedules')->onDelete('cascade')->nullable();
            $table->string('reference')->unique();
            
            // Informations du voyage
            $table->string('company_name');
            $table->string('from_city');
            $table->string('to_city');
            $table->datetime('travel_date');
            $table->time('departure_time');
            $table->string('schedule_reference')->nullable();
            
            // Informations du ticket
            $table->integer('quantity')->default(1);
            $table->enum('ticket_type', ['standard', 'comfort', 'vip'])->default('standard');
            $table->decimal('base_price', 10, 2);
            $table->decimal('ticket_type_price', 10, 2)->default(0);
            $table->decimal('price_per_ticket', 10, 2);
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount', 10, 2)->default(0);
            $table->string('promo_code')->nullable();
            $table->decimal('total_amount', 10, 2);
            
            // Informations de paiement
            $table->enum('payment_method', ['mobile', 'card', 'qr'])->default('mobile');
            $table->string('payment_reference')->nullable();
            $table->enum('payment_status', ['pending', 'completed', 'failed'])->default('pending');
            
            // QR code et statut
            $table->text('qr_code_url')->nullable();
            $table->enum('status', ['pending', 'confirmed', 'cancelled', 'used'])->default('pending');
            
            // Métadonnées
            $table->json('metadata')->nullable(); // Pour stocker des infos supplémentaires
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};