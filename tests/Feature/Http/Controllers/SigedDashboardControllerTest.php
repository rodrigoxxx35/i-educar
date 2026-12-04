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
