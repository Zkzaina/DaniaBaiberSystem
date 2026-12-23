<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * FOUNDATION (shared booking data): booking_items, the lines of a booking (FSD §10 booking_items;
 * ERD v0.1 booking_items): package header and its contents (parent_line_id), services, koshas, rental items,
 * products, supplier («external») items and other requests.
 *
 * - ref_id points to the catalogue row of line_type (package, service, kosha, inventory_item, product), as the
 *   FSD says; it has no foreign key because it points to several tables. The ERD's one column per type
 *   (service_id, kosha_id …) was not used. external_item and other_request lines have no ref_id.
 * - Prices are a snapshot in fils: later catalogue changes never change a saved line (US-034-a).
 * - supplier_id: no foreign key yet; US-031 creates suppliers and adds it.
 * - payable_id: the supplier-cost payable of an external item (one payable per line, as the ERD draws it).
 * - product_status (made-to-order products) is added by US-047.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('parent_line_id')->nullable()->constrained('booking_items')->restrictOnDelete();
            $table->string('line_type', 16);
            $table->unsignedBigInteger('ref_id')->nullable();
            $table->string('name_snapshot');
            $table->unsignedInteger('qty')->default(1);
            $table->bigInteger('unit_price_fils');
            $table->bigInteger('total_fils');
            $table->boolean('price_edited')->default(false);
            $table->text('kosha_options')->nullable();
            $table->dateTime('delivery_due_at')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable()->index();
            $table->bigInteger('cost_fils')->nullable();
            $table->dateTime('supplier_receive_at')->nullable();
            $table->dateTime('supplier_return_at')->nullable();
            $table->dateTime('supplier_confirmed_at')->nullable();
            $table->string('supplier_return_status', 10)->nullable();
            $table->foreignId('payable_id')->nullable()->unique()->constrained('payables')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['line_type', 'ref_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_items');
    }
};
