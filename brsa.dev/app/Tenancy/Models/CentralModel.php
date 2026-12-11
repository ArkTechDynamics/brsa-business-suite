<?php

namespace App\Tenancy\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Base des modèles de la base centrale (landlord).
 *
 * Toutes les tables centrales vivent sur la connexion `central` et sont
 * totalement séparées des tables métier d'un tenant.
 */
abstract class CentralModel extends Model
{
    protected $connection = 'central';
}
