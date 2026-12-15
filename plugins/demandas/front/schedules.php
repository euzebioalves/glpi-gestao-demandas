<?php
declare(strict_types=1);
use GlpiPlugin\Demandas\TimeAccess;
use GlpiPlugin\Demandas\TimeManagementService;
use GlpiPlugin\Demandas\WorkSchedule;
use GlpiPlugin\Demandas\WorkScheduleForm;

Session::checkLoginUser();
global $DB;
$target=(int)($_GET['users_id']??Session::getLoginUserID());TimeAccess::checkSettings($target);
$service=new TimeManagementService();$rows=$service->scheduleHistory($target);$user=new User();$user->getFromDB($target);
function scheduleH(string $s):string{return htmlspecialchars($s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
Html::header('Gerenciar vigências',$_SERVER['PHP_SELF'],'management',GlpiPlugin\Demandas\WorkforceHub::class);
echo "<div class='container-xl py-3'><div class='d-flex flex-wrap justify-content-between gap-3 mb-3'><div><h1 class='h2'><i class='ti ti-calendar-cog me-2'></i>Gerenciar vigências</h1><p class='text-muted'>".scheduleH($user->getName())."</p></div><a class='btn btn-outline-secondary align-self-start' href='/plugins/demandas/front/timeclock.php?users_id={$target}'>Voltar ao ponto</a></div>";
echo "<div class='alert alert-info'>Os saldos históricos são preservados: uma alteração que afetaria dias com ponto ou ausência será bloqueada. Você pode editar vigências anteriores, desativar uma jornada, reativar outra e ajustar seu término. Não são permitidos períodos habilitados sobrepostos. Para registrar ponto, a data deve estar dentro de um período válido; para excluir marcações, a jornada do dia também deve ser a vigente hoje.</div>";
WorkScheduleForm::summary($service->settingsAt($target,date('Y-m-d')),$rows);
$active=WorkSchedule::active($rows,date('Y-m-d'));
$latest=null;foreach($rows as$row)if(!$row['is_removed'])$latest=(int)$row['id'];
$modals=[];
$authorIds=[];foreach($rows as$row)foreach(['created_by','updated_by']as$field)if(!empty($row[$field]))$authorIds[]=(int)$row[$field];
$authors=[];if($authorIds)foreach($DB->request(['SELECT'=>['id','name','firstname','realname'],'FROM'=>'glpi_users','WHERE'=>['id'=>array_values(array_unique($authorIds))]])as$author)$authors[(int)$author['id']]=trim($author['firstname'].' '.$author['realname'])?:$author['name'];
echo "<div class='card'><div class='card-header'><h2 class='card-title'><i class='ti ti-calendar me-2' aria-hidden='true'></i>Histórico de vigências</h2><span class='badge bg-secondary-lt ms-auto'>".count($rows)." vigência(s)</span></div><div class='table-responsive'><table class='table table-striped table-hover table-vcenter mb-0 schedule-history schedule-grid'><caption class='visually-hidden'>Vigências de jornada e ações disponíveis para o colaborador</caption><thead><tr><th scope='col'>Status</th><th scope='col'>Início</th><th scope='col'>Fim</th><th scope='col'>Jornada</th><th scope='col'>Dias / carga semanal</th><th scope='col'>Registro</th><th scope='col'>Ações</th></tr></thead><tbody>";
foreach(array_reverse($rows)as$row){
    $id=(int)$row['id'];$legacy=$row['effective_from']===WorkSchedule::BASELINE;
    $s=json_decode($row['settings_json'],true,512,JSON_THROW_ON_ERROR);$load=WorkScheduleForm::load($s);
    $title=$legacy?'Configuração anterior':('Vigência de '.date('d/m/Y',strtotime($row['effective_from'])));
    $status=$row['is_removed']?'Removida':(!$row['is_enabled']?'Desativada':($active&&(int)$active['id']===$id?'Ativa hoje':($row['effective_from']>date('Y-m-d')?'Programada':'Encerrada')));
    $color=$status==='Ativa hoje'?'green':($status==='Programada'?'blue':'secondary');
    $author=(int)$row['created_by']===0?'Migração automática — autor original não registrado':($authors[(int)$row['created_by']]??'Usuário não disponível');
    $last=!empty($row['updated_by'])?"<div class='text-muted small'>".scheduleH('Última alteração: '.($authors[(int)$row['updated_by']]??'Usuário não disponível').' · '.(string)$row['date_mod'])."</div>":'';
    echo "<tr data-schedule-id='{$id}'><td><span class='badge bg-{$color}-lt'>{$status}</span></td><td>".($legacy?"<span class='text-muted'>Não registrado<br>(configuração anterior)</span>":scheduleH(date('d/m/Y',strtotime($row['effective_from']))))."</td><td>".($row['effective_to']?scheduleH(date('d/m/Y',strtotime($row['effective_to']))):'Sem término definido')."</td><td><span class='text-nowrap'>".scheduleH(substr($s['work_start'],0,5).' às '.substr($s['work_end'],0,5))."</span><div class='text-muted small'>Intervalo: ".(int)$s['lunch_minutes']." min</div></td><td>".scheduleH($load['days'])."<div class='fw-bold'>".intdiv($load['weekly'],60).'h'.sprintf('%02d',$load['weekly']%60)."min / semana</div></td><td class='schedule-record'><span>".scheduleH((string)$row['reason'])."</span><div class='text-muted small'>".scheduleH($author.' · '.(string)$row['date_creation'])."</div>".$last."</td><td><div class='d-flex flex-wrap gap-1 schedule-actions'>";
    foreach(['edit'=>['Editar','edit','outline-primary',!$row['is_removed']],'activate'=>[$row['is_removed']?'Restaurar':'Ativar / reativar','player-play','outline-success',true],'deactivate'=>['Desativar','player-pause','outline-secondary',$row['is_enabled']&&!$row['is_removed']],'remove'=>['Remover','trash','outline-danger',!$legacy&&$latest===$id&&!$row['is_removed']]] as $operation=>[$label,$icon,$style,$allowed]){
        if($allowed)echo "<button type='button' class='btn btn-sm btn-{$style}' data-bs-toggle='modal' data-bs-target='#schedule-modal-{$id}' data-schedule-operation='{$operation}' data-schedule-label='".scheduleH($label)."' aria-label='".scheduleH($label.' — '.$title)."'><i class='ti ti-{$icon} me-1' aria-hidden='true'></i>".scheduleH($label)."</button>";
    }
    echo '</div></td></tr>';
    ob_start();
    echo "<div class='modal fade schedule-edit' data-schedule-id='{$id}' id='schedule-modal-{$id}' data-today='".date('Y-m-d')."' tabindex='-1' aria-labelledby='schedule-title-{$id}' aria-hidden='true'><div class='modal-dialog modal-lg modal-dialog-scrollable'><form method='post' action='/plugins/demandas/front/schedules.form.php' class='modal-content'><div class='modal-header'><h3 class='modal-title' id='schedule-title-{$id}'>".scheduleH($title)."</h3><button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Fechar'></button></div><div class='modal-body'><p class='text-muted schedule-operation-label'></p><div class='alert alert-warning schedule-period-warning d-none' role='status'><p class='schedule-period-message mb-2'></p><button type='button' class='btn btn-sm btn-outline-primary schedule-clear-end'>Retomar sem data de fim</button><div class='small mt-2'>Esta opção remove o término somente do formulário. Confira as datas e informe o motivo antes de confirmar. Alterações que afetariam dias registrados continuam bloqueadas.</div></div><input type='hidden' name='_glpi_csrf_token' value='".Session::getNewCSRFToken()."'><input type='hidden' name='users_id' value='{$target}'><input type='hidden' name='schedule_id' value='{$id}'><input type='hidden' name='schedule_revision' value='".scheduleH(WorkSchedule::revision($row))."'><div class='row g-3'>";
    echo "<div class='col-md-6'><label class='form-label' for='schedule-{$id}-from'>Início da vigência</label>";
    if($legacy)echo "<input type='hidden' name='effective_from' value='".WorkSchedule::BASELINE."'><input class='form-control' id='schedule-{$id}-from' value='Início original não registrado' readonly>";
    else echo "<input class='form-control' id='schedule-{$id}-from' type='date' name='effective_from' min='2026-12-14' value='".scheduleH($row['effective_from'])."' required>";
    echo "</div><div class='col-md-6'><label class='form-label' for='schedule-{$id}-to'>Fim da vigência</label><input class='form-control' id='schedule-{$id}-to' type='date' name='effective_to' value='".scheduleH((string)($row['effective_to']??''))."'><div class='form-hint'>Inclusive. Deixe vazio para não definir término. Uma jornada encerrada não libera registros depois desta data.</div></div>";
    foreach(['work_start'=>['Entrada','time',substr($s['work_start'],0,5)],'work_end'=>['Saída','time',substr($s['work_end'],0,5)],'lunch_minutes'=>['Intervalo (min)','number',(string)$s['lunch_minutes']],'tolerance_minutes'=>['Tolerância (min)','number',(string)$s['tolerance_minutes']]]as$field=>[$label,$type,$value])echo "<div class='col-sm-6 col-lg-3'><label class='form-label' for='schedule-{$id}-{$field}'>{$label}</label><input id='schedule-{$id}-{$field}' class='form-control' name='{$field}' type='{$type}' value='".scheduleH($value)."' required".($type==='number'?" min='0' max='".($field==='lunch_minutes'?360:60)."'":'')."></div>";
    echo "<div class='col-12'><label class='form-label'>Dias de trabalho</label><input type='hidden' name='working_days[]' value='0'><div class='d-flex flex-wrap gap-3'>";
    $days=json_decode($s['working_days_json'],true)?:[];foreach([1=>'Segunda',2=>'Terça',3=>'Quarta',4=>'Quinta',5=>'Sexta',6=>'Sábado',7=>'Domingo']as$d=>$label)echo "<label class='form-check'><input class='form-check-input' type='checkbox' name='working_days[]' value='{$d}'".(in_array($d,$days,true)?' checked':'')."><span class='form-check-label'>{$label}</span></label>";
    echo "</div></div><div class='col-12'><label class='form-label' for='schedule-{$id}-reason'>Motivo obrigatório</label><input id='schedule-{$id}-reason' class='form-control' name='schedule_reason' maxlength='500' required placeholder='Descreva a correção, ativação ou desativação'></div><div class='col-12'><p class='text-muted small'>Ativar respeita as datas informadas. Para retomar a jornada anterior hoje, ajuste seu fim e desative antes a jornada conflitante. Remover retira somente a vigência mais nova do uso; o histórico e os registros de ponto permanecem preservados.</p><div class='d-flex flex-wrap gap-2'>";
    echo "</div></div></div></div><div class='modal-footer'><button type='button' class='btn btn-outline-secondary' data-bs-dismiss='modal'>Cancelar</button><button class='btn btn-primary' name='schedule_operation' value='edit'>Salvar alterações</button></div></form></div></div>";
    $modals[]=ob_get_clean();
}
echo '</tbody></table></div></div>';
foreach($modals as$modal)echo $modal;
echo <<<'HTML'
<style>
.schedule-grid th{white-space:nowrap}.schedule-grid td{vertical-align:middle}.schedule-grid .schedule-record{min-width:180px;max-width:270px;overflow-wrap:anywhere}.schedule-actions{min-width:190px}.schedule-edit .modal-body{overflow-wrap:anywhere}.schedule-edit .modal-footer{flex-shrink:0}
</style>
<script>
document.querySelectorAll('.schedule-edit').forEach(modal=>{
    const end=modal.querySelector('[name=effective_to]');
    const from=modal.querySelector('[name=effective_from]');
    const warning=modal.querySelector('.schedule-period-warning');
    const clearEnd=modal.querySelector('.schedule-clear-end');
    function updatePeriod(){
        const activate=modal.querySelector('[name=schedule_operation]').value==='activate';
        const expired=end.value&&end.value<modal.dataset.today;
        const future=from.value>modal.dataset.today;
        warning.classList.toggle('d-none',!activate||(!expired&&!future));
        clearEnd.classList.toggle('d-none',!expired||future);
        modal.querySelector('.schedule-period-message').textContent=expired?'Esta vigência já terminou. Apenas reativá-la mantém a data de fim e não libera o ponto de hoje. Para retomá-la, ajuste o fim para hoje ou uma data posterior, ou use a opção abaixo.':'Esta vigência começa no futuro. A ativação não libera lançamentos anteriores ao início informado.';
    }
    end.addEventListener('input',updatePeriod);from.addEventListener('input',updatePeriod);
    clearEnd.addEventListener('click',()=>{end.value='';updatePeriod();end.focus();});
    modal.addEventListener('show.bs.modal',event=>{
        modal.querySelector('form').reset();
        const trigger=event.relatedTarget;
        const operation=trigger?.dataset.scheduleOperation||'edit';
        const label=trigger?.dataset.scheduleLabel||'Editar';
        const submit=modal.querySelector('[name=schedule_operation]');
        submit.value=operation;
        submit.textContent=operation==='edit'?'Salvar alterações':'Confirmar: '+label;
        submit.className='btn '+(operation==='remove'?'btn-danger':'btn-primary');
        modal.querySelector('.schedule-operation-label').textContent=label+' — confira os dados e informe o motivo para confirmar.';
        updatePeriod();
    });
});
</script>
HTML;
echo '</div>';Html::footer();
