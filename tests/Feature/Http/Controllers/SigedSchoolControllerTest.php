<?php
// SIGED Bonito — testes de isolamento de escopo, 04/12/2026.

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacySchoolFactory;
use Database\Factories\LegacyStudentFactory;
use Database\Factories\LegacyRegistrationFactory;
use Database\Factories\LegacyUserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('as novas rotas exigem autenticação', function () {
    $this->get('/siged/busca')->assertRedirect();
    $this->get('/siged/escolas/1')->assertRedirect();
});

test('um perfil sem acesso não pode consultar a busca nem o painel escolar', function () {
    $school = LegacySchoolFactory::new()->create();
    $user = LegacyUserFactory::new()->school()->withSchool($school)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);

    $this->actingAs($user)->get('/siged/busca')->assertForbidden();
    $this->get('/siged/escolas/' . $school->getKey())->assertForbidden();
});

test('um usuário escolar não pode acessar ou localizar escolas não vinculadas', function () {
    $allowed = LegacySchoolFactory::new()->withName('SIGED TESTE Unidade Permitida')->create();
    $denied = LegacySchoolFactory::new()->withName('SIGED TESTE Unidade Restrita')->create();
    $user = LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(561, modify: false, remove: false)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);

    $this->actingAs($user)->get('/siged/escolas/' . $allowed->getKey())
        ->assertOk()->assertViewIs('siged.school')->assertViewHas('metrics', []);
    $this->get('/siged/escolas/' . $denied->getKey())->assertNotFound();
    $this->post('/siged/busca', ['q' => 'SIGED TESTE Unidade'])
        ->assertOk()->assertViewHas('results', function ($results) use ($allowed) {
            return $results['Escolas']->pluck('code')->values()->all() === [$allowed->getKey()] && !isset($results['Alunos'], $results['Turmas']);
        });
});

test('a busca de alunos por código não revela estudantes de outra escola', function () {
    $allowed = LegacySchoolFactory::new()->create();
    $denied = LegacySchoolFactory::new()->create();
    $user = LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(578, modify: false, remove: false)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);

    $student = LegacyStudentFactory::new()->create();
    LegacyRegistrationFactory::new()->withStudent($student)->create(['ref_ref_cod_escola' => $denied->getKey(), 'ultima_matricula' => 1, 'ativo' => 1]);
    $this->actingAs($user)->post('/siged/busca', ['q' => str_pad((string) $student->getKey(), 2, '0', STR_PAD_LEFT)])
        ->assertOk()->assertViewHas('results', fn ($results) => !$results['Alunos']->pluck('code')->contains($student->getKey()));
});
