<?php

use Database\Factories\LegacyGeneralConfigurationFactory;
use Database\Factories\LegacyUserFactory;
use Database\Factories\LegacySchoolFactory;
use Database\Factories\LegacyRegistrationFactory;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

uses(TestCase::class, DatabaseTransactions::class);

test('central administrativa exige autenticação',function(){
    foreach (['documentos','relatorios','educacenso'] as $page) $this->get('/siged/'.$page)->assertRedirect();
});

test('usuário sem permissão não acessa central, relatório ou censo',function(){
    $user=LegacyUserFactory::new()->school()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $this->actingAs($user);
    foreach (['documentos','relatorios','educacenso'] as $page) $this->get('/siged/'.$page)->assertForbidden();
});

test('relatório agregado e CSV respeitam escola e permissões de origem',function(){
    $allowed=LegacySchoolFactory::new()->withName('SIGED Unidade Autorizada')->create();
    $denied=LegacySchoolFactory::new()->withName('SIGED Unidade Restrita')->create();
    $user=LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(561)->withAccess(578)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $year=now('America/Bahia')->year;
    LegacyRegistrationFactory::new()->create(['ref_ref_cod_escola'=>$allowed->getKey(),'ano'=>$year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>3]);
    LegacyRegistrationFactory::new()->create(['ref_ref_cod_escola'=>$denied->getKey(),'ano'=>$year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>3]);
    $this->actingAs($user)->get('/siged/documentos')->assertOk();
    $this->get('/siged/relatorios?year='.$year)->assertOk()
        ->assertViewHas('rows',fn ($rows)=>$rows->count()===1 && $rows[0]['registrations']===1 && $rows[0]['ongoing']===1 && !isset($rows[0]['classes']));
    $csv=$this->get('/siged/relatorios?year='.$year.'&format=csv')->assertOk()->assertDownload('siged-relatorio-'.$year.'.csv');
    expect($csv->streamedContent())->toContain('SIGED Unidade Autorizada')->not->toContain('SIGED Unidade Restrita');
    $this->get('/siged/relatorios?school='.$denied->getKey())->assertNotFound();
    $this->get('/siged/relatorios?school='.$denied->getKey().'&format=csv')->assertNotFound();
});

test('censo impede consultar escola fora do vínculo inclusive na rota nativa',function(){
    $allowed=LegacySchoolFactory::new()->create();
    $denied=LegacySchoolFactory::new()->create();
    $user=LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(847,modify:false,remove:false)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $year=now('America/Bahia')->year;
    $this->actingAs($user)->get('/siged/educacenso')->assertOk()->assertViewHas('schools',fn ($schools)=>$schools->modelKeys()===[$allowed->getKey()]);
    $this->get('/siged/educacenso?year='.$year.'&school='.$denied->getKey())->assertNotFound();
    $this->get('/siged/educacenso?year='.$year.'&school='.$denied->getKey().'&format=csv')->assertNotFound();
    $this->get('/educacenso/consulta?year='.$year.'&record=20&ref_cod_escola='.$denied->getKey())->assertNotFound();
});

test('admin consulta os quatro registros nativos no painel de conferência',function(){
    $school=LegacySchoolFactory::new()->create();
    $user=LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $this->actingAs($user)->get('/siged/educacenso?school='.$school->getKey().'&year='.now('America/Bahia')->year)
        ->assertOk()->assertViewHas('records',fn ($rows)=>count($rows)===4 && array_column($rows,0)===['20','40','50','60'])->assertViewHas('audit',fn ($rows)=>count($rows)===2);
    $csv=$this->get('/siged/educacenso?school='.$school->getKey().'&year='.now('America/Bahia')->year.'&format=csv')->assertOk();
    expect($csv->streamedContent())->toContain('Registro 20')->toContain('Vínculos');

});

