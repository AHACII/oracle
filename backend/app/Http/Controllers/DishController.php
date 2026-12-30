<?php

namespace App\Http\Controllers;

use App\Support\ApiRows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DishController extends Controller
{
    use ApiRows;

    private const QUERY = 'SELECT P.ID_PLAT AS id,P.NOM AS name,C.NOM AS category,P.DESCRIPTION AS description,P.PRIX AS price,P.IMAGE AS image,P.ID_CATEGORIE AS category_id FROM LE_GOURMET_ADMIN.PLAT P JOIN LE_GOURMET_ADMIN.CATEGORIE C ON C.ID_CATEGORIE=P.ID_CATEGORIE';

    public function index(Request $request): JsonResponse
    {
        $sql = self::QUERY; $params = []; $where = [];
        if ($request->filled('category_id')) { $where[] = 'P.ID_CATEGORIE=?'; $params[] = (int)$request->query('category_id'); }
        if ($request->filled('category')) { $where[] = 'LOWER(C.NOM)=LOWER(?)'; $params[] = $request->query('category'); }
        if ($request->filled('q')) { $where[] = '(LOWER(P.NOM) LIKE ? OR LOWER(P.DESCRIPTION) LIKE ?)'; $q='%'.mb_strtolower($request->query('q')).'%'; $params[]=$q; $params[]=$q; }
        if ($where) $sql .= ' WHERE '.implode(' AND ',$where);
        $sql .= ' ORDER BY P.NOM';
        return response()->json($this->rows(DB::connection('oracle_lecture')->select($sql,$params)));
    }

    public function show(int $id): JsonResponse
    {
        $result = DB::connection('oracle_lecture')->select(self::QUERY.' WHERE P.ID_PLAT=?',[$id]);
        abort_if(!$result,404,'Plat introuvable.');
        return response()->json($this->row((array)$result[0]));
    }

    public function store(Request $request): JsonResponse
    {
        $data=$this->validateDish($request); $db=DB::connection('oracle_gestion');
        $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_PLAT.AJOUTER(?,?,?,?,?); END;',[$data['category_id'],$data['name'],$data['description']??null,$data['price'],$data['image']??null]);
        $found=$db->selectOne('SELECT ID_PLAT AS id FROM LE_GOURMET_ADMIN.PLAT WHERE ID_CATEGORIE=? AND NOM=?',[$data['category_id'],$data['name']]);
        return response()->json($this->find((int)$this->row((array)$found)['id']),201);
    }

    public function update(Request $request,int $id): JsonResponse
    {
        $data=$this->validateDish($request); $db=DB::connection('oracle_gestion');
        abort_if(!$db->selectOne('SELECT ID_PLAT FROM LE_GOURMET_ADMIN.PLAT WHERE ID_PLAT=?',[$id]),404,'Plat introuvable.');
        $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_PLAT.MODIFIER(?,?,?,?,?,?); END;',[$id,$data['category_id'],$data['name'],$data['description']??null,$data['price'],$data['image']??null]);
        return response()->json($this->find($id));
    }

    public function destroy(int $id): JsonResponse
    {
        $db=DB::connection('oracle_gestion');
        abort_if(!$db->selectOne('SELECT ID_PLAT FROM LE_GOURMET_ADMIN.PLAT WHERE ID_PLAT=?',[$id]),404,'Plat introuvable.');
        try { $db->statement('BEGIN LE_GOURMET_ADMIN.PKG_PLAT.SUPPRIMER(?); END;',[$id]); }
        catch (\Throwable $e) { return response()->json(['message'=>'Ce plat figure dans une commande et doit etre conserve pour son historique.'],409); }
        return response()->json(null,204);
    }

    private function validateDish(Request $request): array
    {
        return $request->validate(['category_id'=>['required','integer','exists:oracle_lecture.LE_GOURMET_ADMIN.CATEGORIE,ID_CATEGORIE'],'name'=>['required','string','max:120'],'description'=>['nullable','string','max:500'],'price'=>['required','numeric','min:0','max:99999999.99'],'image'=>['nullable','url','max:500']]);
    }

    private function find(int $id): array
    {
        $rows=DB::connection('oracle_lecture')->select(self::QUERY.' WHERE P.ID_PLAT=?',[$id]);
        return $this->row((array)$rows[0]);
    }
}
