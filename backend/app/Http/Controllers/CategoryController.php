<?php

namespace App\Http\Controllers;

use App\Support\ApiRows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use ApiRows;

    public function index(): JsonResponse
    {
        return response()->json($this->rows(DB::connection('oracle_lecture')->select('SELECT ID_CATEGORIE AS id, NOM AS name, ICONE AS icon FROM LE_GOURMET_ADMIN.CATEGORIE ORDER BY NOM')));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required','string','max:80',Rule::unique('oracle_lecture.LE_GOURMET_ADMIN.CATEGORIE','NOM')], 'icon' => ['nullable','string','max:80']]);
        $db=DB::connection('oracle_gestion'); $name=trim($data['name']); $icon=$data['icon'] ?? 'bi-tag';
        $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_CATEGORIE.AJOUTER(?,?); END;',[$name,$icon]);
        $created=$db->selectOne('SELECT ID_CATEGORIE AS id,NOM AS name,ICONE AS icon FROM LE_GOURMET_ADMIN.CATEGORIE WHERE NOM=?',[$name]);
        return response()->json($this->row((array)$created),201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $data = $request->validate(['name'=>['required','string','max:80',Rule::unique('oracle_lecture.LE_GOURMET_ADMIN.CATEGORIE','NOM')->ignore($id,'ID_CATEGORIE')], 'icon'=>['nullable','string','max:80']]);
        $db=DB::connection('oracle_gestion');
        abort_if(!$db->selectOne('SELECT ID_CATEGORIE FROM LE_GOURMET_ADMIN.CATEGORIE WHERE ID_CATEGORIE=?',[$id]),404,'Categorie introuvable.');
        $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_CATEGORIE.MODIFIER(?,?,?); END;',[$id,trim($data['name']),$data['icon'] ?? 'bi-tag']);
        return response()->json(['id'=>$id,'name'=>trim($data['name']),'icon'=>$data['icon'] ?? 'bi-tag']);
    }

    public function destroy(int $id): JsonResponse
    {
        $db=DB::connection('oracle_gestion');
        abort_if(!$db->selectOne('SELECT ID_CATEGORIE FROM LE_GOURMET_ADMIN.CATEGORIE WHERE ID_CATEGORIE=?',[$id]),404,'Categorie introuvable.');
        try { $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_CATEGORIE.SUPPRIMER(?); END;',[$id]); }
        catch (\Throwable $e) { return response()->json(['message'=>'Categorie introuvable ou encore liee a un plat.'],409); }
        return response()->json(null,204);
    }
}
