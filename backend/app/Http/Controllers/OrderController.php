<?php

namespace App\Http\Controllers;

use App\Support\ApiRows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    use ApiRows;

    public function index(): JsonResponse
    {
        $db=DB::connection('oracle_gestion');
        $orders=$this->rows($db->select('SELECT ID_COMMANDE AS id,NOM_CLIENT AS customer_name,TELEPHONE AS phone,LOWER(TYPE_COMMANDE) AS order_type,TOTAL AS total,TO_CHAR(DATE_COMMANDE,\'YYYY-MM-DD"T"HH24:MI:SS\') AS created_at,LOWER(STATUT) AS status FROM LE_GOURMET_ADMIN.COMMANDE ORDER BY DATE_COMMANDE DESC'));
        foreach($orders as &$order) { $order['items']=$this->lines((int)$order['id'],'oracle_gestion'); $order=$this->frontOrder($order); }
        return response()->json($orders);
    }

    public function show(int $id): JsonResponse
    {
        $rows=DB::connection('oracle_gestion')->select('SELECT ID_COMMANDE AS id,NOM_CLIENT AS customer_name,TELEPHONE AS phone,LOWER(TYPE_COMMANDE) AS order_type,TOTAL AS total,TO_CHAR(DATE_COMMANDE,\'YYYY-MM-DD"T"HH24:MI:SS\') AS created_at,LOWER(STATUT) AS status FROM LE_GOURMET_ADMIN.COMMANDE WHERE ID_COMMANDE=?',[$id]);
        abort_if(!$rows,404,'Commande introuvable.'); $order=$this->row((array)$rows[0]); $order['items']=$this->lines($id,'oracle_gestion');
        return response()->json($this->frontOrder($order));
    }

    public function store(Request $request): JsonResponse
    {
        $data=$request->validate(['customerName'=>['required','string','min:2','max:120'],'phone'=>['required','string','max:20'],'orderType'=>['required',\Illuminate\Validation\Rule::in(['sur_place','a_emporter'])],'items'=>['required','array','min:1','max:50'],'items.*.dish_id'=>['required','integer','distinct','exists:oracle_lecture.LE_GOURMET_ADMIN.PLAT,ID_PLAT'],'items.*.quantity'=>['required','integer','min:1','max:999']]);
        $db=DB::connection('oracle_vente');
        $order=$db->transaction(function() use($db,$data) {
            $id=(int)$this->row((array)$db->selectOne('SELECT LE_GOURMET_ADMIN.SEQ_COMMANDE.NEXTVAL AS id FROM DUAL'))['id'];
            $db->insert('INSERT INTO LE_GOURMET_ADMIN.COMMANDE(ID_COMMANDE,NOM_CLIENT,TELEPHONE,TYPE_COMMANDE,STATUT,TOTAL) VALUES(?,?,?,?,?,0)',[$id,$data['customerName'],$data['phone'],strtoupper($data['orderType']),'CONFIRMED']);
            foreach($data['items'] as $item) {
                $dish=$db->selectOne('SELECT PRIX FROM LE_GOURMET_ADMIN.PLAT WHERE ID_PLAT=?',[$item['dish_id']]);
                abort_if(!$dish,422,'Plat introuvable.');
                $price=(float)$this->row((array)$dish)['prix'];
                $db->insert('INSERT INTO LE_GOURMET_ADMIN.LIGNE_COMMANDE(ID_COMMANDE,ID_PLAT,QUANTITE,PRIX_UNITAIRE) VALUES(?,?,?,?)',[$id,$item['dish_id'],$item['quantity'],$price]);
            }
            $db->update('UPDATE LE_GOURMET_ADMIN.COMMANDE SET TOTAL=(SELECT NVL(SUM(QUANTITE*PRIX_UNITAIRE),0) FROM LE_GOURMET_ADMIN.LIGNE_COMMANDE WHERE ID_COMMANDE=?) WHERE ID_COMMANDE=?',[$id,$id]);
            return $id;
        });
        $rows=DB::connection('oracle_vente')->select('SELECT ID_COMMANDE AS id,NOM_CLIENT AS customer_name,TELEPHONE AS phone,LOWER(TYPE_COMMANDE) AS order_type,TOTAL AS total,TO_CHAR(DATE_COMMANDE,\'YYYY-MM-DD"T"HH24:MI:SS\') AS created_at,LOWER(STATUT) AS status FROM LE_GOURMET_ADMIN.COMMANDE WHERE ID_COMMANDE=?',[$order]);
        $result=$this->row((array)$rows[0]); $result['items']=$this->lines((int)$order,'oracle_vente');
        return response()->json($this->frontOrder($result),201);
    }

    public function updateStatus(Request $request,int $id): JsonResponse
    {
        $data=$request->validate(['status'=>['required',\Illuminate\Validation\Rule::in(['pending','confirmed','completed'])]]);
        $changed=DB::connection('oracle_gestion')->update('UPDATE LE_GOURMET_ADMIN.COMMANDE SET STATUT=? WHERE ID_COMMANDE=?',[strtoupper($data['status']),$id]);
        abort_if($changed===0,404,'Commande introuvable.');
        return response()->json(['id'=>$id,'status'=>$data['status']]);
    }

    public function destroy(int $id): JsonResponse
    {
        $db=DB::connection('oracle_gestion');
        $deleted=$db->transaction(function() use($db,$id) {
            $exists=$db->selectOne('SELECT ID_COMMANDE FROM LE_GOURMET_ADMIN.COMMANDE WHERE ID_COMMANDE=? FOR UPDATE',[$id]);
            if (!$exists) return false;
            $db->delete('DELETE FROM LE_GOURMET_ADMIN.LIGNE_COMMANDE WHERE ID_COMMANDE=?',[$id]);
            $db->delete('DELETE FROM LE_GOURMET_ADMIN.COMMANDE WHERE ID_COMMANDE=?',[$id]);
            return true;
        });
        abort_if(!$deleted,404,'Commande introuvable.');
        return response()->json(null,204);
    }

    private function lines(int $id,string $connection): array
    {
        $rows=$this->rows(DB::connection($connection)->select('SELECT L.ID_PLAT AS dish_id,P.NOM AS name,L.QUANTITE AS quantity,L.PRIX_UNITAIRE AS unit_price,L.QUANTITE*L.PRIX_UNITAIRE AS subtotal,P.IMAGE AS image FROM LE_GOURMET_ADMIN.LIGNE_COMMANDE L JOIN LE_GOURMET_ADMIN.PLAT P ON P.ID_PLAT=L.ID_PLAT WHERE L.ID_COMMANDE=? ORDER BY P.NOM',[$id]));
        return array_map(fn($item)=>['dish'=>['id'=>(int)$item['dish_id'],'name'=>$item['name'],'category'=>'','description'=>'','price'=>(float)$item['unit_price'],'image'=>$item['image'] ?? ''],'quantity'=>(int)$item['quantity']],$rows);
    }

    private function frontOrder(array $order): array
    {
        return ['id'=>(int)$order['id'],'customerName'=>$order['customer_name'],'phone'=>$order['phone'],'orderType'=>$order['order_type'],'total'=>(float)$order['total'],'date'=>$order['created_at'],'status'=>$order['status'],'items'=>$order['items']];
    }
}
