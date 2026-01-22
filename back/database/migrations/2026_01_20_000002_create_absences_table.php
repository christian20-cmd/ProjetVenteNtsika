<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('absences', function (Blueprint $table) {
            $table->string('ID_Absence_Absence')->primary();
            $table->string('Matricule_Absence');
            $table->string('Type_Absence_Absence');
            $table->date('Date_Debut_Absence');
            $table->date('Date_Fin_Absence');
            $table->string('Matricule_Employe');
            
            $table->foreign('Matricule_Employe')
                  ->references('Matricule_Employe')
                  ->on('employes')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('absences');
    }
};
