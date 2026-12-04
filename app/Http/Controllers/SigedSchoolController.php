<?php
// SIGED Bonito — busca e painel escolar, 04/12/2026.
namespace App\Http\Controllers;

use App\Menu;
use App\User;
use App\Models\LegacySchool;
use App\Models\LegacySchoolClass;
use App\Models\LegacyStudent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SigedSchoolController extends Controller
{
    private function scope(User $user)
    {
        $schools = LegacySchool::query()->where('escola.ativo', 1);
        if ($user->isAdmin()) {
            return $schools;
        }
        if ($user->isInstitutional() && (int) $user->ref_cod_instituicao > 0) {
            return $schools->where('escola.ref_cod_instituicao', $user->ref_cod_instituicao);
        }
        if ($user->isSchooling() || $user->isLibrary()) {
            return $schools->whereIn('escola.cod_escola', $user->schools()->pluck('pmieducar.escola.cod_escola'));
        }
        return $schools->whereRaw('1 = 0');
    }

    private function allowed(User $user, int $process): bool
    {
        return Gate::forUser($user)->allows('view', $process);
    }

    public function search(Request $request)
    {
        $user = $request->user();
        $can = ['escolas' => $this->allowed($user, 561), 'alunos' => $this->allowed($user, 578), 'turmas' => $this->allowed($user, 586)];
        abort_unless(in_array(true, $can, true), 403);
        $term = '';
        $results = [];
        $searched = $request->isMethod('post');
        if ($searched) {
            $term = trim($request->validate(['q' => 'required|string|min:2|max:100'])['q']);
            $schoolIds = $this->scope($user)->select('escola.cod_escola');
            $digits = preg_replace('/\D/', '', $term);
            $numeric = preg_match('/^[0-9.\-\s]+$/D', $term) && $digits !== '';
            // Busca parametrizada, sem interpretar % e _ como curingas fornecidos pelo usuário.
            $pattern = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
            if ($can['escolas']) {
                $results['Escolas'] = $this->scope($user)->with('person:idpes,nome', 'organization:idpes,fantasia')
                    ->where(function ($query) use ($pattern, $numeric, $digits) {
                        $query->whereHas('person', fn ($q) => $q->whereRaw('unaccent(nome) ILIKE unaccent(?)', [$pattern]))
                            ->orWhereHas('organization', fn ($q) => $q->whereRaw('unaccent(fantasia) ILIKE unaccent(?)', [$pattern]));
                        if ($numeric && strlen($digits) <= 9) {
                            $query->orWhere('cod_escola', (int) $digits);
                        }
                    })->orderBy('cod_escola')->limit(20)->get()
                    ->map(fn ($school) => ['name' => $school->name ?? 'Escola', 'code' => $school->getKey(), 'url' => route('siged.school', ['school' => $school->getKey()])]);
            }
            if ($can['alunos']) {
                $students = LegacyStudent::query()->active()->with('person:idpes,nome', 'individual:idpes,nome_social');
                if (!$user->isAdmin()) {
                    $students->whereHas('registrations', fn ($q) => $q->where('ativo', 1)->where('ultima_matricula', 1)->whereIn('ref_ref_cod_escola', clone $schoolIds));
                }
                $students->where(function ($query) use ($pattern, $numeric, $digits, $user, $schoolIds) {
                    $query->whereHas('person', fn ($q) => $q->whereRaw('unaccent(nome) ILIKE unaccent(?)', [$pattern]))
                        ->orWhereHas('individual', fn ($q) => $q->whereRaw('unaccent(nome_social) ILIKE unaccent(?)', [$pattern]));
                    if ($numeric && strlen($digits) <= 9) {
                        $query->orWhere('cod_aluno', (int) $digits);
                        $query->orWhereHas('registrations', function ($q) use ($digits, $user, $schoolIds) {
                            $q->where('cod_matricula', (int) $digits)->where('ativo', 1);
                            if (!$user->isAdmin()) {
                                $q->whereIn('ref_ref_cod_escola', clone $schoolIds);
                            }
                        });
                    }
                    if ($numeric && strlen($digits) === 11) {
                        $query->orWhereHas('individual', fn ($q) => $q->where('cpf', (int) $digits));
                    }
                });
                $results['Alunos'] = $students->orderBy('cod_aluno')->limit(20)->get()
                    ->map(fn ($student) => ['name' => $student->individual?->nome_social ?: ($student->person?->nome ?? 'Estudante'), 'code' => $student->getKey(), 'url' => url('/intranet/educar_aluno_det.php') . '?cod_aluno=' . $student->getKey()]);
            }
            if ($can['turmas']) {
                $results['Turmas'] = LegacySchoolClass::query()->active()->whereIn('ref_ref_cod_escola', clone $schoolIds)
                    ->where(function ($query) use ($pattern, $numeric, $digits) {
                        $query->whereRaw('unaccent(nm_turma) ILIKE unaccent(?)', [$pattern]);
                        if ($numeric && strlen($digits) <= 9) {
                            $query->orWhere('cod_turma', (int) $digits);
                        }
                    })->orderByDesc('ano')->orderBy('nm_turma')->limit(20)->get()
                    ->map(fn ($class) => ['name' => $class->nm_turma . ' · ' . $class->ano, 'code' => $class->getKey(), 'url' => url('/intranet/educar_turma_det.php') . '?cod_turma=' . $class->getKey()]);
            }
        }
        $menu = Menu::user($user);
        return response()->view('siged.search', compact('user', 'menu', 'term', 'results', 'searched', 'can'))->header('Cache-Control', 'private, no-store');
    }

    public function school(Request $request, int $school)
    {
        $user = $request->user();
        abort_unless($this->allowed($user, 561), 403);
        $unit = $this->scope($user)->with('person', 'organization')->whereKey($school)->firstOrFail();
        $year = (int) now()->format('Y');
        $metrics = [];
        $links = [];
        $classes = collect();
        if ($this->allowed($user, 578)) {
            $registrations = DB::table('pmieducar.matricula')->where('ref_ref_cod_escola', $school)->where('ano', $year)->where('ativo', 1)->where('ultima_matricula', 1);
            $metrics[] = ['Alunos com matrícula', (clone $registrations)->distinct()->count('ref_cod_aluno')];
            $metrics[] = ['Matrículas registradas', $registrations->count()];
            $links[] = ['Alunos da escola', url('/intranet/educar_aluno_lst.php') . '?' . http_build_query(['busca' => 'S', 'ref_cod_escola' => $school, 'ano' => $year])];
        }
        if ($this->allowed($user, 586)) {
            $classQuery = LegacySchoolClass::query()->active()->whereSchool($school)->whereYearEq($year);
            $metrics[] = ['Turmas cadastradas', (clone $classQuery)->count()];
            $classes = $classQuery->orderByName()->limit(100)->get()->map(fn ($class) => [
                'id' => $class->getKey(), 'name' => $class->nm_turma,
                'capacity' => (int) $class->max_aluno, 'enrolled' => $class->getTotalEnrolled(),
            ]);
            $links[] = ['Turmas da escola', url('/intranet/educar_turma_lst.php') . '?' . http_build_query(['busca' => 'S', 'ref_cod_escola' => $school, 'ano' => $year])];
        }
        if ($this->allowed($user, 635)) {
            $metrics[] = ['Servidores com alocação', DB::table('pmieducar.servidor_alocacao')->where('ref_cod_escola', $school)->where('ano', $year)->where('ativo', 1)->distinct()->count('ref_cod_servidor')];
            $links[] = ['Servidores', url('/intranet/educar_servidor_lst.php') . '?' . http_build_query(['busca' => 'S', 'ref_cod_escola' => $school, 'ano_letivo' => $year])];
        }
        $menu = Menu::user($user);
        return response()->view('siged.school', compact('user', 'menu', 'unit', 'year', 'metrics', 'links', 'classes'))->header('Cache-Control', 'private, no-store');
    }
}
