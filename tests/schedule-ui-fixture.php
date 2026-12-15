<?php
declare(strict_types=1);
if(getenv('GLPI_DB_HOST')!=='demandas-test-021-db')throw new RuntimeException('Somente banco descartável.');
require '/var/www/glpi/vendor/autoload.php';(new Glpi\Kernel\Kernel('production',false))->boot();global $DB;
$input=json_decode(stream_get_contents(STDIN),true,512,JSON_THROW_ON_ERROR);
$role=($input['profile_role']??'admin')==='internal'?'internal':'admin';
$admin=$DB->request(['FROM'=>'glpi_users','WHERE'=>['name'=>'security-'.$role]])->current();
$association=$DB->request(['FROM'=>'glpi_profiles_users','WHERE'=>['users_id'=>(int)$admin['id']],'LIMIT'=>1])->current();
if(!$association)throw new RuntimeException('Prepare os perfis sintéticos.');
$login='schedule-ui-'.bin2hex(random_bytes(6));$user=new User();$id=(int)$user->add(['name'=>$login,'password'=>$input['password'],'password2'=>$input['password'],'is_active'=>1,'profiles_id'=>(int)$association['profiles_id'],'entities_id'=>0]);
if(!$id)throw new RuntimeException('Fixture não criado.');
$DB->delete('glpi_profiles_users',['users_id'=>$id]);
$pu=new Profile_User();$pu->add(['users_id'=>$id,'profiles_id'=>(int)$association['profiles_id'],'entities_id'=>0,'is_recursive'=>0]);
$DB->update('glpi_users',['profiles_id'=>(int)$association['profiles_id'],'entities_id'=>0],['id'=>$id]);
\GlpiPlugin\Demandas\WorkSchedule::seed($id,(new \GlpiPlugin\Demandas\TimeManagementService())->settings($id));
$_SESSION['glpiID']=$id;$_SESSION['glpiactiveentities']=[0];$_SESSION['glpiactiveentities_string']='0';
$_SESSION['glpiactiveprofile']=['interface'=>'central',\GlpiPlugin\Demandas\Profile::VIEW_TIME_PORTAL=>READ,\GlpiPlugin\Demandas\Profile::VIEW_OWN_ATTENDANCE=>READ];
if(!empty($input['schedule_from']))(new \GlpiPlugin\Demandas\TimeManagementService())->saveSettings($id,['work_start'=>'08:00','work_end'=>'18:00','lunch_minutes'=>120,'tolerance_minutes'=>5,'working_days'=>[1,2,3,4,5],'effective_from'=>$input['schedule_from'],'schedule_reason'=>'QA vigência de testes']);
if(!empty($input['historic_punch']))$DB->insert('glpi_plugin_demandas_punches',['users_id'=>$id,'punch_at'=>'2026-12-11 08:03:00','source'=>'manual','created_by'=>$id]);
if (!empty($input['legacy_punch'])) {
    $DB->insert('glpi_plugin_demandas_punches',['users_id'=>$id,'punch_at'=>'2026-12-14 08:03:00','source'=>'manual','created_by'=>$id,'note'=>'QA anterior à atualização']);
    $DB->insert('glpi_plugin_demandas_absences',['users_id'=>$id,'absence_date'=>'2026-12-09','kind'=>'unjustified','minutes'=>480,'is_full_day'=>1,'reason'=>'QA ausência integral','created_by'=>$id]);
}
echo json_encode(['id'=>$id,'login'=>$login,'schedules'=>array_map(static fn($r)=>['id'=>(int)$r['id'],'from'=>$r['effective_from']],\GlpiPlugin\Demandas\WorkSchedule::rows($id))]);