test('relatório discrimina situações de matrícula sem dupla contagem e exporta as categorias',function(){
    $school=LegacySchoolFactory::new()->withName('SIGED Situações')->create();
    $user=LegacyUserFactory::new()->school()->withSchool($school)->withAccess(561)->withAccess(578)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $year=now('America/Bahia')->year;
    foreach ([1,2,3,4,5,6,7,8,10,11,12,13,14,15] as $status) {
        LegacyRegistrationFactory::new()->create(['ref_ref_cod_escola'=>$school->getKey(),'ano'=>$year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>$status]);
    }
    $this->actingAs($user)->get('/siged/relatorios?year='.$year)->assertOk()
        ->assertViewHas('rows',function($rows){
            $row=$rows[0];
            return $row['registrations']===14 && $row['approved']===5 && $row['failed']===2
                && $row['ongoing']===1 && $row['transferred']===1 && $row['abandoned']===1
                && $row['reclassified']===1 && $row['in_exam']===1 && $row['pre_registration']===1
                && $row['deceased']===1 && $row['other']===0
                && array_sum(array_intersect_key($row,array_flip(['approved','failed','ongoing','transferred','abandoned','reclassified','in_exam','pre_registration','deceased','other'])))===$row['registrations'];
        });
    $csv=$this->get('/siged/relatorios?year='.$year.'&format=csv')->assertOk();
    expect($csv->streamedContent())->toContain('Transferidas')->toContain('Deixaram de frequentar')->toContain('Reprovadas');
});

test('minuta de matrícula exige autorização de edição e vínculo escolar e não inclui matrícula encerrada',function(){
    $allowed=LegacySchoolFactory::new()->withName('SIGED Escola da Minuta')->create();
    $denied=LegacySchoolFactory::new()->create();
    $user=LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(578)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $year=now('America/Bahia')->year;
    $attrs=['ano'=>$year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>3,'dependencia'=>false];
    $valid=LegacyRegistrationFactory::new()->create($attrs+['ref_ref_cod_escola'=>$allowed->getKey()]);
    $outside=LegacyRegistrationFactory::new()->create($attrs+['ref_ref_cod_escola'=>$denied->getKey()]);
    $closed=LegacyRegistrationFactory::new()->create(array_replace($attrs,['ref_ref_cod_escola'=>$allowed->getKey(),'aprovado'=>4]));
    $old=LegacyRegistrationFactory::new()->create(array_replace($attrs,['ref_ref_cod_escola'=>$allowed->getKey(),'ano'=>$year-1]));
    $url='/siged/documentos/matricula';
    $this->get($url)->assertRedirect();
    $this->actingAs($user)->get($url.'?school='.$allowed->getKey())->assertOk()->assertViewHas('rows',fn ($rows)=>$rows->total()===1);
    $this->get($url.'/'.$valid->getKey())->assertOk()->assertSee('DECLARAÇÃO DE MATRÍCULA')->assertSee('MINUTA')->assertSee('SIGED Escola da Minuta');
    foreach ([$outside,$closed,$old] as $record) $this->get($url.'/'.$record->getKey())->assertNotFound();
    $this->get($url.'?school='.$denied->getKey())->assertNotFound();
    $reader=LegacyUserFactory::new()->school()->withSchool($allowed)->withAccess(578,modify:false,remove:false)->create();
    $this->actingAs($reader)->get($url.'/'.$valid->getKey())->assertForbidden();
});

