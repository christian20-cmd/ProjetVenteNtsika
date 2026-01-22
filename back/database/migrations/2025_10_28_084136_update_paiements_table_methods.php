<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up()
    {
        DB::statement("ALTER TABLE paiements MODIFY COLUMN methode_paiement ENUM('virement', 'mobile_money', 'carte', 'especes', 'cheque', 'mobile') DEFAULT 'especes'");
        DB::statement("ALTER TABLE paiements MODIFY COLUMN statut ENUM('en_attente', 'valide', 'refuse', 'rembourse') DEFAULT 'valide'");
    }

    public function down()
    {
        DB::statement("ALTER TABLE paiements MODIFY COLUMN methode_paiement ENUM('virement', 'mobile_money', 'carte') DEFAULT 'virement'");
        DB::statement("ALTER TABLE paiements MODIFY COLUMN statut ENUM('en_attente', 'valide', 'refuse', 'rembourse') DEFAULT 'en_attente'");
    }
};
