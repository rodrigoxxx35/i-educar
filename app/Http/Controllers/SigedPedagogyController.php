<?php

namespace App\Http\Controllers;

use App\Menu;
use App\User;
use App\Models\LegacySchoolClass;
use App\Models\LegacySchoolAcademicYear;
use App\Models\LegacySchoolYearLock;
use App\Models\RegistrationStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SigedPedagogyController extends SigedAttendanceController
{
    private function bnccCodes(): array
    {
        return json_decode(file_get_contents(resource_path('data/siged-bncc-codes.json')), true, 512, JSON_THROW_ON_ERROR)['codes'];
    }

    private function selection(Request $request, bool $write = false): array
    {
        $data = $request->validate([
            'date' => ($write ? 'required' : 'nullable') . '|date_format:Y-m-d',
            'class_id' => ($write ? 'required' : 'nullable') . '|integer|min:1|max:2147483647',
            'discipline_id' => ($write ? 'required' : 'nullable') . '|integer|min:1|max:2147483647',
            'lesson' => ($write ? 'required' : 'nullable') . '|integer|min:1|max:20',
            'student' => 'nullable|integer|min:1|max:2147483647',
            'annual' => 'nullable|in:1',
        ]);
        $today = now('America/Bahia')->toDateString();
        $data['date'] = $data['date'] ?? $today;
        $data['lesson'] = (int) ($data['lesson'] ?? 1);
        if (substr($data['date'],0,4) !== substr($today,0,4)) {
            throw ValidationException::withMessages(['date'=>'Selecione uma data do ano letivo corrente.']);
        }
        return $data;
    }

    private function canPlan(User $user, LegacySchoolClass $class, string $date): bool
    {
        if (!Gate::forUser($user)->allows('modify', 642)) return false;
        if (!LegacySchoolAcademicYear::query()->whereSchool($class->school_id)->whereYearEq($class->ano)->active()->inProgress()->exists()) return false;
        if (!$this->stageForDate($class, $date)) return false;
        if (!in_array(CarbonImmutable::parse($date)->dayOfWeek + 1, array_map('intval', $class->dias_semana ?? []), true)) return false;
        $today = now('America/Bahia')->toDateString();
        $lock = LegacySchoolYearLock::query()->whereInstitution($class->school->ref_cod_instituicao)->whereYear($class->ano)->first();
        return !$lock || ($today >= substr((string) $lock->data_inicio,0,10) && $today <= substr((string) $lock->data_fim,0,10));
    }

    private function planQuery(array $data)
    {
        return DB::table('siged_lesson_plans')->where('class_id',$data['class_id'])
            ->where('discipline_id',$data['discipline_id'])->where('lesson_date',$data['date'])
            ->where('lesson_number',$data['lesson']);
    }

    private function token($plan): string
    {
        return hash('sha256', json_encode($plan, JSON_THROW_ON_ERROR));
    }

    // Leitura de notas/médias efetivamente gravadas. Não recalcula nem substitui
    // as fórmulas oficiais, conceitos, recuperação ou situação da matrícula.
    private function evaluationRows(User $user, LegacySchoolClass $class, array $data, $roster): array
    {
        $stage = $this->stageForDate($class,$data['date']);
        if (!$stage || $roster->isEmpty()) return [];
        $number = (string) $stage->sequencial;
        $ids = $roster->pluck('ref_cod_matricula');
        $scores = DB::table('modules.nota_aluno')->whereIn('matricula_id',$ids)->get()->groupBy('matricula_id');
        $scoreIds = $scores->flatten(1)->pluck('id');
        $notes = DB::table('modules.nota_componente_curricular')->whereIn('nota_aluno_id',$scoreIds)
            ->where('componente_curricular_id',$data['discipline_id'])->whereIn('etapa',[$number,'Rc'])->get()->groupBy('nota_aluno_id');
        $averages = DB::table('modules.nota_componente_curricular_media')->whereIn('nota_aluno_id',$scoreIds)
            ->where('componente_curricular_id',$data['discipline_id'])->where('etapa',$number)->get()->groupBy('nota_aluno_id');
        $generalNotes = DB::table('modules.nota_geral')->whereIn('nota_aluno_id',$scoreIds)->where('etapa',$number)->get()->groupBy('nota_aluno_id');
        $generalAverages = DB::table('modules.media_geral')->whereIn('nota_aluno_id',$scoreIds)->where('etapa',$number)->get()->groupBy('nota_aluno_id');
        $reconciliation = collect($this->reconciliation($class,$data,$roster)['rows'] ?? [])->keyBy('id');
        $single = fn ($rows) => $rows && $rows->count() === 1 ? $rows->first() : null;
        return $roster->map(function ($entry) use ($user,$scores,$notes,$averages,$generalNotes,$generalAverages,$number,$single,$reconciliation) {
            $registration = $entry->registration;
            $score = $single($scores->get($registration->getKey()));
            $note = $score ? $single($notes->get($score->id,collect())->where('etapa',$number)) : null;
            $exam = $score ? $single($notes->get($score->id,collect())->where('etapa','Rc')) : null;
            $average = $score ? $single($averages->get($score->id)) : null;
            $general = false;
            // Não exibir nota geral da matrícula para um docente vinculado
            // somente a um componente.
            if (!$this->assignedOnly($user) && $score && !$note && !$average) {
                try {
                    $general = $registration->getEvaluationRule()->isGeneralScore();
                } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {}
                if ($general) {
                    $note = $single($generalNotes->get($score->id));
                    $average = $single($generalAverages->get($score->id));
                }
            }
            $frequency = $reconciliation->get($registration->getKey(),[]);
            return [
                'id'=>(int) $registration->getKey(),
                'name'=>$registration->student->person?->nome ?? 'Estudante',
                'dependency'=>(bool) $registration->dependencia,
                'note'=>$note->nota_arredondada ?? $note->nota ?? null,
                'original'=>$note->nota_original ?? null,
                'recovery'=>$note->nota_recuperacao ?? $note->nota_recuperacao_especifica ?? null,
                'exam'=>$exam->nota_arredondada ?? $exam->nota ?? null,
                'average'=>$average->media_arredondada ?? $average->media ?? null,
                'general'=>$general,
                'absences'=>$frequency['official'] ?? null,
                'absence_type'=>$frequency['type'] ?? null,
                'daily_absences'=>$frequency['absent'] ?? 0,
                'justified'=>$frequency['justified'] ?? 0,
            ];
        })->values()->all();
    }

    public function workspace(Request $request)
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('view',642),403);
        $mode = $request->routeIs('siged.planning') ? 'planning' : ($request->routeIs('siged.report') ? 'report' : 'evaluations');
        $data = $this->selection($request);
        $today = now('America/Bahia')->toDateString();
        if ($mode !== 'planning' && $data['date'] > $today) {
            throw ValidationException::withMessages(['date'=>'Não há avaliações futuras para consultar.']);
        }
        $classes = $this->classes($user,$data['date'])->with('school.person','school.organization')->orderByName()->get();
        $class = null; $discipline = null; $stage = null; $disciplines = collect(); $rows = []; $plan = null; $plans = collect(); $canPlan = false; $revision = '';
        if (!empty($data['class_id'])) {
            $class = $classes->first(fn ($item) => (int) $item->getKey() === (int) $data['class_id']);
            abort_unless($class,404);
            $disciplines = $this->disciplines($user,$class,$data['date']);
            $stage = $this->stageForDate($class,$data['date']);
            if (!empty($data['discipline_id'])) {
                $discipline = $disciplines->first(fn ($item) => (int) $item->getKey() === (int) $data['discipline_id']);
                abort_unless($discipline,404);
                if ($mode === 'planning') {
                    $plan = $this->planQuery($data)->first();
                    $revision = $this->token($plan);
                    $canPlan = $this->canPlan($user,$class,$data['date']);
                    $plans = DB::table('siged_lesson_plans')->where('class_id',$class->getKey())
                        ->where('discipline_id',$discipline->getKey())->where('lesson_date',$data['date'])->orderBy('lesson_number')->get();
                } else {
                    $roster = $this->roster($class,$data['date'],(int) $discipline->getKey(),true);
                    $rows = $this->evaluationRows($user,$class,$data,$roster);
                    if (!empty($data['student'])) {
                        $rows = array_values(array_filter($rows,fn ($row) => $row['id'] === (int) $data['student']));
                        abort_if(!$rows,404);
                    }
                }
            }
        }
        $annualRows = [];
        $annualStatus = null;
        $bnccCatalog = $mode === 'planning' ? $this->bnccCodes() : [];
        // Boletim anual de consulta: cada etapa e componente tem seu próprio
        // controle de vínculo. Nunca amplia a seleção autorizada.
        if ($mode === 'report' && $class && $discipline && !empty($data['student']) && !empty($data['annual'])) {
            $studentId = (int) $data['student'];
            $registration = $class->enrollments()->where('ativo',1)->where('ref_cod_matricula',$studentId)->with('registration')->firstOrFail()->registration;
            $annualStatus = (new RegistrationStatus)->getDescriptiveValues()[(int) $registration->aprovado] ?? 'Não identificada';
            $allowedNow = $disciplines->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($class->stages()->orderBy('sequencial')->get() as $period) {
                $date = min($period->data_fim->toDateString(), $data['date']);
                if ($date < $period->data_inicio->toDateString()) continue;
                if (!$this->classes($user,$date)->whereKey($class->getKey())->exists()) continue;
                foreach ($this->disciplines($user,$class,$date) as $subject) {
                    if (!in_array((int) $subject->getKey(),$allowedNow,true)) continue;
                    $query = array_replace($data,['date'=>$date,'discipline_id'=>(int) $subject->getKey()]);
                    $eligible = $this->roster($class,$date,(int) $subject->getKey(),true)->filter(fn ($entry) => (int) $entry->ref_cod_matricula === $studentId)->values();
                    foreach ($this->evaluationRows($user,$class,$query,$eligible) as $row) {
                        $annualRows[] = $row + ['stage'=>(int) $period->sequencial,'discipline'=>$subject->nome];
                    }
                }
            }
        }
        $menu = Menu::user($user);
        return response()->view('siged.pedagogy',compact('user','menu','mode','data','today','classes','class','discipline','disciplines','stage','rows','plan','plans','canPlan','revision','annualRows','annualStatus','bnccCatalog'))->header('Cache-Control','private, no-store');
    }

    public function savePlan(Request $request)
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('view',642) && Gate::forUser($user)->allows('modify',642),403);
        $data = $this->selection($request,true);
        $values = $request->validate([
            'title'=>'required|string|max:200','bncc_codes'=>'nullable|string|max:1000',
            'objectives'=>'required|string|max:5000','content'=>'required|string|max:10000',
            'methodology'=>'nullable|string|max:5000','resources'=>'nullable|string|max:5000',
            'assessment'=>'nullable|string|max:5000','status'=>'required|in:draft,planned,completed',
            'revision'=>'required|string|size:64',
        ]);
        if ($values['status'] === 'completed' && $data['date'] > now('America/Bahia')->toDateString()) {
            throw ValidationException::withMessages(['status'=>'Uma aula futura não pode ser marcada como realizada.']);
        }
        $codes = preg_split('/[\s,;]+/',mb_strtoupper(trim($values['bncc_codes'] ?? '')), -1,PREG_SPLIT_NO_EMPTY);
        $catalog = $this->bnccCodes();
        foreach ($codes as $code) {
            if (!in_array($code, $catalog, true)) {
                throw ValidationException::withMessages(['bncc_codes'=>'Código não localizado na BNCC nacional: '.$code.'. Confira a referência do MEC.']);
            }
        }
        $values['bncc_codes'] = implode(', ',array_unique($codes));
        DB::transaction(function () use ($data,$values,$user) {
            $class = $this->classes($user,$data['date'])->whereKey($data['class_id'])->lockForUpdate()->firstOrFail();
            abort_unless($this->disciplines($user,$class,$data['date'])->contains(fn ($d) => (int) $d->getKey() === (int) $data['discipline_id']),404);
            abort_unless($this->canPlan($user,$class,$data['date']),403);
            $existing = $this->planQuery($data)->first();
            if (!hash_equals($this->token($existing),$values['revision'])) {
                throw ValidationException::withMessages(['title'=>'O planejamento foi alterado. Reabra a aula antes de salvar.']);
            }
            unset($values['revision']);
            $values += ['updated_by'=>$user->getKey(),'updated_at'=>now()];
            if ($existing) {
                $this->planQuery($data)->update($values);
            } else {
                DB::table('siged_lesson_plans')->insert($values + ['class_id'=>$data['class_id'],'discipline_id'=>$data['discipline_id'],'lesson_date'=>$data['date'],'lesson_number'=>$data['lesson'],'created_by'=>$user->getKey(),'created_at'=>now()]);
            }
        },3);
        return redirect()->route('siged.planning',collect($data)->only(['date','class_id','discipline_id','lesson'])->all())->with('pedagogy_saved','Planejamento salvo.');
    }
}
