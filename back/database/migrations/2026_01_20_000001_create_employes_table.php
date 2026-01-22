<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('employes', function (Blueprint $table) {
            $table->string('Matricule_Employe')->primary();
            $table->string('Nom_Employe');
            $table->string('Prenom_Employe');
            $table->string('Numero_Employe');
            $table->string('Sigle_Employe');
        });
    }

    public function down()
    {
        Schema::dropIfExists('employes');
    }
};