test('protocolo de escolaridade preserva a minuta e restringe acesso à escola',function(){
    $a=LegacySchoolFactory::new()->withName('SIGED Escola Original')->create();
    $b=LegacySchoolFactory::new()->create();
    $user=LegacyUserFactory::new()->school()->withSchool($a)->withAccess(578)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $r=LegacyRegistrationFactory::new()->create(['ref_ref_cod_escola'=>$a->getKey(),'ano'=>now('America/Bahia')->year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>3,'dependencia'=>false]);
    $url='/siged/documentos/modelos/escolaridade/'.$r->getKey();
    $preview=$this->actingAs($user)->get($url)->assertOk()->assertSee('DECLARAÇÃO DE ESCOLARIDADE');
    $revision=$preview->viewData('revision');
    $this->post($url,['confirm'=>1,'revision'=>str_repeat('0',64)])->assertStatus(409);
    $this->get('/siged/documentos/modelos/transferencia/'.$r->getKey())->assertNotFound();
    $this->get('/siged/documentos/modelos/historico/'.$r->getKey())->assertForbidden();
    $response=$this->post($url,['confirm'=>1,'revision'=>$revision])->assertRedirect();
    $location=$response->headers->get('Location');
    $this->get($location)->assertOk()->assertSee('MINUTA PROTOCOLADA')->assertSee('SIGED Escola Original');
    $pdf=$this->get($location.'/pdf')->assertOk()->assertHeader('Content-Type','application/pdf');
    expect(substr($pdf->getContent(),0,5))->toBe('%PDF-');
    $this->get('/siged/documentos/protocolo')->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===1);
    $r->update(['aprovado'=>4]);
    $this->get('/siged/documentos/modelos/transferencia/'.$r->getKey())->assertOk();
    $this->get($location)->assertOk()->assertSee('Cursando');
    $outsider=LegacyUserFactory::new()->school()->withSchool($b)->withAccess(578)->create();
    $this->actingAs($outsider)->get($location)->assertNotFound();
    $this->get($location.'/pdf')->assertNotFound();
    $this->get('/siged/documentos/protocolo')->assertOk()->assertViewHas('rows',fn($rows)=>$rows->total()===0);
    $this->actingAs($user)->post($location.'/cancelar',['confirm'=>1])->assertRedirect();
    $this->get($location)->assertOk()->assertSee('PROTOCOLO CANCELADO');
});

test('extrato do histórico usa exclusivamente registros da unidade autorizada',function(){
    $a=LegacySchoolFactory::new()->create();
    $b=LegacySchoolFactory::new()->create();
    $user=LegacyUserFactory::new()->school()->withSchool($a)->withAccess(578)->withAccess(999613)->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    $r=LegacyRegistrationFactory::new()->create(['ref_ref_cod_escola'=>$a->getKey(),'ano'=>now('America/Bahia')->year,'ativo'=>1,'ultima_matricula'=>1,'aprovado'=>3,'dependencia'=>false]);
    $attrs=['ref_cod_aluno'=>$r->ref_cod_aluno,'ref_cod_matricula'=>$r->getKey(),'ref_cod_instituicao'=>$a->ref_cod_instituicao,'ativo'=>1];
    \Database\Factories\LegacySchoolHistoryFactory::new()->create($attrs+['ref_cod_escola'=>$a->getKey(),'nm_serie'=>'ETAPA AUTORIZADA','sequencial'=>1]);
    \Database\Factories\LegacySchoolHistoryFactory::new()->create($attrs+['ref_cod_escola'=>$b->getKey(),'nm_serie'=>'ETAPA RESTRITA','sequencial'=>2]);
    $this->actingAs($user)->get('/siged/documentos/modelos/historico/'.$r->getKey())->assertOk()->assertSee('ETAPA AUTORIZADA')->assertDontSee('ETAPA RESTRITA');
});


test('formulário de login autentica administrador com senha contendo arroba',function(){
    $secret='Fixture@2026-Only';
    $user=LegacyUserFactory::new()->admin()->create();
    LegacyGeneralConfigurationFactory::new()->create(['ref_cod_instituicao'=>$user->ref_cod_instituicao,'active_on_ieducar'=>true]);
    \Illuminate\Support\Facades\DB::table('portal.funcionario')->where('ref_cod_pessoa_fj',$user->getKey())
        ->update(['matricula'=>'siged-admin-fixture','senha'=>\Illuminate\Support\Facades\Hash::make($secret),'ativo'=>1,'data_troca_senha'=>now()]);
    $this->post('/login',['login'=>'siged-admin-fixture','password'=>$secret])->assertRedirect('/');
    $this->assertAuthenticated();
    expect((int)\Illuminate\Support\Facades\Auth::id())->toBe((int)$user->getKey());
});
