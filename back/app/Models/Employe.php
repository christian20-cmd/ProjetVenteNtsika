<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Employe extends Model
{
    use HasFactory;

    protected $table = 'employes';
    protected $primaryKey = 'Matricule_Employe';

    protected $fillable = [
        'Matricule_Employe',
        'Nom_Employe',
        'Prenom_Employe',
        'Numero_Employe',
        'Sigle_Employe',
    ];

    public $timestamps = false;

    public function absences()
    {
        return $this->hasMany(Absence::class, 'Matricule_Employe', 'Matricule_Employe');
    }

    public function missions()
    {
        return $this->hasMany(Mission::class, 'Matricule_Employe', 'Matricule_Employe');
    }
}
