<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class, \Tests\Api\DiarioApiFakeDataTestTrait::class);

test('gestão pedagógica exige autenticação',function(){
    foreach (['avaliacoes','planejamento','acompanhamento'] as $page) {
        $this->get('/siged/'.$page)->assertRedirect();
    }
});

test('usuário sem autorização pedagógica recebe bloqueio',function(){
    $user=LegacyUserFactory::new()->school()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $this->actingAs($user);
    foreach (['avaliacoes','planejamento','acompanhamento'] as $page) {
        $this->get('/siged/'.$page)->assertForbidden();
    }
    $this->post('/siged/planejamento',[])->assertForbidden();
});

test('planejamento valida códigos, salva e impede sobrescrita concorrente; relatório restringe matrícula',function(){
    $this->travelTo(\Carbon\Carbon::parse('2026-12-04 12:00:00','America/Bahia'));
    $user=LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $this->actingAs($user);
    $entry=$this->getPromotionFromAverageAndAttendanceWithoutRetake();
    $class=$entry->schoolClass;
    $entry->update(['ativo'=>1,'data_enturmacao'=>'2026-12-04']);
    $entry->registration->update(['ativo'=>1,'dependencia'=>false,'aprovado'=>3,'data_matricula'=>'2026-12-04']);
    $this->createStages($class->school,1);
    $this->createDisciplines($class,1);
    $data=['class_id'=>$class->getKey(),'discipline_id'=>$class->disciplines()->first()->getKey(),'date'=>'2026-12-04','lesson'=>1];
    $query=http_build_query($data);
    $page=$this->get('/siged/planejamento?'.$query)->assertOk()->assertViewHas('canPlan',true);
    $payload=$data+['title'=>'Frações','bncc_codes'=>'EF06MA01','objectives'=>'Comparar frações','content'=>'Exercícios','status'=>'planned','revision'=>$page->viewData('revision')];
    $this->post('/siged/planejamento',array_replace($payload,['bncc_codes'=>'invalid']))->assertSessionHasErrors('bncc_codes');
    $this->post('/siged/planejamento',array_replace($payload,['bncc_codes'=>'EF99MA99']))->assertSessionHasErrors('bncc_codes');
    $this->post('/siged/planejamento',$payload)->assertRedirect();
    $this->assertDatabaseHas('siged_lesson_plans',['class_id'=>$class->getKey(),'title'=>'Frações','bncc_codes'=>'EF06MA01']);
    $this->post('/siged/planejamento',$payload)->assertSessionHasErrors('title');
    $this->assertDatabaseCount('siged_lesson_plans',1);
    $score = \Database\Factories\LegacyStudentScoreFactory::new()->create(['matricula_id'=>$entry->ref_cod_matricula]);
    \Database\Factories\LegacyDisciplineScoreFactory::new()->create([
        'nota_aluno_id'=>$score->getKey(),'componente_curricular_id'=>$data['discipline_id'],
        'etapa'=>'1','nota'=>8,'nota_arredondada'=>8,'nota_original'=>6,'nota_recuperacao'=>8,
    ]);
    \Database\Factories\LegacyDisciplineScoreAverageFactory::new()->create([
        'nota_aluno_id'=>$score->getKey(),'componente_curricular_id'=>$data['discipline_id'],
        'etapa'=>'1','media'=>7,'media_arredondada'=>7,
    ]);
    $this->get('/siged/avaliacoes?'.$query)->assertOk()->assertViewHas('rows',fn ($rows)=>count($rows)===1
        && (float) $rows[0]['note'] === 8.0 && (float) $rows[0]['recovery'] === 8.0 && (float) $rows[0]['average'] === 7.0);
    $this->get('/siged/acompanhamento?'.$query.'&student='.$entry->ref_cod_matricula)->assertOk()->assertViewHas('rows',fn ($rows)=>count($rows)===1);
    $this->get('/siged/acompanhamento?'.$query.'&student='.$entry->ref_cod_matricula.'&annual=1')->assertOk()->assertViewHas('annualRows',fn ($rows)=>count($rows)===1 && (float) $rows[0]['note']===8.0);
    $this->get('/siged/acompanhamento?'.$query.'&student=2147483647')->assertNotFound();
    $this->travelBack();
});
