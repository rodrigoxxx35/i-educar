<?php
namespace App\Http\Controllers;

use App\Menu;
use App\User;
use App\Models\LegacyRegistration;
use App\Models\LegacySchoolHistory;
use App\Models\RegistrationStatus;
use App\Services\SigedSchoolScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SigedCertificateController extends Controller
{
    public function __construct(private SigedSchoolScope $scope) {}

    private function authorizeType(User $user, string $type): void
    {
        abort_unless(in_array($type,['matricula','escolaridade','transferencia','historico'],true),404);
        abort_unless(SigedDocumentController::allowed($user),403);
        if ($type==='historico') abort_unless($user->can('view',999613),403);
    }

    private function registrations(User $user, string $type)
    {
        $query=LegacyRegistration::query()->whereIn('ref_ref_cod_escola',$this->scope->query($user)->select('escola.cod_escola'))
            ->where('ativo',1)->where('ultima_matricula',1)
            ->where(fn($q)=>$q->where('dependencia',false)->orWhereNull('dependencia'))
            ->whereHas('student',fn($q)=>$q->where('ativo',1))
            ->with('student.person','school.person','school.organization','grade','course');
        if ($type==='matricula') $query->where('ano',now('America/Bahia')->year)->where('aprovado',RegistrationStatus::ONGOING);
        if ($type==='transferencia') $query->where('aprovado',RegistrationStatus::TRANSFERRED);
        if ($type==='escolaridade') $query->whereIn('aprovado',[1,2,3,4,5,6,7,8,10,12,13,14]);
        return $query;
    }

    public function index(Request $request, string $type)
    {
        $user=$request->user();
        $this->authorizeType($user,$type);
        $data=$request->validate(['school'=>'nullable|integer|min:1|max:2147483647','year'=>'nullable|integer|min:2000|max:2100','registration'=>'nullable|integer|min:1|max:2147483647']);
        $school=$data['school']??null; $year=(int)($data['year']??now('America/Bahia')->year); $registration=$data['registration']??null;
        $schools=$this->scope->query($user)->with('person','organization')->orderBy('cod_escola')->get();
        $rows=null;
        if ($school) {
            abort_unless($schools->contains(fn($s)=>(int)$s->getKey()===(int)$school),404);
            $rows=$this->registrations($user,$type)->where('ref_ref_cod_escola',$school)->where('ano',$year)
                ->when($registration,fn($q)=>$q->whereKey($registration))->orderBy('cod_matricula')->paginate(25)->withQueryString();
        }
        $menu=Menu::user($user);
        return response()->view('siged.certificates-index',compact('user','menu','type','schools','school','year','registration','rows'))->header('Cache-Control','private, no-store');
    }

    private function snapshot(User $user,string $type,int $registration): array
    {
        $this->authorizeType($user,$type);
        $r=$this->registrations($user,$type)->whereKey($registration)->firstOrFail();
        abort_unless($r->student?->person && $r->school?->name && $r->grade && $r->course,422);
        $data=['version'=>1,'type'=>$type,'school_id'=>(int)$r->ref_ref_cod_escola,'school'=>$r->school->name,
            'registration'=>(int)$r->getKey(),'student'=>$r->student->person->name,'year'=>(int)$r->ano,
            'grade'=>$r->grade->name,'course'=>$r->course->name,
            'status'=>(new RegistrationStatus)->getDescriptiveValues()[(int)$r->aprovado]??'Não identificada',
            'date'=>now('America/Bahia')->format('d/m/Y'),'history'=>[]];
        if ($type==='historico') {
            // Nunca incorpora registros de outras unidades ou registros sem vínculo explícito.
            $histories=LegacySchoolHistory::query()->where('ref_cod_aluno',$r->ref_cod_aluno)
                ->where('ref_cod_escola',$r->ref_ref_cod_escola)->where('ref_cod_instituicao',$r->school->ref_cod_instituicao)
                ->where('ativo',1)->with(['disciplines'=>fn($q)=>$q->where('ref_ref_cod_aluno',$r->ref_cod_aluno)->orderBy('sequencial')])
                ->orderBy('ano')->orderBy('sequencial')->get();
            foreach ($histories as $h) {
                $data['history'][]=['year'=>$h->ano,'grade'=>$h->nm_serie,'course'=>$h->nm_curso,'status'=>(new \App\Models\SchoolHistoryStatus)->getDescriptiveValues()[(int)$h->aprovado]??'Não identificada',
                    'hours'=>$h->carga_horaria,'days'=>$h->dias_letivos,'frequency'=>$h->frequencia,
                    'subjects'=>$h->disciplines->map(fn($d)=>['name'=>$d->nm_disciplina,'score'=>$d->nota,'absences'=>$d->faltas,'hours'=>$d->carga_horaria_disciplina])->all()];
            }
        }
        return $data;
    }

    private function render(array $data, ?string $code=null, ?string $digest=null, bool $revoked=false)
    {
        return response()->view('siged.certificates-print',compact('data','code','digest','revoked'))
            ->header('Cache-Control','private, no-store')->header('X-Robots-Tag','noindex, nofollow')->header('Referrer-Policy','no-referrer');
    }

    public function preview(Request $request,string $type,int $registration)
    {
        return $this->render($this->snapshot($request->user(),$type,$registration));
    }

    public function issue(Request $request,string $type,int $registration)
    {
        $request->validate(['confirm'=>'accepted']);
        $data=$this->snapshot($request->user(),$type,$registration);
        abort_if($type==='historico' && !$data['history'],422,'Nenhum histórico registrado nesta unidade.');
        $json=json_encode($data,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);
        $code=(string)Str::uuid();
        DB::table('siged_document_protocols')->insert(['code'=>$code,'school_id'=>$data['school_id'],'document_type'=>$type,
            'issued_by'=>$request->user()->getKey(),'payload'=>Crypt::encryptString($json),'digest'=>hash('sha256',$json),'created_at'=>now()]);
        return redirect()->route('siged.certificates.verify',['code'=>$code]);
    }

    private function protocol(Request $request,string $code)
    {
        abort_unless(SigedDocumentController::allowed($request->user()),403);
        $row=DB::table('siged_document_protocols')->where('code',$code)
            ->whereIn('school_id',$this->scope->query($request->user())->select('escola.cod_escola'))->first();
        abort_unless($row,404);
        $this->authorizeType($request->user(),$row->document_type);
        return $row;
    }

    public function verify(Request $request,string $code)
    {
        $row=$this->protocol($request,$code);
        $json=Crypt::decryptString($row->payload);
        abort_unless(hash_equals($row->digest,hash('sha256',$json)),409,'Integridade do registro não confirmada.');
        return $this->render(json_decode($json,true,512,JSON_THROW_ON_ERROR),$row->code,$row->digest,$row->revoked_at!==null);
    }

    public function revoke(Request $request,string $code)
    {
        $request->validate(['confirm'=>'accepted']);
        $row=$this->protocol($request,$code);
        DB::table('siged_document_protocols')->where('code',$row->code)->whereNull('revoked_at')
            ->update(['revoked_at'=>now(),'revoked_by'=>$request->user()->getKey()]);
        return redirect()->route('siged.certificates.verify',['code'=>$code]);
    }

    public function lookup(Request $request)
    {
        $user=$request->user(); abort_unless(SigedDocumentController::allowed($user),403);
        $data=$request->validate(['code'=>'nullable|uuid']);
        if (!empty($data['code'])) return redirect()->route('siged.certificates.verify',['code'=>$data['code']]);
        $menu=Menu::user($user);
        return response()->view('siged.certificates-lookup',compact('user','menu'))->header('Cache-Control','private, no-store');
    }
}
