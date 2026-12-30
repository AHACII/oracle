<?php

namespace App\Http\Controllers;

use App\Support\ApiRows;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReservationController extends Controller
{
    use ApiRows;

    public function index(): JsonResponse
    {
        $rows=$this->rows(DB::connection('oracle_gestion')->select('SELECT ID_RESERVATION AS id,NOM_CLIENT AS name,COURRIEL AS email,TELEPHONE AS phone,NOMBRE_PERSONNES AS number_of_people,TO_CHAR(DATE_RESERVATION,\'YYYY-MM-DD\') AS reservation_date,HEURE_RESERVATION AS time,LOWER(STATUT) AS status FROM LE_GOURMET_ADMIN.RESERVATION ORDER BY DATE_RESERVATION DESC,HEURE_RESERVATION'));
        return response()->json(array_map(fn($r)=>['id'=>(int)$r['id'],'name'=>$r['name'],'email'=>$r['email'],'phone'=>$r['phone'],'numberOfPeople'=>(int)$r['number_of_people'],'date'=>$r['reservation_date'],'time'=>$r['time'],'status'=>$r['status']],$rows));
    }

    public function store(Request $request): JsonResponse
    {
        $data=$request->validate(['name'=>['required','string','min:2','max:120'],'email'=>['required','email','max:254'],'phone'=>['required','string','max:20'],'numberOfPeople'=>['required','integer','between:1,20'],'date'=>['required','date','after_or_equal:today'],'time'=>['required','date_format:H:i']]);
        $db=DB::connection('oracle_vente'); $id=(int)$this->row((array)$db->selectOne('SELECT LE_GOURMET_ADMIN.SEQ_RESERVATION.NEXTVAL AS id FROM DUAL'))['id'];
        $db->insert('INSERT INTO LE_GOURMET_ADMIN.RESERVATION(ID_RESERVATION,NOM_CLIENT,COURRIEL,TELEPHONE,NOMBRE_PERSONNES,DATE_RESERVATION,HEURE_RESERVATION,STATUT) VALUES(?,?,?,?,?,TO_DATE(? ,\'YYYY-MM-DD\'),?,\'PENDING\')',[$id,$data['name'],mb_strtolower($data['email']),$data['phone'],$data['numberOfPeople'],$data['date'],$data['time']]);
        return response()->json(['id'=>$id,'name'=>$data['name'],'email'=>$data['email'],'phone'=>$data['phone'],'numberOfPeople'=>$data['numberOfPeople'],'date'=>$data['date'],'time'=>$data['time'],'status'=>'pending'],201);
    }

    public function updateStatus(Request $request,int $id): JsonResponse
    {
        $data=$request->validate(['status'=>['required',Rule::in(['pending','confirmed','cancelled'])]]);
        $changed=DB::connection('oracle_gestion')->update('UPDATE LE_GOURMET_ADMIN.RESERVATION SET STATUT=? WHERE ID_RESERVATION=?',[strtoupper($data['status']),$id]);
        abort_if($changed===0,404,'Reservation introuvable.'); return response()->json(['id'=>$id,'status'=>$data['status']]);
    }

    public function destroy(int $id): JsonResponse
    {
        $changed=DB::connection('oracle_gestion')->delete('DELETE FROM LE_GOURMET_ADMIN.RESERVATION WHERE ID_RESERVATION=? AND STATUT=\'CANCELLED\' AND DATE_RESERVATION<SYSDATE',[$id]);
        abort_if($changed===0,409,'La reservation doit etre annulee et sa date passee pour etre supprimee.');
        return response()->json(null,204);
    }
}
