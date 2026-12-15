<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_documents', function (Blueprint $table): void {
            $table->index('order_id');
        });

        Schema::table('order_documents', function (Blueprint $table): void {
            $table->dropUnique(['order_id', 'kind']);
        });
    }

    public function down(): void
    {
        Schema::table('order_documents', function (Blueprint $table): void {
            $table->unique(['order_id', 'kind']);
        });
    }
};
