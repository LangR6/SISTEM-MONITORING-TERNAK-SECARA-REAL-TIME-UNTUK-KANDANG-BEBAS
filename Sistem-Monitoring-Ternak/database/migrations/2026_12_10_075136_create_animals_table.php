
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('animals', function (Blueprint $table) {
            $table->id();

            $table->string('animal_code')->unique();
            $table->string('name');
            $table->string('species')->default('Sapi');
            $table->string('gender')->nullable();
            $table->date('birth_date')->nullable();

            $table->string('status')->default('aktif');
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('animals');
    }
};
