<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('user_id')->constrained();
            $table->text('prompt');
            $table->string('size');
            $table->string('quality');
            $table->json('urls')->nullable();
            $table->string('status')->default('pending');
            $table->string('pixelforge_id')->nullable()->unique();
            $table->decimal('estimation_min')->nullable();
            $table->decimal('estimation_max')->nullable();
            $table->json('rates')->nullable();
            $table->json('usage')->nullable();
            $table->unsignedBigInteger('supplier_cost_nanodollars')->nullable();
            $table->unsignedBigInteger('billed_amount_nanodollars')->nullable();
            $table->json('error')->nullable();
            $table->text('image')->nullable();
            $table->timestamp('image_url_expires_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index('status');
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::dropIfExists('generations');
    }
};
