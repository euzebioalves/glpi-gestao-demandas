<?php
declare(strict_types=1);
namespace GlpiPlugin\Demandas;

final class WorkScheduleForm
{
    private static function h(string $text): string { return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

    public static function fields(array $settings): void
    {
        echo "<div class='col-12 alert alert-info'>Controle auxiliar. Para mudar a jornada, informe a vigência e o motivo. A carga semanal resulta de (saída − entrada − intervalo) × dias selecionados. É possível cadastrar 40h, 42h, 44h ou outra carga acordada. Confirme o enquadramento com o responsável pelo ponto.</div>";
        echo "<div class='col-md-4'><label class='form-label'>Início da nova vigência</label><input class='form-control' type='date' name='effective_from' min='2026-12-14'><div class='form-hint'>Na transição, use 14/12/2026. Deixe vazio para salvar somente os demais dados, sem mudar a jornada.</div></div>";
        echo "<div class='col-md-8'><label class='form-label'>Motivo da nova jornada</label><input class='form-control' name='schedule_reason' maxlength='500' placeholder='Ex.: alteração interna da jornada para 40 horas semanais'></div><div class='col-12'><label class='form-label'>Dias de trabalho</label><div class='d-flex flex-wrap gap-3'>";
        echo "<input type='hidden' name='working_days[]' value='0'>";
        $days=json_decode($settings['working_days_json'],true)?:[];
        foreach ([1=>'Segunda',2=>'Terça',3=>'Quarta',4=>'Quinta',5=>'Sexta',6=>'Sábado',7=>'Domingo'] as $day=>$name) {
            echo "<label class='form-check'><input class='form-check-input' type='checkbox' name='working_days[]' value='{$day}'".(in_array($day,$days,true)?' checked':'')."><span class='form-check-label'>{$name}</span></label>";
        }
        echo "</div></div><div class='col-12'><output class='schedule-preview fw-bold' aria-live='polite'></output></div>";
        echo <<<'JS'
<script>
(()=>{const form=document.currentScript.closest('form'),output=form.querySelector('.schedule-preview');
function preview(){const minutes=name=>{const parts=form.elements[name].value.split(':').map(Number);return parts[0]*60+parts[1];};const daily=minutes('work_end')-minutes('work_start')-Number(form.elements.lunch_minutes.value);const days=form.querySelectorAll('input[type=checkbox][name="working_days[]"]:checked').length;const format=n=>Math.floor(n/60)+'h'+String(n%60).padStart(2,'0')+'min';output.textContent=daily>0&&days?'Carga prevista: '+format(daily)+' por dia / '+format(daily*days)+' por semana.':'Confira os horários, o intervalo e os dias de trabalho.';}
form.addEventListener('input',preview);preview();})();
</script>
JS;
    }

    public static function history(array $rows): void
    {
        echo "<details class='mb-3'><summary>Histórico de jornadas e próximas vigências</summary><div class='table-responsive'><table class='table'><thead><tr><th>Vigência</th><th>Horários</th><th>Intervalo</th><th>Dias / carga semanal</th><th>Registro</th></tr></thead><tbody>";
        foreach ($rows as $i=>$row) {
            $s=json_decode($row['settings_json'],true,512,JSON_THROW_ON_ERROR);
            $from=$row['effective_from']===WorkSchedule::BASELINE?'Configuração anterior':self::h(date('d/m/Y',strtotime($row['effective_from'])));
            $to=isset($rows[$i+1])?date('d/m/Y',strtotime($rows[$i+1]['effective_from'].' -1 day')):'sem término definido';
            $minutes=static fn($t)=>(int)substr($t,0,2)*60+(int)substr($t,3,2);
            $days=json_decode($s['working_days_json'],true)?:[];
            $weekly=max(0,$minutes($s['work_end'])-$minutes($s['work_start'])-(int)$s['lunch_minutes'])*count($days);
            $names=[1=>'Seg',2=>'Ter',3=>'Qua',4=>'Qui',5=>'Sex',6=>'Sáb',7=>'Dom'];
            $labels=array_map(static fn($d)=>$names[$d]??'?', $days);
            echo '<tr><td>'.$from.' até '.self::h($to).'</td><td>'.self::h(substr($s['work_start'],0,5).' às '.substr($s['work_end'],0,5)).'</td><td>'.(int)$s['lunch_minutes'].' min</td><td>'.self::h(implode(', ',$labels)).' / '.intdiv($weekly,60).'h'.sprintf('%02d',$weekly%60).'</td><td>'.self::h($row['reason']).'<br><small>Autor ID '.(int)$row['created_by'].' · '.self::h((string)$row['date_creation']).'</small></td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
}
