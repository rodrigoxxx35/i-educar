<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Declaração de matrícula – minuta</title>
<style>
@page{size:A4 portrait;margin:22mm}*{box-sizing:border-box}body{margin:0;background:#eee;color:#111;font:16px/1.7 Georgia,serif}main{max-width:210mm;margin:20px auto;background:#fff;padding:22mm}header{text-align:center;border-bottom:1px solid #555;padding-bottom:16px}h1{font-size:24px;text-align:center;margin:40px 0}p{margin:18px 0}footer{text-align:center;margin-top:80px}.toolbar{font:14px system-ui;padding:12px;text-align:center}.warning{border:1px solid #888;padding:12px;font:14px system-ui}.signature{border-top:1px solid #222;max-width:300px;margin:auto;padding-top:8px}@media(max-width:600px){main{padding:20px}}@media print{body{background:white}main{padding:0;margin:0;max-width:none}.toolbar{display:none}}
</style><script src="{{ Asset::get('js/siged-pedagogy.js') }}" defer></script></head>
<body><div class="toolbar"><a href="{{ route('siged.documents.enrollment',['school'=>$record->ref_ref_cod_escola]) }}">Voltar</a> · <a href="{{ route('siged.certificates.preview',['type'=>'matricula','registration'=>$record->getKey()]) }}">Conferir e protocolar</a> · <button type="button" id="siged-print">Imprimir / salvar PDF</button></div>
<main>@if(getenv('SIGED_DEMO_DATA')==='1' || str_contains(mb_strtoupper($record->student->person->name), 'TESTE SIGED'))<div class="warning" style="font-weight:bold;text-align:center">DEMONSTRAÇÃO — DADOS FICTÍCIOS — SEM VALIDADE OFICIAL</div>@endif<header><strong>{{ $record->school->name }}</strong><div>Secretaria escolar</div></header>
<h1>DECLARAÇÃO DE MATRÍCULA</h1>
<div class="warning">MINUTA — sujeita à conferência e assinatura da autoridade escolar. Sem validação eletrônica.</div>
<p>Declaramos, para os devidos fins, que <strong>{{ $record->student->person->name }}</strong>, matrícula nº <strong>{{ $record->getKey() }}</strong>, consta no cadastro desta unidade escolar com matrícula regular em andamento no ano letivo de <strong>{{ $record->ano }}</strong>, na série/etapa <strong>{{ $record->grade->name }}</strong>, curso <strong>{{ $record->course->name }}</strong>.</p>
<p>Esta declaração refere-se à situação cadastral na data da consulta e não comprova frequência, rendimento ou conclusão de curso.</p>
<p style="text-align:right">{{ now('America/Bahia')->format('d/m/Y') }}</p>
<footer><div class="signature">Responsável pela secretaria escolar<br>Assinatura e identificação</div></footer>
</main></body></html>
