<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('diário exige sessão autenticada', function () {
    $this->get('/module/Avaliacao/diario')->assertRedirect();
});

test('o administrador mantém acesso ao lançamento por turma', function () {
    $user = LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user)->get('/module/Avaliacao/diario')->assertOk()->assertSee('siged-diario.js', false);
});
