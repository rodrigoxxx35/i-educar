<?php

namespace App\Http\Controllers;

use App\Menu;
use App\Process;
use App\User;
use App\Models\RegistrationStatus;
use App\Repositories\EducacensoRepository;
use App\Services\SigedSchoolScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SigedOfficeController extends Controller
{
    public function __construct(private SigedSchoolScope $scope) {}

    public static function canReports(User $user): bool
    {
        $gate = Gate::forUser($user);
        return !$user->isLibrary() && $gate->allows('view', 561)
            && ($gate->allows('view', 578) || $gate->allows('view', 586) || $gate->allows('view', 635));
    }

    private function authorizedLinks(User $user, $menu): array
    {
        $links = [];
        $walk = function ($nodes) use (&$walk, &$links, $user) {
            foreach ($nodes as $node) {
                if (!$node->active) continue;
                $url = $node->link;
                if ($node->process && is_string($url) && str_starts_with($url, '/')
                    && !str_starts_with($url, '//') && !str_contains($url, chr(92))
                    && !preg_match('/[\x00-\x20]/', $url)
                    && Gate::forUser($user)->allows('view', (int) $node->process)) {
                    $links[$url] = $node->title;
                }
                $walk($node->children);
            }
        };
        $walk($menu);
        return $links;
    }

    private function documents(User $user, $menu): array
    {
        $available = $this->authorizedLinks($user, $menu);
        $items = [];
        if (SigedDocumentController::allowed($user)) {
            $items[] = ['url'=>route('siged.documents.enrollment'),'title'=>'Declaração de matrícula','description'=>'Minuta A4 para conferência, impressão e assinatura.'];
            foreach (['escolaridade'=>'Declaração de escolaridade','transferencia'=>'Declaração de situação de transferência','historico'=>'Extrato do histórico escolar'] as $type=>$title) {
                if ($type==='historico' && !$user->can('view',999613)) continue;
                $items[]=['url'=>route('siged.certificates.index',['type'=>$type]),'title'=>$title,'description'=>'Conferência, impressão e protocolo interno.'];
            }
            $items[]=['url'=>route('siged.certificates.lookup'),'title'=>'Conferir protocolo','description'=>'Consultar ou cancelar registro documental autorizado.'];
        }
        foreach ([
            ['/intranet/educar_aluno_lst.php','Ficha e documentação do estudante','Localizar o cadastro e conferir seus documentos.',578],
            ['/module/HistoricoEscolar/processamento','Históricos escolares','Processamento e conferência no módulo nativo.',999613],
            ['/intranet/DocumentacaoPadrao.php','Documentação padrão','Configuração da documentação exigida no cadastro.',578],
        ] as [$url,$title,$description,$process]) {
            if (isset($available[$url]) && Gate::forUser($user)->allows('view',$process)) {
                $items[] = compact('url','title','description');
            }
        }
        if (Gate::forUser($user)->allows('view',642)) {
            $items[] = ['url'=>route('siged.report'),'title'=>'Boletim e acompanhamento','Consulta e impressão, sem valor de certificação.'];
        }
        // Somente relatórios/documentos de extensões efetivamente registrados no menu.
        foreach ($available as $url=>$title) {
            if (preg_match('/(?:boletim|declaraç|atestado|certificado|histórico escolar)/iu',$title)
                && str_starts_with($url,'/module/') && !in_array($url,array_column($items,'url'),true)) {
                $items[] = ['url'=>$url,'title'=>$title,'description'=>'Funcionalidade nativa disponível para seu perfil.'];
            }
        }
        return $items;
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $menu = Menu::user($user);
        $documents = $this->documents($user,$menu);
        $reports = self::canReports($user);
        $census = !$user->isLibrary() && $user->can('view',Process::EDUCACENSO_CONSULT);
        abort_unless($documents || $reports || $census,403);
        return response()->view('siged.office',compact('user','menu','documents','reports','census'))->header('Cache-Control','private, no-store');
    }

    public function reports(Request $request)
    {
        $user = $request->user();
        abort_unless(self::canReports($user),403);
        $data = $request->validate(['year'=>'nullable|integer|min:2000|max:2100','school'=>'nullable|integer|min:1|max:2147483647','format'=>'nullable|in:csv']);
        $year = (int) ($data['year'] ?? now('America/Bahia')->year);
        $schools = $this->scope->query($user)->with('person','organization')->orderBy('cod_escola')->get();
        $chosen = $data['school'] ?? null;
        if ($chosen) abort_unless($schools->contains(fn ($school)=>(int)$school->getKey()===(int)$chosen),404);
        $selected = $chosen ? $schools->filter(fn ($school)=>(int)$school->getKey()===(int)$chosen) : $schools;
        $ids = $selected->modelKeys();
        $canStudents = $user->can('view',578);
        $canClasses = $user->can('view',586);
        $canStaff = $user->can('view',635);
        $columns = ['school'=>'Escola'];
        $registrations = collect(); $classes = collect(); $staff = collect();
        if ($canStudents) {
            $columns += ['students'=>'Alunos distintos','registrations'=>'Matrículas','ongoing'=>'Cursando','approved'=>'Aprovadas','failed'=>'Reprovadas','transferred'=>'Transferidas','abandoned'=>'Deixaram de frequentar','reclassified'=>'Reclassificadas','in_exam'=>'Em exame','pre_registration'=>'Pré-matrículas','deceased'=>'Falecidos','other'=>'Outras situações'];
            $groups = [
                'ongoing'=>[RegistrationStatus::ONGOING],
                'approved'=>[RegistrationStatus::APPROVED,RegistrationStatus::APPROVED_PAST_EXAM,RegistrationStatus::APPROVED_WITHOUT_EXAM,RegistrationStatus::APPROVED_WITH_DEPENDENCY,RegistrationStatus::APPROVED_BY_BOARD],
                'failed'=>[RegistrationStatus::REPROVED,RegistrationStatus::REPROVED_BY_ABSENCE],
                'transferred'=>[RegistrationStatus::TRANSFERRED],
                'abandoned'=>[RegistrationStatus::ABANDONED],
                'reclassified'=>[RegistrationStatus::RECLASSIFIED],
                'in_exam'=>[RegistrationStatus::IN_EXAM],
                'pre_registration'=>[RegistrationStatus::PRE_REGISTRATION],
                'deceased'=>[RegistrationStatus::DECEASED],
            ];
            $statusSql = [];
            $known = [];
            foreach ($groups as $key=>$codes) {
                $statusSql[] = 'count(*) FILTER (WHERE aprovado IN ('.implode(',',$codes).')) AS '.$key;
                $known = array_merge($known,$codes);
            }
            $statusSql[] = 'count(*) FILTER (WHERE aprovado IS NULL OR aprovado NOT IN ('.implode(',',$known).')) AS other';
            $registrations = DB::table('pmieducar.matricula')->whereIn('ref_ref_cod_escola',$ids)
                ->where('ano',$year)->where('ativo',1)->where('ultima_matricula',1)
                ->selectRaw('ref_ref_cod_escola AS school_id, count(distinct ref_cod_aluno) AS students, count(*) AS registrations')
                ->selectRaw(implode(', ',$statusSql))
                ->groupBy('ref_ref_cod_escola')->get()->keyBy('school_id');
        }
        if ($canClasses) {
            $columns['classes'] = 'Turmas';
            $classes = DB::table('pmieducar.turma')->whereIn('ref_ref_cod_escola',$ids)->where('ano',$year)->where('ativo',1)
                ->selectRaw('ref_ref_cod_escola AS school_id, count(*) AS total')->groupBy('ref_ref_cod_escola')->get()->keyBy('school_id');
        }
        if ($canStaff) {
            $columns['staff'] = 'Servidores alocados';
            $staff = DB::table('pmieducar.servidor_alocacao')->whereIn('ref_cod_escola',$ids)->where('ano',$year)->where('ativo',1)
                ->selectRaw('ref_cod_escola AS school_id, count(distinct ref_cod_servidor) AS total')->groupBy('ref_cod_escola')->get()->keyBy('school_id');
        }
        $rows = $selected->map(function ($school) use ($columns,$registrations,$classes,$staff) {
            $id = $school->getKey();
            $row = ['school'=>$school->name ?? ('Escola '.$id)];
            foreach (array_keys($columns) as $key) {
                if ($key==='school') continue;
                $row[$key] = (int) match($key) {
                    'classes'=>$classes->get($id)?->total ?? 0,
                    'staff'=>$staff->get($id)?->total ?? 0,
                    default=>$registrations->get($id)?->{$key} ?? 0,
                };
            }
            return $row;
        })->values();
        if (($data['format'] ?? '')==='csv') {
            return response()->streamDownload(function () use ($columns,$rows) {
                $out = fopen('php://output','w');
                fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,array_values($columns),';','"','');
                foreach ($rows as $row) {
                    $line = array_map(function ($value) {
                        // Neutraliza fórmulas em nomes provenientes dos cadastros.
                        return is_string($value) && preg_match('/^[\s\x{FEFF}]*[=+\-@]/u',$value) ? "'".$value : $value;
                    },array_values($row));
                    fputcsv($out,$line,';','"','');
                }
                fclose($out);
            },'siged-relatorio-'.$year.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
        }
        $menu = Menu::user($user);
        return response()->view('siged.office-reports',compact('user','menu','year','schools','chosen','columns','rows'))->header('Cache-Control','private, no-store');
    }

    public function census(Request $request, EducacensoRepository $repository)
    {
        $user = $request->user();
        abort_unless(!$user->isLibrary() && $user->can('view',Process::EDUCACENSO_CONSULT),403);
        $data = $request->validate(['year'=>'nullable|integer|min:2000|max:2100','school'=>'nullable|integer|min:1|max:2147483647','format'=>'nullable|in:csv']);
        $year = (int) ($data['year'] ?? now('America/Bahia')->year);
        $schools = $this->scope->query($user)->with('person','organization')->orderBy('cod_escola')->get();
        $school = null; $records = []; $checks = []; $audit = [];
        if (!empty($data['school'])) {
            $school = $this->scope->query($user)->with('person','organization','inep','institution')->whereKey($data['school'])->firstOrFail();
            $id = $school->getKey();
            $cutoff = $school->institution?->educacenso_date;
            $inep = (string) ($school->inep?->number ?? '');
            $checks = [
                ['Código INEP da escola',preg_match('/^\d{8}$/D',$inep)===1,'Conferir o identificador no cadastro escolar.'],
                ['Data de referência cadastrada para o ano',$cutoff && (int)$cutoff->format('Y')===$year,'Data cadastrada: '.($cutoff?->format('d/m/Y') ?? 'não definida').'. Conferir com o calendário oficial do INEP.'],
                ['Ano letivo cadastrado',$school->academicYears()->where('ano',$year)->where('ativo',1)->exists(),'Conferir o calendário da escola.'],
            ];
            $classIds=$repository->getBuilderForRecord20($year,$id)->whereNotNull('codTurma')->select('codTurma');
            foreach (['Docentes'=> $repository->getBuilderForRecord50($year,$id),'Alunos / vínculos'=>$repository->getBuilderForRecord60($year,$id)] as $label=>$builder) {
                $missing=(clone $builder)->where(fn($q)=>$q->whereNull('codigoTurma')->orWhereNotIn('codigoTurma',clone $classIds))->count();
                $audit[]=[$label.' sem turma correspondente no registro 20',$missing];
            }
            $records = [
                ['20','Turmas',$repository->getBuilderForRecord20($year,$id)->count(),'Consulta por ano'],
                ['40','Gestores',$repository->getBuilderForRecord40($id)->count(),'Consulta nativa sem filtro de ano'],
                ['50','Docentes',$repository->getBuilderForRecord50($year,$id)->count(),'Consulta por ano'],
                ['60','Alunos / vínculos',$repository->getBuilderForRecord60($year,$id)->count(),'Consulta por ano'],
            ];
        }
        if (($data['format']??null)==='csv') {
            abort_unless($school,422,'Selecione uma escola para exportar a conferência.');
            return response()->streamDownload(function() use($checks,$records,$audit,$year,$id) {
                $out=fopen('php://output','w');
                fwrite($out,"\xEF\xBB\xBF");
                fputcsv($out,['Ano','Código da escola','Categoria','Item','Resultado'],';','"','');
                foreach ($checks as [$label,$ok,$note]) fputcsv($out,[$year,$id,'Cadastro',$label,$ok?'Identificado':'Conferir'],';','"','');
                foreach ($records as [$number,$label,$count,$note]) fputcsv($out,[$year,$id,'Registro '.$number,$label,$count],';','"','');
                foreach ($audit as [$label,$count]) fputcsv($out,[$year,$id,'Vínculos',$label,$count],';','"','');
                fclose($out);
            },'siged-educacenso-conferencia-'.$year.'-'.$id.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
        }
        $menu = Menu::user($user);
        $available = $this->authorizedLinks($user,$menu);
        $canExport = isset($available['/intranet/educar_exportacao_educacenso.php']) && $user->can('modify',846);
        return response()->view('siged.office-census',compact('user','menu','year','schools','school','records','checks','canExport','audit'))->header('Cache-Control','private, no-store');
    }
}
