<?php
// SIGED — frequência diária e conferência dos totais oficiais.
namespace App\Http\Controllers;

use App\Menu;
use App\User;
use App\Process;
use App\Models\LegacySchoolClass;
use App\Models\LegacySchoolYearLock;
use App\Models\LegacySchoolAcademicYear;
use App\Models\RegistrationStatus;
use App\Services\ReleasePeriodService;
use App\Services\DiarioControllerService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class SigedAttendanceController extends Controller
{
    private const PROCESS = 642;

    protected function assignedOnly(User $user): bool
    {
        // Acesso escolar restrito aos vínculos explícitos turma/componente.
        // Para gestores institucionais, mantém a restrição se forem apenas professores.
        return !$user->isAdmin() && (!$user->isInstitutional() ||
            \Portabilis_Business_Professor::isOnlyProfessor((int) $user->ref_cod_instituicao, (int) $user->getKey()));
    }

    protected function classes(User $user, string $date)
    {
        $year = (int) substr($date, 0, 4);
        $query = LegacySchoolClass::query()->active()->visible()->whereYearEq($year)
            ->whereHas('school', fn ($q) => $q->where('ativo', 1));
        if (!$user->isAdmin()) {
            if ($user->isInstitutional() && (int) $user->ref_cod_instituicao > 0) {
                $query->whereHas('school', fn ($q) => $q->where('ref_cod_instituicao', $user->ref_cod_instituicao));
            } elseif ($user->isSchooling()) {
                $query->whereIn('ref_ref_cod_escola', $user->schools()->pluck('pmieducar.escola.cod_escola'));
            } else {
                return $query->whereRaw('1 = 0');
            }
        }
        if ($this->assignedOnly($user)) {
            $query->whereHas('schoolClassTeachers', fn ($q) => $this->assignment($q, $user, $date));
        }
        return $query;
    }

    private function assignment($query, User $user, string $date)
    {
        return $query->where('servidor_id', $user->getKey())->where('ano', (int) substr($date, 0, 4))
            ->where(fn ($q) => $q->whereNull('data_inicial')->orWhereDate('data_inicial', '<=', $date))
            ->where(fn ($q) => $q->whereNull('data_fim')->orWhereDate('data_fim', '>=', $date));
    }

    protected function disciplines(User $user, LegacySchoolClass $class, string $date)
    {
        // Usa os componentes válidos para a turma; não concede acesso aos demais.
        $disciplines = $class->getDisciplines()->filter()->reject(fn ($d) => (int) $d->getKey() === (int) $class->ref_cod_disciplina_dispensada)->unique(fn ($d) => $d->getKey());
        if ($this->assignedOnly($user)) {
            $ids = $this->assignment($class->schoolClassTeachers(), $user, $date)
                ->with('disciplines')->get()->flatMap(fn ($link) => $link->disciplines->modelKeys())->unique();
            $disciplines = $disciplines->filter(fn ($d) => $ids->contains($d->getKey()));
        }
        return $disciplines->sortBy('nome')->values();
    }

    protected function stageForDate(LegacySchoolClass $class, string $date)
    {
        return $class->stages()->whereDate('data_inicio', '<=', $date)
            ->whereDate('data_fim', '>=', $date)->orderBy('sequencial')->first();
    }

    protected function roster(LegacySchoolClass $class, string $date, int $discipline, bool $readOnly = false)
    {
        $stage = $this->stageForDate($class, $date);
        if (!$stage) {
            return collect();
        }
        $service = app(DiarioControllerService::class);
        // O mesmo resolvedor do diário verifica série, turma, dependência e dispensa
        // da etapa. Mantém separadas matrículas regulares e de dependência.
        return $class->enrollments()->where('ativo', 1)->whereDate('data_enturmacao', '<=', $date)
            ->whereHas('registration', function ($q) use ($class, $date, $readOnly) {
                $q->where('ativo', 1)->where('ano', $class->ano)
                    ->whereIn('aprovado', $readOnly ? [RegistrationStatus::ONGOING, RegistrationStatus::APPROVED, RegistrationStatus::REPROVED, RegistrationStatus::IN_EXAM, RegistrationStatus::APPROVED_PAST_EXAM, RegistrationStatus::APPROVED_WITHOUT_EXAM, RegistrationStatus::APPROVED_WITH_DEPENDENCY, RegistrationStatus::APPROVED_BY_BOARD, RegistrationStatus::REPROVED_BY_ABSENCE] : [RegistrationStatus::ONGOING])
                    ->where('ref_ref_cod_escola', $class->school_id)
                    ->where(fn ($q) => $q->whereNull('data_matricula')->orWhereDate('data_matricula', '<=', $date))
                    ->whereHas('student', fn ($q) => $q->where('ativo', 1));
            })->with('registration.student.person', 'registration.grade')->orderByDesc('sequencial')->get()
            ->unique('ref_cod_matricula')
            ->filter(fn ($entry) => $service->validateComponenteMatriculaEtapa(
                $discipline, (int) $entry->ref_cod_matricula, (int) $class->getKey(),
                (string) $stage->sequencial, (int) $class->stages()->count()
            ))
            ->sortBy(fn ($e) => $e->registration->student->person?->nome ?? '')->values();
    }

    /**
     * Consolidação para conferência, não importação cega: os lançamentos antigos
     * podem já incluir as mesmas aulas. Frequência geral não é soma de disciplinas.
     */
    protected function reconciliation(LegacySchoolClass $class, array $data, $roster): array
    {
        $stage = $this->stageForDate($class, $data['date']);
        if (!$stage || $roster->isEmpty()) {
            return [];
        }
        $from = $stage->data_inicio->toDateString();
        $to = min($stage->data_fim->toDateString(), now('America/Bahia')->toDateString());
        if (!empty($data['annual'])) $to = min($to, $data['date']);
        $totals = DB::table('siged_daily_attendance')
            ->where('class_id', $class->getKey())->where('discipline_id', $data['discipline_id'])
            ->whereBetween('lesson_date', [$from, $to])
            ->whereIn('enrollment_id', $roster->pluck('id'))
            ->selectRaw("enrollment_id, count(*) AS recorded, sum(CASE WHEN status = 'present' THEN 1 ELSE 0 END) AS present, sum(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) AS absent, sum(CASE WHEN status = 'justified' THEN 1 ELSE 0 END) AS justified")
            ->groupBy('enrollment_id')->get()->keyBy('enrollment_id');

        $officialRows = DB::table('modules.falta_aluno')->whereIn('matricula_id', $roster->pluck('ref_cod_matricula'))->get()->groupBy('matricula_id');
        $component = DB::table('modules.falta_componente_curricular')->whereIn('falta_aluno_id', $officialRows->flatten(1)->pluck('id'))
            ->where('componente_curricular_id', $data['discipline_id'])->where('etapa', (string) $stage->sequencial)->get()->groupBy('falta_aluno_id');
        $general = DB::table('modules.falta_geral')->whereIn('falta_aluno_id', $officialRows->flatten(1)->pluck('id'))
            ->where('etapa', (string) $stage->sequencial)->get()->groupBy('falta_aluno_id');

        $rows = $roster->map(function ($entry) use ($totals, $officialRows, $component, $general) {
            $registration = $entry->registration;
            $count = $totals->get($entry->getKey());
            $legacy = $officialRows->get($registration->getKey(), collect());
            $type = null;
            try {
                $type = (int) $registration->getEvaluationRule()->tipo_presenca;
            } catch (ModelNotFoundException) {
                // Regra ausente: não sugerir importação nem interpretar o total.
            }
            $official = null;
            if ($legacy->count() === 1 && (int) $legacy->first()->tipo_falta === $type) {
                $set = ($type === 2 ? $component : $general)->get($legacy->first()->id, collect());
                if ($set->count() === 1 && in_array($type, [1,2], true)) {
                    $official = (int) $set->first()->quantidade;
                }
            }
            return [
                'id' => $registration->getKey(),
                'name' => $registration->student->person?->nome ?? 'Estudante',
                'recorded' => (int) ($count->recorded ?? 0),
                'present' => (int) ($count->present ?? 0),
                'absent' => (int) ($count->absent ?? 0),
                'justified' => (int) ($count->justified ?? 0),
                'official' => $official,
                'type' => $type,
            ];
        })->all();

        return ['stage' => (int) $stage->sequencial, 'from' => $from, 'to' => $to, 'rows' => $rows];
    }

    private function canWrite(User $user, LegacySchoolClass $class, string $date): bool
    {
        if (!Gate::forUser($user)->allows('modify', self::PROCESS)) {
            return false;
        }
        if (!LegacySchoolAcademicYear::query()->whereSchool($class->school_id)->whereYearEq($class->ano)
            ->where('ativo', 1)->where('andamento', 1)->exists()) {
            return false;
        }
        $today = now('America/Bahia')->toDateString();
        $day = CarbonImmutable::parse($date, 'America/Bahia');
        if ($date > $today || !in_array($day->dayOfWeek + 1, array_map('intval', $class->dias_semana ?? []), true)) {
            return false;
        }
        $stage = $this->stageForDate($class, $date);
        if (!$stage) {
            return false;
        }
        $lock = LegacySchoolYearLock::query()->whereInstitution($class->school->ref_cod_instituicao)->whereYear($class->ano)->first();
        if ($lock && ($today < substr((string) $lock->data_inicio, 0, 10) || $today > substr((string) $lock->data_fim, 0, 10))) {
            return false;
        }
        if (Gate::forUser($user)->allows('modify', Process::POST_OUT_PERIOD)) {
            return true;
        }
        return app(ReleasePeriodService::class)->canPostNow($class->school_id, $class->getKey(), (int) $stage->sequencial, (int) $class->ano);
    }

    private function data(Request $request, bool $write = false): array
    {
        $rules = [
            'date' => 'nullable|date_format:Y-m-d',
            'class_id' => 'nullable|integer|min:1|max:2147483647',
            'discipline_id' => 'nullable|integer|min:1|max:2147483647',
            'lesson' => 'nullable|integer|min:1|max:20',
        ];
        if ($write) {
            foreach ($rules as $key => $rule) {
                $rules[$key] = str_replace('nullable', 'required', $rule);
            }
            $rules['attendance'] = 'required|array|min:1|max:1000';
            $rules['attendance.*'] = 'required|in:present,absent,justified';
            $rules['revision'] = 'required|string|size:64';
        }
        $data = $request->validate($rules);
        $today = now('America/Bahia')->toDateString();
        $data['date'] = $data['date'] ?? $today;
        if ($data['date'] > $today || substr($data['date'], 0, 4) !== substr($today, 0, 4)) {
            throw ValidationException::withMessages(['date' => 'Escolha uma data até hoje, no ano corrente.']);
        }
        $data['lesson'] = (int) ($data['lesson'] ?? 1);
        return $data;
    }

    private function records(LegacySchoolClass $class, array $data)
    {
        return DB::table('siged_daily_attendance')->where('class_id', $class->getKey())
            ->where('discipline_id', $data['discipline_id'])->where('lesson_date', $data['date'])->where('lesson_number', $data['lesson']);
    }

    private function revision($roster, $records): string
    {
        return hash('sha256', json_encode([
            $roster->pluck('id')->all(),
            $records->sortBy('enrollment_id')->map(fn ($r) => [$r->enrollment_id, $r->status, $r->updated_at])->values()->all(),
        ], JSON_THROW_ON_ERROR));
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('view', self::PROCESS), 403);
        $data = $this->data($request);
        $today = now('America/Bahia')->toDateString();
        $classes = $this->classes($user, $data['date'])->with('school.person', 'school.organization')->orderByName()->get();
        $class = null;
        $disciplines = collect();
        $roster = collect();
        $records = collect();
        $canWrite = false;
        $revision = '';
        $reconciliation = [];
        if (!empty($data['class_id'])) {
            $class = $classes->first(fn ($c) => (int) $c->getKey() === (int) $data['class_id']);
            abort_unless($class, 404);
            $disciplines = $this->disciplines($user, $class, $data['date']);
            if (!empty($data['discipline_id'])) {
                abort_unless($disciplines->contains(fn ($d) => (int) $d->getKey() === (int) $data['discipline_id']), 404);
                $roster = $this->roster($class, $data['date'], (int) $data['discipline_id']);
                $records = $this->records($class, $data)->get()->keyBy('enrollment_id');
                $canWrite = $this->canWrite($user, $class, $data['date']);
                $revision = $this->revision($roster, $records);
                $reconciliation = $this->reconciliation($class, $data, $roster);
            }
        }
        $menu = Menu::user($user);
        return response()->view('siged.attendance', compact('user', 'menu', 'data', 'classes', 'class', 'disciplines', 'roster', 'records', 'canWrite', 'revision', 'today', 'reconciliation'))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        abort_unless(Gate::forUser($user)->allows('view', self::PROCESS) && Gate::forUser($user)->allows('modify', self::PROCESS), 403);
        $data = $this->data($request, true);
        DB::transaction(function () use ($user, $data) {
            // Serializa gravações da mesma turma e verifica a versão da chamada.
            $class = $this->classes($user, $data['date'])->whereKey($data['class_id'])->lockForUpdate()->firstOrFail();
            abort_unless($this->disciplines($user, $class, $data['date'])->contains(fn ($d) => (int) $d->getKey() === (int) $data['discipline_id']), 404);
            abort_unless($this->canWrite($user, $class, $data['date']), 403);
            $roster = $this->roster($class, $data['date'], (int) $data['discipline_id']);
            $records = $this->records($class, $data)->get()->keyBy('enrollment_id');
            if (!hash_equals($this->revision($roster, $records), $data['revision'])) {
                throw ValidationException::withMessages(['attendance' => 'A chamada mudou. Reabra a turma e confira os dados antes de salvar.']);
            }
            $expected = $roster->pluck('id')->map(fn ($id) => (string) $id)->sort()->values()->all();
            $actual = collect(array_keys($data['attendance']))->map(fn ($id) => (string) $id)->sort()->values()->all();
            if (!$expected || $expected !== $actual) {
                throw ValidationException::withMessages(['attendance' => 'Marque todos os alunos da lista. Não são aceitos registros externos à turma.']);
            }
            foreach ($roster as $enrollment) {
                $id = $enrollment->getKey();
                $status = $data['attendance'][$id];
                if (isset($records[$id]) && $records[$id]->status === $status) {
                    continue;
                }
                $key = ['class_id' => $class->getKey(), 'discipline_id' => (int) $data['discipline_id'],
                    'lesson_date' => $data['date'], 'lesson_number' => $data['lesson'], 'enrollment_id' => $id];
                $row = ['status' => $status, 'updated_by' => $user->getKey(), 'updated_at' => now()];
                if (!isset($records[$id])) {
                    $row += ['created_by' => $user->getKey(), 'created_at' => now()];
                }
                DB::table('siged_daily_attendance')->updateOrInsert($key, $row);
            }
        }, 3);
        return redirect()->route('siged.attendance', collect($data)->only(['class_id','discipline_id','date','lesson'])->all())
            ->with('attendance_saved', 'Chamada registrada com sucesso. Os totais oficiais de faltas não foram alterados.');
    }
}
