<?php
declare(strict_types=1);
Session::checkLoginUser();
if($_SERVER['REQUEST_METHOD']!=='POST')throw new Glpi\Exception\Http\BadRequestHttpException();
$target=(int)($_POST['users_id']??Session::getLoginUserID());
GlpiPlugin\Demandas\TimeAccess::checkSettings($target);
try{
    (new GlpiPlugin\Demandas\TimeManagementService())->manageSchedule($target,(string)($_POST['schedule_operation']??''),(int)($_POST['schedule_id']??0),(string)($_POST['schedule_revision']??''),$_POST);
    $message='Vigência atualizada. Os registros e os saldos históricos foram preservados.';
    if(($_POST['schedule_operation']??'')==='activate'){
        $rows=(new GlpiPlugin\Demandas\TimeManagementService())->scheduleHistory($target);
        $active=GlpiPlugin\Demandas\WorkSchedule::active($rows,date('Y-m-d'));
        if(!$active||(int)$active['id']!==(int)($_POST['schedule_id']??0))$message='Vigência habilitada no período informado, mas não está vigente hoje. Confira as datas de início e fim; para retomar uma jornada encerrada, ajuste seu término. Os registros e saldos históricos foram preservados.';
    }
    Session::addMessageAfterRedirect($message,true,INFO);
}catch(Throwable $e){Session::addMessageAfterRedirect(GlpiPlugin\Demandas\IntegrationSecurity::html($e),true,ERROR);}
Html::redirect('/plugins/demandas/front/schedules.php?users_id='.$target);
