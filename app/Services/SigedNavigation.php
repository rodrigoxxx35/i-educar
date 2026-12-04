<?php
namespace App\Services;

use App\User;
use App\Http\Controllers\SigedOfficeController;
use App\Http\Controllers\SigedDocumentController;

class SigedNavigation
{
    public static function build(User $user, iterable $items): array
    {
        $seen=[];
        $safe=static fn($url)=>is_string($url) && str_starts_with($url,'/') && !str_starts_with($url,'//')
            && !str_contains($url,chr(92)) && !preg_match('/[\x00-\x20]/',$url);
        $walk=function($nodes) use (&$walk,&$seen,$safe,$user) {
            $result=[];
            foreach($nodes as $node) {
                if (!$node->active) continue;
                $children=$walk($node->children);
                $url=$node->link;
                $link=$safe($url) && (!$node->process || $user->can('view',(int)$node->process)) && !isset($seen[$url]) ? $url : null;
                if ($link) $seen[$link]=true;
                if ($link || $children) $result[]=['label'=>$node->title,'url'=>$link,'children'=>$children];
            }
            return $result;
        };
        $tree=$walk($items);
        $groups=[]; $used=[];
        $add=function($group,$label,$url,$ok=true) use (&$groups,&$used) {
            if (!$ok || isset($used[$url])) return;
            $used[$url]=true;
            $groups[$group][]=['label'=>$label,'url'=>$url,'children'=>[]];
        };
        $native=function($group,$label,$url,$process) use($add,$seen,$user) {
            $add($group,$label,$url,isset($seen[$url]) && $user->can('view',$process));
        };
        $add('Início','Visão geral',route('siged.dashboard',[],false));
        $add('Início','Busca integrada',route('siged.search',[],false),$user->can('view',561)||$user->can('view',578)||$user->can('view',586));
        $native('Gestão escolar','Escolas','/intranet/educar_escola_lst.php',561);
        $native('Gestão escolar','Estudantes e matrículas','/intranet/educar_aluno_lst.php',578);
        $native('Gestão escolar','Turmas','/intranet/educar_turma_lst.php',586);
        $native('Gestão escolar','Calendário letivo','/intranet/educar_calendario_ano_letivo_lst.php',620);
        $native('Gestão escolar','Servidores','/intranet/educar_servidor_lst.php',635);
        foreach(['siged.attendance'=>'Frequência diária','siged.evaluations'=>'Avaliações e médias','siged.planning'=>'Planejamento','siged.report'=>'Acompanhamento individual'] as $route=>$label) {
            $add('Gestão pedagógica',$label,route($route,[],false),$user->can('view',642));
        }
        $native('Gestão pedagógica','Diário de classe','/module/Avaliacao/diario',642);
        $office=($user->can('view',578) && isset($seen['/intranet/educar_aluno_lst.php']))||SigedDocumentController::allowed($user)||$user->can('view',642)||$user->can('view',999613)||(!$user->isLibrary() && $user->can('view',847))||SigedOfficeController::canReports($user);
        $add('Secretaria escolar','Documentos escolares',route('siged.office',[],false),$office);
        $add('Secretaria escolar','Arquivo de protocolos',route('siged.certificates.lookup',[],false),SigedDocumentController::allowed($user));
        $add('Secretaria escolar','Relatórios da rede',route('siged.office.reports',[],false),SigedOfficeController::canReports($user));
        $add('Secretaria escolar','Educacenso',route('siged.office.census',[],false),!$user->isLibrary() && $user->can('view',847));
        $native('Administração','Usuários e acessos','/intranet/educar_usuario_lst.php',555);
        $prune=function($nodes) use (&$prune,$used) {
            $result=[];
            foreach($nodes as $node) {
                $node['children']=$prune($node['children']);
                if ($node['url'] && isset($used[$node['url']])) $node['url']=null;
                if ($node['url'] || $node['children']) $result[]=$node;
            }
            return $result;
        };
        return ['groups'=>$groups,'advanced'=>$prune($tree)];
    }
}
