<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('category_id')->constrained()->onDelete('cascade');
            $table->foreignId('subcategory_id')->constrained()->onDelete('cascade');
            $table->foreignId('localisation_id')->constrained()->onDelete('cascade');
            $table->string('title');
            $table->text('description');
            $table->enum('type', ['don', 'vente', 'echange']);
            $table->decimal('price', 10, 2)->nullable();
            $table->enum('status', ['disponible', 'reserve', 'donne', 'termine'])->default('disponible');
            $table->enum('condition', ['neuf', 'bon_etat', 'usage'])->default('bon_etat');
            $table->enum('public_cible', ['tous', 'ong', 'artisans', 'familles'])->default('tous');
            $table->integer('quantite')->default(1);
            $table->string('unite')->nullable();
            $table->boolean('est_urgent')->default(false);
            $table->integer('vues_count')->default(0);
            $table->integer('favoris_count')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('listings');
    }
};
