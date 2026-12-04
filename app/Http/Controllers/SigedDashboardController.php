<?php

namespace App\Http\Controllers;

use App\Menu;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SigedDashboardController extends Controller
{
    public function index(Request $request)
    {
        /** @var User $user */
        $user = $request->user();
        $year = (int) now()->format('Y');
        $menu = Menu::user($user);
        $available = collect();
        $walk = function ($nodes) use (&$walk, $available) {
            foreach ($nodes as $node) {
                if (!$node->active) {
                    continue;
                }
                $link = $node->link;
                if (is_string($link) && str_starts_with($link, '/') && !str_starts_with($link, '//') && !str_contains($link, chr(92)) && !preg_match('/[\x00-\x20]/', $link)) {
                    $available->put($link, $node);
                }
                $walk($node->children);
            }
        };
        $walk($menu);

        $definitions = [
            ['Escolas', '/intranet/educar_escola_lst.php', 561, 'fa-building-o', 'Consultar unidades de ensino'],
            ['Alunos', '/intranet/educar_aluno_lst.php', 578, 'fa-users', 'Localizar estudantes e iniciar matrículas'],
            ['Turmas', '/intranet/educar_turma_lst.php', 586, 'fa-th-large', 'Consultar e organizar turmas'],
            ['Servidores', '/intranet/educar_servidor_lst.php', 635, 'fa-id-card', 'Consultar profissionais da educação'],
            ['Faltas e notas', '/module/Avaliacao/diario', 642, 'fa-check-square-o', 'Abrir o lançamento de frequência e avaliações'],
            ['Históricos escolares', '/module/HistoricoEscolar/processamento', 999613, 'fa-file-text-o', 'Processar históricos escolares'],
            ['Calendário letivo', '/intranet/educar_calendario_ano_letivo_lst.php', 620, 'fa-calendar', 'Consultar calendários'],
            ['Usuários', '/intranet/educar_usuario_lst.php', 555, 'fa-lock', 'Gerenciar contas e acessos'],
            ['Educacenso', '/intranet/educar_exportacao_educacenso.php', 846, 'fa-bar-chart', 'Abrir a exportação da matrícula inicial'],
        ];

        $gate = Gate::forUser($user);
        $shortcuts = collect($definitions)->filter(fn ($item) =>
            $available->has($item[1]) && $gate->allows('view', $item[2])
        )->values();

        // As ações de criação usam as mesmas combinações de nível e processo
        // verificadas nas telas legadas. O cadastro de aluno permanece na listagem,
        // que também verifica o bloqueio administrativo da instituição.
        $create = collect([
            ['Nova escola', '/intranet/educar_escola_cad.php', 561, '/intranet/educar_escola_lst.php', [1, 2], 'fa-building-o'],
            ['Nova turma', '/intranet/educar_turma_cad.php', 586, '/intranet/educar_turma_lst.php', [1, 2, 4], 'fa-th-large'],
            ['Novo servidor', '/intranet/educar_servidor_cad.php', 635, '/intranet/educar_servidor_lst.php', [1, 2, 4], 'fa-user-plus'],
        ])->filter(fn ($item) =>
            in_array((int) $user->getLevel(), $item[4], true)
            && $available->has($item[3])
            && $gate->allows('view', $item[2])
            && $gate->allows('modify', $item[2])
        )->values();

        $schoolScope = DB::table('pmieducar.escola')->where('ativo', 1);
        $scope = 'Sem indicadores disponíveis para este perfil';
        $metrics = [];
        $scopeAllowed = false;
        if ($user->isAdmin()) {
            $scopeAllowed = true;
            $scope = 'Rede completa';
        } elseif ($user->isInstitutional() && (int) $user->ref_cod_instituicao > 0) {
            $schoolScope->where('ref_cod_instituicao', $user->ref_cod_instituicao);
            $scopeAllowed = true;
            $scope = 'Instituição vinculada';
        } elseif ($user->isSchooling() || $user->isLibrary()) {
            $schoolScope->whereIn('cod_escola', $user->schools()->pluck('pmieducar.escola.cod_escola')->all());
            $scopeAllowed = true;
            $scope = 'Escolas vinculadas ao usuário';
        }

        if ($scopeAllowed) {
            $schoolIds = (clone $schoolScope)->select('cod_escola');
            if ($available->has('/intranet/educar_escola_lst.php') && $gate->allows('view', 561)) {
                $metrics[] = ['Escolas ativas', (clone $schoolScope)->count(), 'Unidades cadastradas', 'fa-building-o', '/intranet/educar_escola_lst.php'];
            }
            if ($available->has('/intranet/educar_aluno_lst.php') && $gate->allows('view', 578)) {
                $registrations = DB::table('pmieducar.matricula')
                    ->where('ativo', 1)->where('ano', $year)->where('ultima_matricula', 1)
                    ->whereIn('ref_ref_cod_escola', clone $schoolIds);
                $metrics[] = ['Alunos com matrícula', (clone $registrations)->distinct()->count('ref_cod_aluno'), 'Registros do ano letivo', 'fa-users', '/intranet/educar_aluno_lst.php'];
                $metrics[] = ['Matrículas registradas', (clone $registrations)->count(), 'Últimas matrículas não excluídas no ano', 'fa-list-alt', '/intranet/educar_aluno_lst.php'];
            }
            if ($available->has('/intranet/educar_turma_lst.php') && $gate->allows('view', 586)) {
                $metrics[] = ['Turmas cadastradas', DB::table('pmieducar.turma')->where('ativo', 1)->where('ano', $year)->whereIn('ref_ref_cod_escola', clone $schoolIds)->count(), 'Registros não excluídos no ano', 'fa-th-large', '/intranet/educar_turma_lst.php'];
            }
            if (($user->isAdmin() || $user->isInstitutional()) && $available->has('/intranet/educar_servidor_lst.php') && $gate->allows('view', 635)) {
                $staff = DB::table('pmieducar.servidor')->where('ativo', 1);
                if (!$user->isAdmin()) {
                    $staff->where('ref_cod_instituicao', $user->ref_cod_instituicao);
                }
                $metrics[] = ['Servidores ativos', $staff->count(), 'Profissionais cadastrados', 'fa-id-card', '/intranet/educar_servidor_lst.php'];
            }
        }

        return response()->view('siged.dashboard', compact('user', 'year', 'menu', 'metrics', 'shortcuts', 'create', 'scope'))
            ->header('Cache-Control', 'private, no-store');
    }
}
