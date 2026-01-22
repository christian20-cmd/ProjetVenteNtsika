<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Absence extends Model
{
    use HasFactory;

    protected $table = 'absences';
    protected $primaryKey = 'ID_Absence_Absence';

    protected $fillable = [
        'ID_Absence_Absence',
        'Matricule_Absence',
        'Type_Absence_Absence',
        'Date_Debut_Absence',
        'Date_Fin_Absence',
        'Matricule_Employe',
    ];

    public $timestamps = false;

    public function employe()
    {
        return $this->belongsTo(Employe::class, 'Matricule_Employe', 'Matricule_Employe');
    }
}
