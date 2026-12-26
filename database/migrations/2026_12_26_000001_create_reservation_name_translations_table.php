<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservation_name_translations', function (Blueprint $table): void {
            $table->char('name_key', 64)->primary();
            $table->string('kind', 10);
            $table->string('source_name');
            $table->string('ar');
            $table->string('en');
            $table->string('ps');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reservation_name_translations');
    }
};
