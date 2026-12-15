<?php
declare(strict_types=1);
namespace GlpiPlugin\Demandas;

final class WorkScheduleForm
{
    private static function h(string $text): string { return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

    public static function fields(array $settings): void
    {
        echo "<div class='col-12 alert alert-info'>Controle auxiliar. Para mudar a jornada, informe a vigência e o motivo. A carga semanal resulta de (saída − entrada − intervalo) × dias selecionados. É possível cadastrar 40h, 42h, 44h ou outra carga acordada. Confirme o enquadramento com o responsável pelo ponto.</div>";
        $id=(int)($settings['schedule_id']??0);
        echo "<input type='hidden' name='schedule_id' value='{$id}'><input type='hidden' name='schedule_revision' value='".self::h((string)($settings['schedule_revision']??''))."'>";
        echo "<div class='col-12'><label class='form-label'>Operação na jornada</label><select class='form-select' name='schedule_action'><option value='new'>Cadastrar nova vigência / salvar demais dados</option><option value='edit_active'".($id===0?' disabled':'').">Editar vigência ativa</option></select><div class='form-hint'>Para corrigir a jornada ativa, informe a data de aplicação e o motivo. Para editar a anterior, ativar, desativar, remover ou ajustar o término, use Gerenciar vigências. Alterações que afetariam dias registrados são bloqueadas para preservar os saldos.</div></div>";
        echo <<<'CSS'
<style>
.schedule-effective-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,2fr);grid-template-areas:"date-label reason-label" "date reason" "hint .";gap:.5rem 1rem;align-items:start}
.schedule-effective-grid .form-control{min-width:0;margin-top:0}
.schedule-effective-grid .form-label{margin:0}
@media(max-width:767px){.schedule-effective-grid{grid-template-columns:minmax(0,1fr);grid-template-areas:"date-label" "date" "hint" "reason-label" "reason"}}
</style>
CSS;
        echo "<div class='col-12'><div class='schedule-effective-grid'><label class='form-label' style='grid-area:date-label'>Início da vigência / alteração</label><label class='form-label' style='grid-area:reason-label'>Motivo da nova jornada</label><input style='grid-area:date' class='form-control' type='date' name='effective_from' min='2026-12-14' data-active-from='".self::h((string)($settings['schedule_from']??''))."'><input style='grid-area:reason' class='form-control' name='schedule_reason' maxlength='500' placeholder='Ex.: alteração interna da jornada para 40 horas semanais'><div class='form-hint' style='grid-area:hint'>Na transição, use 14/12/2026. Deixe vazio para salvar somente os demais dados, sem mudar a jornada.</div></div></div><div class='col-12'><label class='form-label'>Dias de trabalho</label><div class='d-flex flex-wrap gap-3'>";
        echo "<input type='hidden' name='working_days[]' value='0'>";
        $days=json_decode($settings['working_days_json'],true)?:[];
        foreach ([1=>'Segunda',2=>'Terça',3=>'Quarta',4=>'Quinta',5=>'Sexta',6=>'Sábado',7=>'Domingo'] as $day=>$name) {
            echo "<label class='form-check'><input class='form-check-input' type='checkbox' name='working_days[]' value='{$day}'".(in_array($day,$days,true)?' checked':'')."><span class='form-check-label'>{$name}</span></label>";
        }
        echo "</div></div><div class='col-12'><output class='schedule-preview fw-bold' aria-live='polite'></output></div>";
        echo <<<'JS'
<script>
(()=>{const form=document.currentScript.closest('form'),output=form.querySelector('.schedule-preview');
function preview(){const minutes=name=>{const parts=form.elements[name].value.split(':').map(Number);return parts[0]*60+parts[1];};const daily=minutes('work_end')-minutes('work_start')-Number(form.elements.lunch_minutes.value);const days=form.querySelectorAll('input[type=checkbox][name="working_days[]"]:checked').length;const format=n=>Math.floor(n/60)+'h'+String(n%60).padStart(2,'0')+'min';output.textContent=daily>0&&days?'Prévia do formulário (não salva): '+format(daily)+' por dia / '+format(daily*days)+' por semana.':'Confira os horários, o intervalo e os dias de trabalho.';}
form.elements.schedule_action.addEventListener('change',()=>{const field=form.elements.effective_from;if(form.elements.schedule_action.value==='edit_active'&&!field.value)field.value=field.dataset.activeFrom>='2026-12-14'?field.dataset.activeFrom:'2026-12-14';});
form.addEventListener('input',preview);preview();})();
</script>
JS;
    }

    public static function load(array $settings): array
    {
        $minutes=static fn($t)=>(int)substr($t,0,2)*60+(int)substr($t,3,2);
        $days=json_decode($settings['working_days_json'],true)?:[];
        $daily=max(0,$minutes($settings['work_end'])-$minutes($settings['work_start'])-(int)$settings['lunch_minutes']);
        $names=[1=>'Seg',2=>'Ter',3=>'Qua',4=>'Qui',5=>'Sex',6=>'Sáb',7=>'Dom'];
        return ['daily'=>$daily,'weekly'=>$daily*count($days),'days'=>implode(', ',array_map(static fn($d)=>$names[$d]??'?', $days))];
    }

    private static function duration(int $minutes): string
    {
        return intdiv($minutes,60).'h'.sprintf('%02dmin',$minutes%60);
    }

    public static function summary(array $settings, array $rows): void
    {
        $active=WorkSchedule::active($rows,date('Y-m-d'));
        $load=self::load($settings);
        $title=$active?'Jornada ativa salva':'Nenhuma vigência ativa hoje — valores de referência';
        $start=$active&&$active['effective_from']!==WorkSchedule::BASELINE?date('d/m/Y',strtotime($active['effective_from'])):'início original não registrado';
        $end=$active&&$active['effective_until']?date('d/m/Y',strtotime($active['effective_until'].' -1 day')):'sem término definido';
        $message=$active?'Início: '.$start.' · Fim: '.$end.'. Alterações nos formulários só valem após salvar. Confira as datas e informe o motivo do ajuste.':'Não há período habilitado cobrindo hoje. Os horários acima são apenas referência. Ajuste as datas ou reative uma jornada em Gerenciar vigências antes de lançar novos registros.';
        echo "<div class='card mb-3 schedule-active-summary'><div class='card-body'><h3 class='h4'>{$title} — ".self::duration($load['weekly'])." por semana</h3><p class='mb-1'>".self::h(substr($settings['work_start'],0,5).' às '.substr($settings['work_end'],0,5))." · intervalo: ".(int)$settings['lunch_minutes']." min · ".self::duration($load['daily'])." de trabalho por dia · ".self::h($load['days']).".</p><p class='mb-0 text-muted'>".self::h($message)."</p></div></div>";
    }

    public static function history(array $rows): void
    {
        global $DB;
        $ids=[];foreach($rows as$row)foreach(['created_by','updated_by']as$field)if(!empty($row[$field]))$ids[]=(int)$row[$field];$ids=array_values(array_unique($ids));
        $names=[];
        if($ids)foreach($DB->request(['SELECT'=>['id','name','firstname','realname'],'FROM'=>'glpi_users','WHERE'=>['id'=>$ids]])as$user){
            $names[(int)$user['id']]=trim($user['firstname'].' '.$user['realname'])?:$user['name'];
        }
        $active=WorkSchedule::active($rows,date('Y-m-d'));
        echo "<details class='mb-3 schedule-history'><summary>Histórico de jornadas e próximas vigências</summary><div class='table-responsive'><table class='table'><thead><tr><th>Status</th><th>Início</th><th>Fim</th><th>Horários</th><th>Intervalo</th><th>Dias / carga semanal</th><th>Registro</th></tr></thead><tbody>";
        foreach ($rows as $i=>$row) {
            $s=json_decode($row['settings_json'],true,512,JSON_THROW_ON_ERROR);
            $legacy=$row['effective_from']===WorkSchedule::BASELINE;
            $from=$legacy?'Não registrado (configuração anterior)':date('d/m/Y',strtotime($row['effective_from']));
            $to=!empty($row['effective_to'])?date('d/m/Y',strtotime($row['effective_to'])):'Sem término definido';
            $isActive=$active&&(int)$active['id']===(int)$row['id'];
            $status=!empty($row['is_removed'])?'Removida':(isset($row['is_enabled'])&&!$row['is_enabled']?'Desativada':($isActive?'Ativa':($row['effective_from']>date('Y-m-d')?'Programada':'Inativa')));
            $color=$isActive?'green':($status==='Programada'?'blue':'secondary');
            $load=self::load($s);
            $author=(int)$row['created_by']===0?'Migração automática — autor original não registrado':($names[(int)$row['created_by']]??'Usuário não disponível (ID '.(int)$row['created_by'].')');
            $last=!empty($row['updated_by'])?'<br><small>'.self::h('Última alteração: '.($names[(int)$row['updated_by']]??'Usuário não disponível').' · '.(string)$row['date_mod']).'</small>':'';
            echo "<tr><td><span class='badge bg-{$color}-lt'>{$status}</span>".($isActive&&$legacy&&WorkSchedule::blocked($rows,date('Y-m-d'))?"<div class='small text-warning'>Nova vigência obrigatória</div>":'').'</td><td>'.self::h($from).'</td><td>'.self::h($to).'</td><td>'.self::h(substr($s['work_start'],0,5).' às '.substr($s['work_end'],0,5)).'</td><td>'.(int)$s['lunch_minutes'].' min</td><td>'.self::h($load['days']).' / '.self::duration($load['weekly']).'</td><td>'.self::h($row['reason']).'<br><small>'.self::h($author).' · '.self::h((string)$row['date_creation']).'</small>'.$last.'</td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
}
