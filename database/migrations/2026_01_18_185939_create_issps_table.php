<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
        {
            Schema::create('issps', function (Blueprint $table) {
                $table->id();
                $table->string('name'); // e.g., "ITMS ISSP 2024", "FS ISSP 2024"
                $table->text('description')->nullable();
                $table->integer('year');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });

            // Add issp_id to peripherals table
            Schema::table('peripherals', function (Blueprint $table) {
                $table->foreignId('issp_id')->nullable()->after('brand_id')->constrained('issps')->nullOnDelete();
            });
        }

        public function down(): void
        {
            Schema::table('peripherals', function (Blueprint $table) {
                $table->dropForeign(['issp_id']);
                $table->dropColumn('issp_id');
            });
            
            Schema::dropIfExists('issps');
        }
};
