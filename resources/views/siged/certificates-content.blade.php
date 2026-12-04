@if(getenv('SIGED_DEMO_DATA')==='1' || str_contains(mb_strtoupper($data['student']), 'TESTE SIGED'))<div class="notice" style="font-weight:bold;text-align:center">DEMONSTRAÇÃO — DADOS FICTÍCIOS — SEM VALIDADE OFICIAL</div>@endif
<header><strong>{{ $data['school'] }}</strong><div>Secretaria escolar</div></header>
<h1>{{ ['matricula'=>'DECLARAÇÃO DE MATRÍCULA','escolaridade'=>'DECLARAÇÃO DE ESCOLARIDADE','transferencia'=>'DECLARAÇÃO DE SITUAÇÃO DE TRANSFERÊNCIA','historico'=>'EXTRATO DO HISTÓRICO ESCOLAR'][$data['type']] }}</h1>
<div class="notice">{{ $revoked?'PROTOCOLO CANCELADO — NÃO UTILIZAR':($code?'MINUTA PROTOCOLADA — exige assinatura da autoridade escolar.':'MINUTA — sujeita à conferência e assinatura.') }} Não constitui assinatura digital nem certificação oficial.</div>
<p>Estudante: <strong>{{ $data['student'] }}</strong><br>Matrícula: {{ $data['registration'] }} · Ano letivo: {{ $data['year'] }}<br>Curso: {{ $data['course'] }} · Série/etapa: {{ $data['grade'] }}<br>Situação registrada: {{ $data['status'] }}</p>
@if($data['type']==='transferencia')<p>Consta no cadastro desta unidade a situação de matrícula transferida. Este documento não confirma vaga, aceite ou matrícula em outra unidade.</p>
@elseif($data['type']==='historico')<p>Extrato dos registros históricos vinculados explicitamente a esta escola. Não substitui o histórico oficial completo; não foram recalculadas notas ou frequências.</p>
@forelse($data['history'] as $h)<h3>{{ $h['year'] }} — {{ $h['grade'] }} — {{ $h['course'] }}</h3><p>Situação: {{ $h['status'] }} · Carga horária: {{ $h['hours']??'—' }} · Dias letivos: {{ $h['days']??'—' }} · Frequência registrada: {{ $h['frequency']??'—' }}</p>
<table><thead><tr><th>Componente</th><th>Nota/conceito</th><th>Faltas</th><th>Carga horária</th></tr></thead><tbody>@forelse($h['subjects'] as $s)<tr><td>{{ $s['name'] }}</td><td>{{ $s['score']??'—' }}</td><td>{{ $s['absences']??'—' }}</td><td>{{ $s['hours']??'—' }}</td></tr>@empty<tr><td colspan="4">Sem componentes registrados.</td></tr>@endforelse</tbody></table>
@empty<p>Nenhum histórico registrado nesta escola.</p>@endforelse
@else<p>Declaração baseada na situação cadastral acima, sem atestar frequência, conclusão de curso ou aproveitamento não registrado.</p>@endif
<p>Data da consulta: {{ $data['date'] }}</p>
@if($code)<p class="code">Protocolo: {{ $code }}<br>SHA-256 do registro: {{ $digest }}<br>Conferência interna no SIGED mediante acesso autorizado.</p>@endif
<footer>Responsável pela secretaria escolar<br>Assinatura e identificação</footer>