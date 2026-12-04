<?php

namespace App\Console\Commands;

use App\Models\LegacyPerson;
use App\Models\LegacyOrganization;
use App\Models\LegacyIndividual;
use App\Models\LegacySchool;
use App\Models\LegacySchoolClass;
use App\Models\LegacyRegistration;
use App\Models\LegacyStudent;
use App\Models\LegacyEvaluationRule;
use App\Models\LegacyRoundingTable;
use App\Models\LegacyAverageFormula;
use App\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SigedDemoBonito extends Command
{
    protected $signature='siged:demo-bonito {--confirm-demo : Confirma uso exclusivo para demonstração}';
    protected $description='Carrega escolas públicas de Bonito (Censo 2025) e registros inequivocamente fictícios para testes';

    private function id(string $table,string $key,array $where): int
    {
        $id=DB::table($table)->where($where)->value($key);
        if (!$id) throw new \RuntimeException('Referência obrigatória ausente: '.$table.' '.json_encode($where));
        return (int)$id;
    }

    private function insert(string $table,string $key,array $values): int
    {
        return (int)DB::table($table)->insertGetId($values,$key);
    }

    public function handle(): int
    {
        if (!$this->option('confirm-demo')) { $this->error('Confirme explicitamente o ambiente de teste.'); return self::FAILURE; }
        $dataset=json_decode(file_get_contents(resource_path('data/siged-bonito-escolas.json')),true,512,JSON_THROW_ON_ERROR);
        $result=DB::transaction(function() use($dataset) {
            DB::statement('SELECT pg_advisory_xact_lock(2904050)');
            DB::statement('CREATE TABLE IF NOT EXISTS public.siged_demo_loads (id integer PRIMARY KEY, loaded_at timestamp NOT NULL, summary jsonb NOT NULL)');
            if ($existing=DB::table('siged_demo_loads')->where('id',1)->first()) return json_decode($existing->summary,true);
            $admin=User::query()->whereHas('employee',fn($q)=>$q->where('matricula','admin'))->with('type','employee')->firstOrFail();
            if (!$admin->isAdmin() || !$admin->isActive()) throw new \RuntimeException('Administrador ativo obrigatório.');
            $uid=(int)$admin->getKey();
            $institution=DB::table('pmieducar.instituicao')->where('ativo',1)->lockForUpdate()->get();
            if ($institution->count()!==1) throw new \RuntimeException('A carga exige uma única instituição ativa.');
            $inst=(int)$institution->first()->cod_instituicao;
            // Never contaminate a database that already holds real pupils.
            if (DB::table('pmieducar.aluno')->exists() || DB::table('pmieducar.matricula')->exists())
                throw new \RuntimeException('Já existem alunos ou matrículas. Carga de demonstração cancelada sem alterar dados.');
            $city=$this->id('cities','id',['ibge_code'=>2904050]);
            if (DB::table('pmieducar.escola')->exists() && strcasecmp(trim((string)$institution->first()->cidade),'Bonito')!==0)
                throw new \RuntimeException('Instituição possui escolas e não está identificada como Bonito.');
            DB::table('pmieducar.instituicao')->where('cod_instituicao',$inst)->update([
                'nm_instituicao'=>'Secretaria Municipal de Educação de Bonito','cidade'=>'Bonito','ref_sigla_uf'=>'BA',
            ]);
            $year=(int)now('America/Bahia')->year;
            $now=now(); $common=['ref_usuario_cad'=>$uid,'data_cadastro'=>$now,'ativo'=>1];
            $years='{'.$year.'}';
            $regime=$this->id('pmieducar.tipo_regime','cod_tipo_regime',['nm_tipo'=>'Seriado','ativo'=>1]);
            $level=$this->id('pmieducar.nivel_ensino','cod_nivel_ensino',['nm_nivel'=>'Ano','ativo'=>1]);
            $classType=$this->id('pmieducar.turma_tipo','cod_turma_tipo',['sgl_tipo'=>'REG','ativo'=>1]);
            $module=$this->id('pmieducar.modulo','cod_modulo',['num_etapas'=>3,'ativo'=>1]);
            $period=DB::table('pmieducar.turma_turno')->where('nome','Matutino')->value('id')
                ?? $this->insert('pmieducar.turma_turno','id',['nome'=>'Matutino','ativo'=>1]);
            $civil=DB::table('cadastro.estado_civil')->whereRaw('lower(descricao)=?', ['solteiro'])->value('ideciv');
            if (!$civil) {
                DB::statement('LOCK TABLE cadastro.estado_civil IN SHARE ROW EXCLUSIVE MODE');
                $civil=(int)DB::table('cadastro.estado_civil')->max('ideciv')+1;
                DB::table('cadastro.estado_civil')->insert(['ideciv'=>$civil,'descricao'=>'Solteiro']);
            }
            $formula=LegacyAverageFormula::forceCreate(['instituicao_id'=>$inst,'nome'=>'DEMO - média aritmética','formula_media'=>'Se / Et'])->getKey();
            $round=LegacyRoundingTable::forceCreate(['instituicao_id'=>$inst,'nome'=>'DEMO - numérica','tipo_nota'=>\RegraAvaliacao_Model_Nota_TipoValor::NUMERICA])->getKey();
            $concept=LegacyRoundingTable::forceCreate(['instituicao_id'=>$inst,'nome'=>'DEMO - conceitual','tipo_nota'=>\RegraAvaliacao_Model_Nota_TipoValor::CONCEITUAL])->getKey();
            $rule=LegacyEvaluationRule::forceCreate(['instituicao_id'=>$inst,'nome'=>'DEMO - avaliação numérica','formula_media_id'=>$formula,
                'tipo_nota'=>\RegraAvaliacao_Model_Nota_TipoValor::NUMERICA,'tipo_progressao'=>\RegraAvaliacao_Model_TipoProgressao::NAO_CONTINUADA_MEDIA_PRESENCA,
                'tipo_presenca'=>\RegraAvaliacao_Model_TipoPresenca::POR_COMPONENTE,'media'=>6,'porcentagem_presenca'=>75,
                'nota_maxima_geral'=>10,'nota_minima_geral'=>0,'tabela_arredondamento_id'=>$round,'tabela_arredondamento_id_conceitual'=>$concept])->getKey();
            $curricula=[];
            foreach(['fundamental'=>['Ensino Fundamental','EF',6,11],'infantil'=>['Educação Infantil','EI',1,5],'eja'=>['EJA','EJA',1,25]] as $type=>[$name,$abbr,$stage,$age]){
                $teaching=$this->id('pmieducar.tipo_ensino','cod_tipo_ensino',['nm_tipo'=>$name,'ativo'=>1]);
                $course=$this->insert('pmieducar.curso','cod_curso',$common+['ref_cod_tipo_regime'=>$regime,'ref_cod_nivel_ensino'=>$level,'ref_cod_tipo_ensino'=>$teaching,
                    'nm_curso'=>$name.' (DEMO)','descricao'=>'Curso simulado','sgl_curso'=>$abbr.'D','qtd_etapas'=>$type==='fundamental'?9:2,'carga_horaria'=>800,
                    'ref_cod_instituicao'=>$inst,'hora_falta'=>0.75,'modalidade_curso'=>$type==='eja'?\iEducar\Modules\Educacenso\Model\ModalidadeCurso::EJA:\iEducar\Modules\Educacenso\Model\ModalidadeCurso::ENSINO_REGULAR]);
                $grades=$type==='fundamental'?[1,2,3,4,5,6,7,8,9]:($type==='infantil'?[1,2]:[1,2]);
                $area=$this->insert('modules.area_conhecimento','id',['instituicao_id'=>$inst,'nome'=>$name.' (DEMO)']);
                $subjects=$type==='infantil'?['Experiências e aprendizagem'=>'EXP']:['Língua Portuguesa'=>'POR','Matemática'=>'MAT','Ciências'=>'CIE','História'=>'HIS','Geografia'=>'GEO','Arte'=>'ART','Educação Física'=>'EDF'];
                $disciplines=[];
                foreach($subjects as $label=>$short) $disciplines[]=$this->insert('modules.componente_curricular','id',['instituicao_id'=>$inst,'area_conhecimento_id'=>$area,'nome'=>$label,'abreviatura'=>$short,'tipo_base'=>0,'codigo_educacenso'=>99]);
                foreach($grades as $g){
                    $label=$type==='fundamental'?$g.'º ano':($type==='infantil'?'Pré '.$g:'Segmento '.$g);
                    $a=$type==='fundamental'?5+$g:($type==='infantil'?3+$g:25);
                    $grade=$this->insert('pmieducar.serie','cod_serie',$common+['nm_serie'=>$label,'descricao'=>$label,'ref_cod_curso'=>$course,'etapa_curso'=>$g,
                        'carga_horaria'=>800,'idade_inicial'=>$a,'idade_final'=>$a+1,'concluinte'=>$g===max($grades)?2:1,'importar_serie_pre_matricula'=>false,'dias_letivos'=>200]);
                    DB::table('modules.regra_avaliacao_serie_ano')->insert(['serie_id'=>$grade,'regra_avaliacao_id'=>$rule,'regra_avaliacao_diferenciada_id'=>$rule,'ano_letivo'=>$year]);
                    foreach($disciplines as $disc) DB::table('modules.componente_curricular_ano_escolar')->insert(['componente_curricular_id'=>$disc,'ano_escolar_id'=>$grade,'carga_horaria'=>100,'tipo_nota'=>\ComponenteSerie_Model_TipoNota::NUMERICA,'anos_letivos'=>$years,'hora_falta'=>0.75]);
                    $curricula[$type][$g]=compact('course','grade','disciplines','a','label');
                }
            }
            $dates=[[$year.'-02-02',$year.'-05-15',70],[$year.'-05-18',$year.'-08-28',60],[$year.'-08-31',$year.'-12-18',70]];
            $summary=['schools'=>0,'classes'=>0,'students'=>0,'registrations'=>0,'year'=>$year,'source_year'=>2025];
            foreach($dataset['escolas'] as $row){
                $code=(string)$row['inep']; $name=$row['nome'];
                $school=DB::table('modules.educacenso_cod_escola')->where('cod_escola_inep',$code)->value('cod_escola');
                if (!$school){
                    $existing=DB::table('pmieducar.escola as e')->join('cadastro.pessoa as p','p.idpes','=','e.ref_idpes')->whereRaw('upper(p.nome)=upper(?)',[$name])->first();
                    if ($existing) throw new \RuntimeException('Escola existente sem correspondência INEP; conferir antes de importar: '.$name);
                    $person=LegacyPerson::forceCreate(['nome'=>$name,'tipo'=>'J','situacao'=>'A'])->getKey();
                    LegacyOrganization::forceCreate(['idpes'=>$person,'fantasia'=>$name,'origem_gravacao'=>'M','idpes_cad'=>$uid,'operacao'=>'I']);
                    $school=LegacySchool::forceCreate($common+['ref_cod_instituicao'=>$inst,'ref_idpes'=>$person,'sigla'=>'E'.substr($code,-5),
                        'situacao_funcionamento'=>\iEducar\Modules\Educacenso\Model\SituacaoFuncionamento::EM_ATIVIDADE,
                        'dependencia_administrativa'=>\iEducar\Modules\Educacenso\Model\DependenciaAdministrativaEscola::MUNICIPAL,
                        'zona_localizacao'=>$row['zona']])->getKey();
                    DB::table('modules.educacenso_cod_escola')->insert(['cod_escola'=>$school,'cod_escola_inep'=>$code]);
                } else {
                    if (!DB::table('pmieducar.escola')->where('cod_escola',$school)->where('ref_cod_instituicao',$inst)->where('ativo',1)->exists())
                        throw new \RuntimeException('Código INEP vinculado a escola fora da instituição ativa.');
                    if (DB::table('pmieducar.turma')->where('ref_ref_cod_escola',$school)->exists()) throw new \RuntimeException('Escola já possui turmas; carga cancelada para preservar dados.');
                }
                $summary['schools']++;
                $calendar=DB::table('pmieducar.escola_ano_letivo')->where('ref_cod_escola',$school)->where('ano',$year)->value('id');
                if (!$calendar) {
                    $calendar=$this->insert('pmieducar.escola_ano_letivo','id',['ref_cod_escola'=>$school,'ano'=>$year,'ref_usuario_cad'=>$uid,'andamento'=>1,'ativo'=>1]);
                    foreach($dates as $i=>[$from,$to,$days]) DB::table('pmieducar.ano_letivo_modulo')->insert(['escola_ano_letivo_id'=>$calendar,'ref_ano'=>$year,'ref_ref_cod_escola'=>$school,'sequencial'=>$i+1,'ref_cod_modulo'=>$module,'data_inicio'=>$from,'data_fim'=>$to,'dias_letivos'=>$days]);
                }
                $type=$row['simulacao']; $sets=$type==='infantil'?[[ $type,2]]:[[$type,1],[$type,6]];
                if ($code==='29403650') $sets[]=['eja',2];
                foreach($sets as [$t,$g]){
                    ['course'=>$course,'grade'=>$grade,'disciplines'=>$disciplines,'a'=>$age,'label'=>$label]=$curricula[$t][$g];
                    if (!DB::table('pmieducar.escola_curso')->where('ref_cod_escola',$school)->where('ref_cod_curso',$course)->exists())
                        DB::table('pmieducar.escola_curso')->insert($common+['ref_cod_escola'=>$school,'ref_cod_curso'=>$course,'anos_letivos'=>$years]);
                    DB::table('pmieducar.escola_serie')->insert($common+['ref_cod_escola'=>$school,'ref_cod_serie'=>$grade,'anos_letivos'=>$years]);
                    foreach($disciplines as $disc) DB::table('pmieducar.escola_serie_disciplina')->insert(['ref_ref_cod_escola'=>$school,'ref_ref_cod_serie'=>$grade,'ref_cod_disciplina'=>$disc,'ativo'=>1,'anos_letivos'=>$years]);
                    $class=LegacySchoolClass::forceCreate($common+['ref_ref_cod_escola'=>$school,'ref_ref_cod_serie'=>$grade,'ref_cod_curso'=>$course,'ref_cod_instituicao'=>$inst,
                        'nm_turma'=>'DEMO '.$label.' A','sgl_turma'=>'D'.$g.'A','max_aluno'=>30,'turma_turno_id'=>$period,'ref_cod_turma_tipo'=>$classType,'dias_semana'=>[2,3,4,5,6],
                        'multiseriada'=>false,'ano'=>$year,'visivel'=>true,'hora_inicial'=>'07:30','hora_final'=>'11:30','nao_informar_educacenso'=>true])->getKey();
                    foreach($dates as $i=>[$from,$to,$days]) DB::table('pmieducar.turma_modulo')->insert(['ref_cod_turma'=>$class,'ref_cod_modulo'=>$module,'sequencial'=>$i+1,'data_inicio'=>$from,'data_fim'=>$to,'dias_letivos'=>$days]);
                    $summary['classes']++;
                    for($i=1;$i<=10;$i++){
                        $n=$summary['students']+1;
                        $first=['Ana','Bruno','Carla','Daniel','Elisa','Felipe','Gabriela','Henrique','Isabela','João'][$i-1];
                        $person=LegacyPerson::forceCreate(['nome'=>sprintf('%s Teste SIGED %04d - FICTÍCIO',$first,$n),'tipo'=>'F','situacao'=>'A'])->getKey();
                        LegacyIndividual::forceCreate(['idpes'=>$person,'data_nasc'=>sprintf('%04d-03-%02d',$year-$age,$i),'sexo'=>$i%2?'F':'M','ideciv'=>$civil,
                            'pais_residencia'=>76,'idmun_nascimento'=>$city,'zona_localizacao_censo'=>$row['zona']]);
                        $student=LegacyStudent::forceCreate($common+['ref_idpes'=>$person,'tipo_responsavel'=>'a','tipo_transporte'=>0])->getKey();
                        $reg=LegacyRegistration::forceCreate($common+['ref_cod_aluno'=>$student,'ref_ref_cod_serie'=>$grade,'ref_ref_cod_escola'=>$school,
                            'ref_cod_curso'=>$course,'ano'=>$year,'aprovado'=>\App_Model_MatriculaSituacao::EM_ANDAMENTO,'ultima_matricula'=>1,'dependencia'=>false,'data_matricula'=>$dates[0][0],
                            'observacao'=>'CADASTRO FICTÍCIO - ambiente de demonstração'])->getKey();
                        DB::table('pmieducar.matricula_turma')->insert(['ref_cod_matricula'=>$reg,'ref_cod_turma'=>$class,'sequencial'=>1,'ref_usuario_cad'=>$uid,
                            'turno_id'=>$period,'data_enturmacao'=>$dates[0][0],'ativo'=>1]);
                        $summary['students']++;$summary['registrations']++;
                    }
                }
            }
            DB::table('siged_demo_loads')->insert(['id'=>1,'loaded_at'=>$now,'summary'=>json_encode($summary,JSON_THROW_ON_ERROR)]);
            return $summary;
        });
        $this->info('SIGED DEMO: '.json_encode($result,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR));
        return self::SUCCESS;
    }
}
