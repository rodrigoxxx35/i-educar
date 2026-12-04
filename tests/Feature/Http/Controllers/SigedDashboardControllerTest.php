<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('o painel exige autenticação', function () {
    $this->get('/web')->assertRedirect();
});

test('administrador visualiza o painel e os dados reais', function () {
    $user = LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);

    $this->actingAs($user)->get('/web')
        ->assertOk()
        ->assertViewIs('siged.dashboard')
        ->assertViewHas('scope', 'Rede completa')
        ->assertViewHas('metrics')
        ->assertSee('Visão geral');
});

test('perfil escolar sem permissões não recebe métricas nem ações de cadastro', function () {
    $user = LegacyUserFactory::new()->school()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);

    $this->actingAs($user)->get('/web')
        ->assertOk()
        ->assertViewIs('siged.dashboard')
        ->assertViewHas('metrics', [])
        ->assertViewHas('create', fn ($actions) => $actions->isEmpty())
        ->assertViewHas('shortcuts', fn ($actions) => $actions->isEmpty())
        ->assertDontSee('Nova escola');
});

test('menu único agrupa módulos e restringe atalhos ao perfil',function(){
    $user=LegacyUserFactory::new()->school()->withAccess(642)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $this->actingAs($user)->get('/web')->assertOk()->assertSee('Gestão pedagógica')->assertSee('Frequência diária')
        ->assertDontSee('Usuários e acessos')->assertDontSee('Arquivo de protocolos');
    $nav=\App\Services\SigedNavigation::build($user,\App\Menu::user($user));
    expect(array_keys($nav['groups']))->toContain('Início')->toContain('Gestão pedagógica')->not->toContain('Administração');
});

test('menu não duplica os atalhos nativos e preserva funções adicionais',function(){
    $user=LegacyUserFactory::new()->admin()->create();
    $nodes=collect([
        (object)['active'=>true,'link'=>'/intranet/educar_escola_lst.php','title'=>'Escolas','process'=>561,'children'=>[]],
        (object)['active'=>true,'link'=>'/intranet/educar_escola_lst.php','title'=>'Escolas duplicado','process'=>561,'children'=>[]],
        (object)['active'=>true,'link'=>'/intranet/extra.php','title'=>'Função adicional','process'=>null,'children'=>[]],
        (object)['active'=>false,'link'=>'/intranet/inativo.php','title'=>'Inativo','process'=>null,'children'=>[]],
    ]);
    $nav=\App\Services\SigedNavigation::build($user,$nodes);
    expect(array_column($nav['groups']['Gestão escolar'],'url'))->toBe(['/intranet/educar_escola_lst.php']);
    expect(array_column($nav['advanced'],'url'))->toBe(['/intranet/extra.php']);
});
