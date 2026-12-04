<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Database\Factories\LegacySchoolFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('chamada exige autenticação', function () {
    $this->get('/siged/frequencia')->assertRedirect();
    $this->post('/siged/frequencia', [])->assertRedirect();
});

test('perfil sem processo 642 não pode abrir ou gravar chamada', function () {
    $school = LegacySchoolFactory::new()->create();
    $user = LegacyUserFactory::new()->school()->withSchool($school)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user)->get('/siged/frequencia')->assertForbidden();
    $this->post('/siged/frequencia', [])->assertForbidden();
});

test('admin visualiza o seletor e não pode gravar uma turma inexistente', function () {
    $user = LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user)->get('/siged/frequencia')->assertOk()->assertViewIs('siged.attendance');
    $this->post('/siged/frequencia', ['class_id'=>2147483647,'discipline_id'=>1,'date'=>now('America/Bahia')->toDateString(),'lesson'=>1,'attendance'=>[1=>'present'],'revision'=>str_repeat('0',64)])->assertNotFound();
});

test('permissão apenas de consulta não permite gravar chamada', function () {
    $user = LegacyUserFactory::new()->school()->withAccess(642, modify: false, remove: false)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user)->post('/siged/frequencia', [])->assertForbidden();
});
