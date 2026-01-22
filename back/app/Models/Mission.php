<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mission extends Model
{
    use HasFactory;

    protected $table = 'missions';
    protected $primaryKey = 'Ordre_Mission_Mission';

    protected $fillable = [
        'Ordre_Mission_Mission',
        'Matricule_Mission',
        'Code_Analytique_Mission',
        'Date_Debut_Mission',
        'Date_Fin_Mission',
        'Code_Geographique_Mission',
        'Matricule_Employe',
    ];

    public $timestamps = false;

    public function employe()
    {
        return $this->belongsTo(Employe::class, 'Matricule_Employe', 'Matricule_Employe');
    }
}
