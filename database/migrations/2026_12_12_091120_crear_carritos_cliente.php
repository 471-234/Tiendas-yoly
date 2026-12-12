<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('carritos_cliente', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->primary('user_id');
            $table->unsignedBigInteger('version');
            $table->longText('lineas');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carritos_cliente');
    }
};
