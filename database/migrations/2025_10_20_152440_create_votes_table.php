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
        Schema::create('votes', function (Blueprint $table) {
            $table->id(); // clé primaire auto-incrémentée

            // le choix de l'utilisateur : 'bull' ou 'bear'
            $table->enum('choice', ['bull', 'bear']);

            // petite "empreinte" anonyme pour limiter le spam (IP + user-agent hashés)
            $table->string('fingerprint')->nullable();

            // colonnes created_at / updated_at gérées par Laravel
            $table->timestamps();

            // index utiles pour nos futures requêtes (filtrer par date et/ou par choix)
            $table->index(['choice']);
            $table->index(['created_at']);
        });
    }


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('votes');
    }
};
