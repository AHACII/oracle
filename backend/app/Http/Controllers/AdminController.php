<?php

namespace App\Http\Controllers;

use App\Support\ApiRows;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    use ApiRows;

    public function dashboard(): JsonResponse
    {
        $db=DB::connection('oracle_gestion');
        $stats=$this->row((array)$db->selectOne('SELECT LE_GOURMET_ADMIN.PKG_STATISTIQUES.NB_COMMANDES() AS commandes,LE_GOURMET_ADMIN.PKG_STATISTIQUES.CHIFFRE_AFFAIRES() AS chiffre_affaires,LE_GOURMET_ADMIN.PKG_STATISTIQUES.NB_RESERVATIONS_EN_ATTENTE() AS reservations_en_attente FROM DUAL'));
        return response()->json(['stats'=>$stats,'categories'=>count($db->select('SELECT ID_CATEGORIE FROM LE_GOURMET_ADMIN.CATEGORIE')),'plats'=>count($db->select('SELECT ID_PLAT FROM LE_GOURMET_ADMIN.PLAT'))]);
    }
}
