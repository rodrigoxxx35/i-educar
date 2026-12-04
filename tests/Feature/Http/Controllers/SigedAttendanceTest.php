<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Database\Factories\LegacySchoolFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class, \Tests\Api\DiarioApiFakeDataTestTrait::class);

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


test('registra uma chamada completa e impede envio duplicado ou fora da lista', function () {
    $this->travelTo(\Carbon\Carbon::parse('2026-12-04 12:00:00', 'America/Bahia'));
    $user = LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user);
    $entry = $this->getPromotionFromAverageAndAttendanceWithoutRetake();
    $class = $entry->schoolClass;
    $entry->update(['ativo'=>1, 'data_enturmacao'=>'2026-12-04']);
    $entry->registration->update(['ativo'=>1, 'dependencia'=>false, 'aprovado'=>3, 'data_matricula'=>'2026-12-04']);
    $this->createStages($class->school, 1);
    $this->createDisciplines($class, 1);
    $data = ['class_id'=>$class->getKey(), 'discipline_id'=>$class->disciplines()->first()->getKey(), 'date'=>'2026-12-04','lesson'=>1];
    $page = $this->get('/siged/frequencia?' . http_build_query($data))->assertOk()->assertViewHas('canWrite', true);
    $revision = $page->viewData('revision');
    $payload = $data + ['revision'=>$revision, 'attendance'=>[$entry->getKey()=>'present']];
    $this->post('/siged/frequencia', $payload)->assertRedirect();
    $this->assertDatabaseHas('siged_daily_attendance', ['enrollment_id'=>$entry->getKey(),'status'=>'present']);
    $this->post('/siged/frequencia', $payload)->assertSessionHasErrors('attendance');
    $this->assertDatabaseCount('siged_daily_attendance', 1);
    $page = $this->get('/siged/frequencia?' . http_build_query($data))->assertOk();
    $this->post('/siged/frequencia', $data + ['revision'=>$page->viewData('revision'),'attendance'=>[2147483647=>'absent']])->assertSessionHasErrors('attendance');
    $this->assertDatabaseHas('siged_daily_attendance', ['enrollment_id'=>$entry->getKey(),'status'=>'present']);
    $this->post('/siged/frequencia', $data + ['revision'=>$page->viewData('revision'),'attendance'=>[$entry->getKey()=>'absent']])->assertRedirect();
    $this->assertDatabaseHas('siged_daily_attendance', ['enrollment_id'=>$entry->getKey(),'status'=>'absent']);
    $this->assertDatabaseCount('siged_daily_attendance', 1);
    $this->get('/siged/frequencia?' . http_build_query($data))->assertOk()
        ->assertViewHas('reconciliation', fn ($review) => $review['rows'][0]['absent'] === 1 && $review['rows'][0]['recorded'] === 1);
    $this->travelBack();
});


test('turma multisseriada e dependência respeitam o componente da matrícula', function () {
    $this->travelTo(\Carbon\Carbon::parse('2026-12-04 12:00:00', 'America/Bahia'));
    $user = LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao' => $user->ref_cod_instituicao, 'active_on_ieducar' => true]);
    $this->actingAs($user);
    $entry = $this->getPromotionFromAverageAndAttendanceWithoutRetake();
    $class = $entry->schoolClass;
    $entry->update(['ativo'=>1,'data_enturmacao'=>'2026-12-04']);
    $entry->registration->update(['ativo'=>1,'dependencia'=>true,'aprovado'=>3,'data_matricula'=>'2026-12-04']);
    $this->createStages($class->school, 1);
    $this->createDisciplines($class, 2);
    $discipline = $class->disciplines()->first()->getKey();
    $class->update(['multiseriada'=>1]);
    \Database\Factories\LegacySchoolClassGradeFactory::new()->create([
        'escola_id'=>$class->school_id,'serie_id'=>$class->grade_id,'turma_id'=>$class->getKey(),
    ]);
    $data = ['class_id'=>$class->getKey(),'discipline_id'=>$discipline,'date'=>'2026-12-04','lesson'=>1];
    $this->get('/siged/frequencia?' . http_build_query($data))->assertOk()
        ->assertViewHas('roster', fn ($rows) => $rows->isEmpty());
    \Illuminate\Support\Facades\DB::table('pmieducar.disciplina_dependencia')->insert([
        'ref_cod_matricula'=>$entry->ref_cod_matricula,'ref_cod_disciplina'=>$discipline,
        'ref_cod_escola'=>$class->school_id,'ref_cod_serie'=>$class->grade_id,'cod_disciplina_dependencia'=>2147483000,
    ]);
    \Illuminate\Support\Facades\Cache::store('array')->flush();
    $this->get('/siged/frequencia?' . http_build_query($data))->assertOk()
        ->assertViewHas('roster', fn ($rows) => $rows->pluck('id')->contains($entry->getKey()));
    $this->travelBack();
});
