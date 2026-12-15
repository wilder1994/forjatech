<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('colaborador');
            $table->boolean('is_support')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('module_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('module');
            $table->string('level');
            $table->timestamps();
            $table->unique(['user_id', 'module']);
        });

        foreach (['weapon_classes', 'brands', 'calibers', 'procedures'] as $catalog) {
            Schema::create($catalog, function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort')->default(0);
                $table->timestamps();
            });
        }

        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('document_type');
            $table->string('document_number');
            $table->string('name');
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['document_type', 'document_number']);
            $table->index('name');
        });

        Schema::create('weapons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('weapon_class_id')->constrained('weapon_classes');
            $table->foreignId('brand_id')->constrained();
            $table->foreignId('caliber_id')->constrained();
            $table->string('permit_number')->nullable();
            $table->string('serial_number');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique('serial_number');
        });

        Schema::create('catalog_items', function (Blueprint $table) {
            $table->id();
            $table->string('category');
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 14, 2)->default(0);
            $table->foreignId('procedure_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedTinyInteger('estimated_days')->nullable();
            $table->string('finish')->nullable();
            $table->string('coverage')->nullable();
            $table->string('maintenance_kind')->nullable();
            $table->string('component')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['category', 'is_active']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('number');
            $table->unsignedSmallInteger('year');
            $table->foreignId('client_id')->constrained();
            $table->foreignId('weapon_id')->constrained();
            $table->date('ordered_at');
            $table->date('promised_at')->nullable();
            $table->date('delivered_at')->nullable();
            $table->string('status')->index();
            $table->text('notes')->nullable();
            $table->string('procedures_label')->default('');
            $table->decimal('subtotal', 14, 2)->default(0);
            $table->string('legacy_order_path')->nullable();
            $table->string('legacy_permit_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancel_reason')->nullable();
            $table->timestamps();
            $table->unique(['year', 'number']);
            $table->index(['ordered_at', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('catalog_item_id')->nullable()->constrained()->nullOnDelete();
            $table->string('category');
            $table->string('name');
            $table->string('procedure_name')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 14, 2);
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('method');
            $table->decimal('amount', 14, 2);
            $table->date('paid_at');
            $table->string('reference')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('order_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('kind');
            $table->string('path');
            $table->string('original_name');
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
            $table->unique(['order_id', 'kind']);
        });

        Schema::create('shop_settings', function (Blueprint $table) {
            $table->id();
            $table->string('legal_name');
            $table->string('trade_name');
            $table->string('nit')->nullable();
            $table->string('tagline')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('logo_path')->nullable();
            $table->timestamps();
        });

        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind');
            $table->string('title');
            $table->text('body');
            $table->string('href')->nullable();
            $table->string('dedupe_key')->unique();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action');
            $table->string('auditable_type');
            $table->unsignedBigInteger('auditable_id');
            $table->string('summary');
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
            $table->index(['auditable_type', 'auditable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('shop_settings');
        Schema::dropIfExists('order_documents');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('catalog_items');
        Schema::dropIfExists('weapons');
        Schema::dropIfExists('clients');
        Schema::dropIfExists('procedures');
        Schema::dropIfExists('calibers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('weapon_classes');
        Schema::dropIfExists('module_grants');
        Schema::dropIfExists('users');
    }
};
