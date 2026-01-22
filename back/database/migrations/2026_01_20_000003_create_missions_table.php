<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('missions', function (Blueprint $table) {
            $table->string('Ordre_Mission_Mission')->primary();
            $table->string('Matricule_Mission');
            $table->string('Code_Analytique_Mission');
            $table->date('Date_Debut_Mission');
            $table->date('Date_Fin_Mission');
            $table->string('Code_Geographique_Mission');
            $table->string('Matricule_Employe');
            
            $table->foreign('Matricule_Employe')
                  ->references('Matricule_Employe')
                  ->on('employes')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('missions');
    }
};
