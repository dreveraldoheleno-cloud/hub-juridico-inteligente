<?php
/**
 * Hub Jurídico — Módulo Profissional
 * Arquivo: hj-profissional.php
 */
defined('ABSPATH') || exit;

define('HJ_PLANS',[
    'basico'       =>['label'=>'Básico',       'price'=>'R$ 49/mês',  'color'=>'#6b7280','features'=>['processos'=>20,'clientes'=>10,'ia'=>true,'financeiro'=>false,'kanban'=>false,'relatorios'=>false,'horas'=>false,'crm'=>false]],
    'profissional' =>['label'=>'Profissional', 'price'=>'R$ 99/mês',  'color'=>'#2d6a9f','features'=>['processos'=>200,'clientes'=>100,'ia'=>true,'financeiro'=>true,'kanban'=>true,'relatorios'=>true,'horas'=>true,'crm'=>false]],
    'premium'      =>['label'=>'Premium',      'price'=>'R$ 179/mês', 'color'=>'#7c3aed','features'=>['processos'=>-1,'clientes'=>-1,'ia'=>true,'financeiro'=>true,'kanban'=>true,'relatorios'=>true,'horas'=>true,'crm'=>true]],
]);

function hjp_plan():string{return get_option('hj_plano','profissional');}
function hjp_can(string $f):bool{return HJ_PLANS[hjp_plan()]['features'][$f]??false;}
function hjp_paywall(string $feature,string $min='profissional'):string{
    if(hjp_can($feature)) return '';
    return '<div style="text-align:center;padding:50px 20px;background:#f9fafb;border:2px dashed #d1d5db;border-radius:10px"><div style="font-size:48px;margin-bottom:14px">🔒</div><h3>Recurso do Plano '.ucfirst($min).'</h3><p style="color:#6b7280;margin-bottom:18px">Faça upgrade para desbloquear esta funcionalidade.</p><a href="'.admin_url('admin.php?page=hjp-plans').'" class="hj-btn">Ver Planos →</a></div>';
}

add_action('init','hjp_register');
function hjp_register(){
    foreach(['hj_lancamento'=>['Lançamentos','Lançamento'],'hj_tarefa'=>['Tarefas','Tarefa'],'hj_lead'=>['Leads/CRM','Lead'],'hj_hora'=>['Horas','Hora']] as $slug=>[$plural,$sing])
        register_post_type($slug,['labels'=>['name'=>$plural,'singular_name'=>$sing],'public'=>false,'show_ui'=>true,'show_in_menu'=>false,'supports'=>['title','editor','custom-fields']]);
    foreach([['Gestão Financeira','hj-financeiro','[hj_financeiro]'],['Kanban de Tarefas','hj-kanban','[hj_kanban]'],['CRM & Atendimento','hj-crm','[hj_crm]'],['Relatórios','hj-relatorios','[hj_relatorios]'],['Apontamento de Horas','hj-horas','[hj_horas]']] as [$t,$s,$c])
        if(!get_page_by_path($s)) wp_insert_post(['post_title'=>$t,'post_name'=>$s,'post_content'=>$c,'post_status'=>'publish','post_type'=>'page']);
}

add_shortcode('hub_juridico','hjp_sc_dashboard_pro');
add_shortcode('hj_financeiro','hjp_sc_financeiro');
add_shortcode('hj_kanban','hjp_sc_kanban');
add_shortcode('hj_crm','hjp_sc_crm');
add_shortcode('hj_relatorios','hjp_sc_relatorios');
add_shortcode('hj_horas','hjp_sc_horas');

foreach(['save_lancamento','get_lancamentos','delete_lancamento','save_tarefa','get_tarefas','move_tarefa','delete_tarefa','save_lead','get_leads','update_lead_stage','save_hora','get_horas','delete_hora','get_dashboard_stats','get_financeiro_stats','get_relatorio_data'] as $a)
    add_action("wp_ajax_hjp_{$a}","hjp_{$a}");

add_action('admin_menu','hjp_admin_menus');
function hjp_admin_menus(){
    add_submenu_page('hub-juridico','Financeiro','💰 Financeiro','manage_options','hjp-fin',function(){echo '<div class="wrap"><h1>💰 Financeiro</h1><a href="'.home_url('/hj-financeiro').'" target="_blank" class="button button-primary">Abrir ↗</a></div>';});
    add_submenu_page('hub-juridico','Kanban','📋 Kanban','manage_options','hjp-kanban',function(){echo '<div class="wrap"><h1>📋 Kanban</h1><a href="'.home_url('/hj-kanban').'" target="_blank" class="button button-primary">Abrir ↗</a></div>';});
    add_submenu_page('hub-juridico','CRM','🎯 CRM','manage_options','hjp-crm',function(){echo '<div class="wrap"><h1>🎯 CRM</h1><a href="'.home_url('/hj-crm').'" target="_blank" class="button button-primary">Abrir ↗</a></div>';});
    add_submenu_page('hub-juridico','Relatórios','📊 Relatórios','manage_options','hjp-rel',function(){echo '<div class="wrap"><h1>📊 Relatórios</h1><a href="'.home_url('/hj-relatorios').'" target="_blank" class="button button-primary">Abrir ↗</a></div>';});
    add_submenu_page('hub-juridico','Planos','🔑 Planos','manage_options','hjp-plans','hjp_admin_plans');
    add_submenu_page('hub-juridico','Onboarding','🚀 Onboarding','manage_options','hjp-onboard','hjp_admin_onboard');
}

function hjp_save_lancamento(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$d=array_map('sanitize_text_field',$_POST['lancamento']??[]);$id=wp_insert_post(['post_title'=>$d['descricao'],'post_type'=>'hj_lancamento','post_status'=>'publish','post_author'=>get_current_user_id()]);foreach(['tipo','categoria','valor','data','processo','cliente','status','obs'] as $f)update_post_meta($id,"hjf_{$f}",$d[$f]??'');wp_send_json_success(['id'=>$id,'msg'=>'Salvo!']);}

function hjp_get_lancamentos(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$args=['post_type'=>'hj_lancamento','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish','meta_key'=>'hjf_data','orderby'=>'meta_value','order'=>'DESC'];if(!empty($_POST['mes'])){$args['meta_query']=[['key'=>'hjf_data','value'=>sanitize_text_field($_POST['mes']),'compare'=>'LIKE']];}$q=new WP_Query($args);$out=[];$tot_rec=$tot_des=0;foreach($q->posts as $p){$v=(float)get_post_meta($p->ID,'hjf_valor',true);$t=get_post_meta($p->ID,'hjf_tipo',true);if($t==='receita')$tot_rec+=$v;else $tot_des+=$v;$out[]=['id'=>$p->ID,'descricao'=>$p->post_title,'tipo'=>$t,'categoria'=>get_post_meta($p->ID,'hjf_categoria',true),'valor'=>$v,'data'=>get_post_meta($p->ID,'hjf_data',true),'processo'=>get_post_meta($p->ID,'hjf_processo',true),'cliente'=>get_post_meta($p->ID,'hjf_cliente',true),'status'=>get_post_meta($p->ID,'hjf_status',true)];}wp_send_json_success(['lancamentos'=>$out,'total_receitas'=>$tot_rec,'total_despesas'=>$tot_des,'saldo'=>$tot_rec-$tot_des]);}

function hjp_delete_lancamento(){check_ajax_referer('hj_nonce','nonce');if(!current_user_can('manage_options'))wp_send_json_error(['msg'=>'Sem permissão']);wp_delete_post((int)($_POST['id']??0),true);wp_send_json_success(['msg'=>'Removido']);}

function hjp_get_financeiro_stats(){check_ajax_referer('hj_nonce','nonce');$q=new WP_Query(['post_type'=>'hj_lancamento','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);$meses=[];$cats_rec=[];$cats_des=[];foreach($q->posts as $p){$v=(float)get_post_meta($p->ID,'hjf_valor',true);$t=get_post_meta($p->ID,'hjf_tipo',true);$d=get_post_meta($p->ID,'hjf_data',true);$c=get_post_meta($p->ID,'hjf_categoria',true);$m=substr($d,0,7);if(!isset($meses[$m]))$meses[$m]=['rec'=>0,'des'=>0];if($t==='receita'){$meses[$m]['rec']+=$v;$cats_rec[$c]=($cats_rec[$c]??0)+$v;}else{$meses[$m]['des']+=$v;$cats_des[$c]=($cats_des[$c]??0)+$v;}}krsort($meses);arsort($cats_rec);arsort($cats_des);wp_send_json_success(['meses'=>array_slice($meses,0,6,true),'cats_rec'=>array_slice($cats_rec,0,5,true),'cats_des'=>array_slice($cats_des,0,5,true)]);}

function hjp_save_tarefa(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$d=array_map('sanitize_text_field',$_POST['tarefa']??[]);$id=isset($d['id'])&&$d['id']?(int)$d['id']:0;$post=['post_title'=>$d['titulo'],'post_type'=>'hj_tarefa','post_status'=>'publish','post_author'=>get_current_user_id()];if($id){$post['ID']=$id;wp_update_post($post);}else{$id=wp_insert_post($post);}foreach(['coluna','prioridade','processo','responsavel','prazo','descricao'] as $f)update_post_meta($id,"hjk_{$f}",$d[$f]??'');wp_send_json_success(['id'=>$id,'msg'=>'Salvo!']);}

function hjp_get_tarefas(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$q=new WP_Query(['post_type'=>'hj_tarefa','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);$cols=['backlog'=>[],'andamento'=>[],'revisao'=>[],'concluido'=>[]];foreach($q->posts as $p){$col=get_post_meta($p->ID,'hjk_coluna',true)?:'backlog';if(!isset($cols[$col]))$cols[$col]=[];$cols[$col][]=['id'=>$p->ID,'titulo'=>$p->post_title,'prioridade'=>get_post_meta($p->ID,'hjk_prioridade',true),'processo'=>get_post_meta($p->ID,'hjk_processo',true),'responsavel'=>get_post_meta($p->ID,'hjk_responsavel',true),'prazo'=>get_post_meta($p->ID,'hjk_prazo',true),'descricao'=>get_post_meta($p->ID,'hjk_descricao',true)];}wp_send_json_success(['colunas'=>$cols]);}

function hjp_move_tarefa(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);update_post_meta((int)$_POST['id'],'hjk_coluna',sanitize_text_field($_POST['coluna']));wp_send_json_success(['msg'=>'Movido!']);}

function hjp_delete_tarefa(){check_ajax_referer('hj_nonce','nonce');wp_delete_post((int)($_POST['id']??0),true);wp_send_json_success(['msg'=>'Removida']);}

function hjp_save_lead(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$d=array_map('sanitize_text_field',$_POST['lead']??[]);$id=wp_insert_post(['post_title'=>$d['nome'],'post_type'=>'hj_lead','post_status'=>'publish','post_author'=>get_current_user_id()]);foreach(['telefone','email','area','origem','estagio','valor_causa','obs','data_contato'] as $f)update_post_meta($id,"hjc_{$f}",$d[$f]??'');wp_send_json_success(['id'=>$id,'msg'=>'Lead salvo!']);}

function hjp_get_leads(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$q=new WP_Query(['post_type'=>'hj_lead','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);$estagios=['contato'=>[],'diagnostico'=>[],'proposta'=>[],'negociacao'=>[],'cliente'=>[],'perdido'=>[]];foreach($q->posts as $p){$e=get_post_meta($p->ID,'hjc_estagio',true)?:'contato';$estagios[$e][]=['id'=>$p->ID,'nome'=>$p->post_title,'telefone'=>get_post_meta($p->ID,'hjc_telefone',true),'email'=>get_post_meta($p->ID,'hjc_email',true),'area'=>get_post_meta($p->ID,'hjc_area',true),'origem'=>get_post_meta($p->ID,'hjc_origem',true),'valor_causa'=>get_post_meta($p->ID,'hjc_valor_causa',true),'data_contato'=>get_post_meta($p->ID,'hjc_data_contato',true)];}wp_send_json_success(['estagios'=>$estagios]);}

function hjp_update_lead_stage(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);update_post_meta((int)$_POST['id'],'hjc_estagio',sanitize_text_field($_POST['estagio']));wp_send_json_success(['msg'=>'Atualizado!']);}

function hjp_save_hora(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$d=array_map('sanitize_text_field',$_POST['hora']??[]);$id=wp_insert_post(['post_title'=>$d['descricao'],'post_type'=>'hj_hora','post_status'=>'publish','post_author'=>get_current_user_id()]);foreach(['processo','cliente','data','minutos','tipo','faturavel','valor_hora'] as $f)update_post_meta($id,"hjh_{$f}",$d[$f]??'');wp_send_json_success(['id'=>$id,'msg'=>'Horas registradas!']);}

function hjp_get_horas(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$q=new WP_Query(['post_type'=>'hj_hora','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish','meta_key'=>'hjh_data','orderby'=>'meta_value','order'=>'DESC']);$out=[];$tot_min=0;$tot_fat=0;foreach($q->posts as $p){$min=(int)get_post_meta($p->ID,'hjh_minutos',true);$fat=get_post_meta($p->ID,'hjh_faturavel',true)==='1';$vh=(float)get_post_meta($p->ID,'hjh_valor_hora',true);$tot_min+=$min;if($fat)$tot_fat+=($min/60)*$vh;$out[]=['id'=>$p->ID,'descricao'=>$p->post_title,'processo'=>get_post_meta($p->ID,'hjh_processo',true),'cliente'=>get_post_meta($p->ID,'hjh_cliente',true),'data'=>get_post_meta($p->ID,'hjh_data',true),'minutos'=>$min,'tipo'=>get_post_meta($p->ID,'hjh_tipo',true),'faturavel'=>$fat,'valor_hora'=>$vh,'valor_total'=>number_format(($min/60)*$vh,2,',','.')]; }wp_send_json_success(['horas'=>$out,'total_horas'=>floor($tot_min/60),'total_min'=>$tot_min%60,'total_faturavel'=>number_format($tot_fat,2,',','.')]);}

function hjp_delete_hora(){check_ajax_referer('hj_nonce','nonce');wp_delete_post((int)($_POST['id']??0),true);wp_send_json_success(['msg'=>'Removido']);}

function hjp_get_dashboard_stats(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$uid=get_current_user_id();$stats=[];foreach(['hj_processo','hj_cliente','hj_prazo','hj_lancamento','hj_tarefa','hj_lead','hj_hora'] as $pt)$stats[$pt]=(int)(new WP_Query(['post_type'=>$pt,'posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish','fields'=>'ids']))->found_posts;$mes=date('Y-m');$q=new WP_Query(['post_type'=>'hj_lancamento','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish','meta_query'=>[['key'=>'hjf_data','value'=>$mes,'compare'=>'LIKE']]]);$rec=$des=0;foreach($q->posts as $p){$v=(float)get_post_meta($p->ID,'hjf_valor',true);$t=get_post_meta($p->ID,'hjf_tipo',true);if($t==='receita')$rec+=$v;else $des+=$v;}$today=date('Y-m-d');$q2=new WP_Query(['post_type'=>'hj_prazo','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish','meta_key'=>'hj_data_limite','orderby'=>'meta_value','order'=>'ASC']);$urg=$venc=0;foreach($q2->posts as $p){$dl=get_post_meta($p->ID,'hj_data_limite',true);if(!$dl)continue;$dias=(int)ceil((strtotime($dl)-strtotime($today))/86400);if($dias<0)$venc++;elseif($dias<=5)$urg++;}$q3=new WP_Query(['post_type'=>'hj_lead','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish']);$leads_est=[];foreach($q3->posts as $p){$e=get_post_meta($p->ID,'hjc_estagio',true)?:'contato';$leads_est[$e]=($leads_est[$e]??0)+1;}wp_send_json_success(['counts'=>$stats,'financeiro'=>['receitas'=>$rec,'despesas'=>$des,'saldo'=>$rec-$des],'prazos'=>['urgentes'=>$urg,'vencidos'=>$venc],'leads'=>$leads_est]);}

function hjp_get_relatorio_data(){check_ajax_referer('hj_nonce','nonce');if(!is_user_logged_in())wp_send_json_error(['msg'=>'Não autorizado']);$uid=get_current_user_id();$q=new WP_Query(['post_type'=>'hj_processo','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish']);$procs_status=[];$procs_tipo=[];$procs_comarca=[];foreach($q->posts as $p){$s=get_post_meta($p->ID,'hj_status',true)?:'indefinido';$t=get_post_meta($p->ID,'hj_tipo',true)?:'outros';$c=get_post_meta($p->ID,'hj_comarca',true)?:'—';$procs_status[$s]=($procs_status[$s]??0)+1;$procs_tipo[$t]=($procs_tipo[$t]??0)+1;$procs_comarca[$c]=($procs_comarca[$c]??0)+1;}arsort($procs_tipo);arsort($procs_comarca);$fin_mensal=[];for($i=5;$i>=0;$i--){$mes=date('Y-m',strtotime("-{$i} months"));$q2=new WP_Query(['post_type'=>'hj_lancamento','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish','meta_query'=>[['key'=>'hjf_data','value'=>$mes,'compare'=>'LIKE']]]);$r=$d=0;foreach($q2->posts as $p){$v=(float)get_post_meta($p->ID,'hjf_valor',true);$t=get_post_meta($p->ID,'hjf_tipo',true);if($t==='receita')$r+=$v;else $d+=$v;}$fin_mensal[$mes]=['rec'=>$r,'des'=>$d];}$q3=new WP_Query(['post_type'=>'hj_hora','posts_per_page'=>-1,'author'=>$uid,'post_status'=>'publish']);$horas_proc=[];foreach($q3->posts as $p){$proc=get_post_meta($p->ID,'hjh_processo',true)?:'Outros';$horas_proc[$proc]=($horas_proc[$proc]??0)+(int)get_post_meta($p->ID,'hjh_minutos',true);}arsort($horas_proc);$horas_proc=array_slice($horas_proc,0,5,true);wp_send_json_success(['procs_status'=>$procs_status,'procs_tipo'=>array_slice($procs_tipo,0,5,true),'procs_comarca'=>array_slice($procs_comarca,0,5,true),'fin_mensal'=>$fin_mensal,'horas_proc'=>$horas_proc]);}

function hjp_css():string{
    static $done=false; if($done) return ''; $done=true;
    $c=get_option('hj_primary_color','#5850ec');
    return <<<'HTML'
<style>
/* Dashboard Container & Grid Layout */
.hjp-dashboard-container {
    display: grid;
    grid-template-columns: 3.1fr 1.1fr;
    gap: 24px;
    margin-top: 10px;
}

.hjp-dashboard-left {
    display: flex;
    flex-direction: column;
}

.hjp-dashboard-right {
    display: flex;
    flex-direction: column;
}

/* 1. Top Stats Cards Bar */
.hjp-top-stats {
    display: flex;
    gap: 16px;
    margin-bottom: 24px;
}

.hjp-stat-card-pro {
    flex: 1;
    background: #ffffff;
    border-radius: 14px;
    padding: 18px 24px;
    display: flex;
    align-items: center;
    gap: 18px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.015);
    border: 1px solid #eaeaf4;
    transition: transform 0.25s, box-shadow 0.25s;
}

.hjp-stat-card-pro:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.03);
}

.hjp-stat-icon-circle {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 22px;
}

.card-blue .hjp-stat-icon-circle { background-color: #ebf3ff; color: #3b82f6; }
.card-orange .hjp-stat-icon-circle { background-color: #fff4eb; color: #f97316; }
.card-red .hjp-stat-icon-circle { background-color: #fef2f2; color: #ef4444; }

.hjp-stat-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.hjp-stat-title {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

.hjp-stat-value {
    font-size: 26px;
    font-weight: 800;
    color: #1e1b4b;
    line-height: 1;
}

/* 2. Filters Row */
.hjp-filters-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.hjp-filters-left {
    display: flex;
    gap: 12px;
}

.hjp-dropdown-select {
    display: flex;
    align-items: center;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 6px 14px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.01);
}

.hjp-dropdown-avatar {
    font-size: 12px;
    margin-right: 6px;
}

.hjp-dropdown-select select {
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    outline: none;
    cursor: pointer;
    padding-right: 8px;
    font-family: inherit;
}

.hjp-date-selector {
    display: flex;
    align-items: center;
    gap: 16px;
}

.hjp-date-range {
    font-size: 13px;
    font-weight: 600;
    color: #64748b;
}

.hjp-date-nav {
    display: flex;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 20px;
    padding: 2px;
    align-items: center;
}

.hjp-date-btn {
    border: none;
    background: transparent;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 12px;
    color: #64748b;
    border-radius: 50%;
    transition: background 0.2s;
}

.hjp-date-btn:hover {
    background-color: #f1f5f9;
    color: #1e293b;
}

.hjp-date-today-btn {
    border: none;
    background: #f1f5f9;
    border-radius: 14px;
    height: 28px;
    padding: 0 16px;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    cursor: pointer;
}

/* 3. Main Chart Card */
.hjp-main-chart-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.015);
    border: 1px solid #eaeaf4;
    margin-bottom: 24px;
}

.hjp-chart-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 16px;
}

.hjp-chart-header h3 {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: #1e1b4b;
}

.hjp-chart-legends {
    display: flex;
    gap: 16px;
}

.hjp-legend {
    display: flex;
    align-items: center;
    font-size: 12px;
    font-weight: 700;
    color: #64748b;
    gap: 6px;
}

.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.legend-dot.pink { background-color: #ef4444; }
.legend-dot.blue { background-color: #3b82f6; }
.legend-dot.cyan { background-color: #06b6d4; }

.hjp-chart-content {
    display: flex;
    gap: 24px;
}

.hjp-chart-stats-sidebar {
    width: 140px;
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.hjp-chart-stat-item {
    display: flex;
    flex-direction: column;
    border-bottom: 1px solid #f8fafc;
    padding-bottom: 12px;
}

.hjp-chart-stat-item:last-child {
    border-bottom: none;
}

.hjp-chart-stat-val {
    font-size: 28px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.1;
}

.hjp-chart-stat-val.text-purple {
    color: #5850ec;
}

.hjp-chart-stat-sub {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 600;
    margin-top: 2px;
}

.hjp-chart-stat-avg {
    font-size: 11px;
    color: #64748b;
    margin-top: 4px;
}

.hjp-chart-main-area {
    flex: 1;
    display: flex;
    flex-direction: column;
}

.hjp-svg-container {
    position: relative;
    width: 100%;
    height: 240px;
}

.hjp-chart-x-axis {
    display: flex;
    justify-content: space-between;
    padding: 12px 10px 0;
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
    border-top: 1px solid #f1f5f9;
}

.hjp-chart-tooltip {
    position: absolute;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 8px 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    z-index: 10;
    display: flex;
    flex-direction: column;
    gap: 4px;
    pointer-events: none;
}

.hjp-tooltip-title {
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 4px;
    margin-bottom: 2px;
}

.hjp-tooltip-item {
    display: flex;
    align-items: center;
    font-size: 11px;
    font-weight: 600;
    color: #475569;
    gap: 6px;
}

.hjp-chart-categories {
    width: 200px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    border-left: 1px solid #f1f5f9;
    padding-left: 20px;
}

.hjp-cat-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.hjp-cat-info {
    display: flex;
    flex-direction: column;
}

.hjp-cat-name {
    font-size: 13px;
    font-weight: 700;
    color: #475569;
}

.hjp-cat-total {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 500;
}

.hjp-cat-gauge {
    position: relative;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hjp-cat-gauge svg {
    position: absolute;
    left: 0;
    top: 0;
    transform: rotate(-90deg);
}

.hjp-gauge-pct {
    font-size: 9px;
    font-weight: 700;
    color: #475569;
    position: relative;
    z-index: 2;
}

/* 4. Bottom Cards Row */
.hjp-bottom-cards-row {
    display: flex;
    gap: 20px;
}

.hjp-bottom-card-half {
    flex: 1;
    background: #ffffff;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.015);
    border: 1px solid #eaeaf4;
    display: flex;
    flex-direction: column;
}

.hjp-card-header-pro {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}

.hjp-card-header-pro h3 {
    margin: 0;
    font-size: 14px;
    font-weight: 800;
    color: #1e1b4b;
}

.hjp-status-bar-container {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 10px;
}

.hjp-status-header {
    display: flex;
    justify-content: space-between;
    font-size: 13px;
    font-weight: 700;
    color: #475569;
}

.hjp-progress-track {
    height: 8px;
    background-color: #f1f5f9;
    border-radius: 4px;
    overflow: hidden;
}

.hjp-progress-fill {
    height: 100%;
    border-radius: 4px;
}

.flex-center {
    display: flex;
    align-items: center;
    justify-content: space-around;
    gap: 16px;
    flex: 1;
}

.hjp-donut-container {
    position: relative;
    width: 100px;
    height: 100px;
}

.hjp-donut-center {
    position: absolute;
    left: 50%;
    top: 50%;
    transform: translate(-50%, -50%);
    display: flex;
    flex-direction: column;
    align-items: center;
}

.hjp-donut-number {
    font-size: 18px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.1;
}

.hjp-donut-label {
    font-size: 10px;
    color: #94a3b8;
    font-weight: 600;
}

.hjp-donut-legends {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.hjp-donut-legend {
    display: flex;
    align-items: center;
    font-size: 12px;
    font-weight: 600;
    color: #64748b;
    gap: 8px;
}

/* 5. Calendar Widget */
.hjp-calendar-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.015);
    border: 1px solid #eaeaf4;
    margin-bottom: 20px;
}

.hjp-calendar-header {
    margin-bottom: 16px;
    text-align: left;
}

.hjp-calendar-title {
    font-size: 14px;
    font-weight: 800;
    color: #1e1b4b;
}

.hjp-calendar-days-grid {
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    gap: 6px;
    text-align: center;
}

.hjp-cal-day-head {
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    padding-bottom: 6px;
}

.hjp-cal-day-cell {
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%;
    cursor: pointer;
    transition: all 0.2s;
}

.hjp-cal-day-cell:hover:not(.empty):not(.active) {
    background-color: #f1f5f9;
}

.hjp-cal-day-cell.active {
    background-color: #5850ec;
    color: #ffffff;
    box-shadow: 0 4px 10px rgba(88, 80, 236, 0.35);
}

/* 6. Events & Tasks Widgets */
.hjp-events-card, .hjp-tasks-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.015);
    border: 1px solid #eaeaf4;
    margin-bottom: 20px;
}

.flex-between {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.ver-tudo-link {
    font-size: 12px;
    font-weight: 700;
    color: #5850ec;
    text-decoration: none;
    cursor: pointer;
}

.ver-tudo-link:hover {
    text-decoration: underline;
}

.hjp-events-list {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.hjp-event-item {
    background: #fffbf7;
    border: 1px solid #ffe8d6;
    border-radius: 10px;
    padding: 12px 16px;
    display: flex;
    align-items: center;
    gap: 12px;
}

.hjp-event-icon {
    font-size: 16px;
    color: #f97316;
}

.hjp-event-details {
    display: flex;
    flex-direction: column;
}

.hjp-event-title {
    font-size: 13px;
    font-weight: 700;
    color: #1e1b4b;
}

.hjp-event-time {
    font-size: 11px;
    color: #94a3b8;
    font-weight: 600;
}

.hjp-tasks-list-pro {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.hjp-task-item-pro {
    background: #ffffff;
    border: 1px solid #eaeaf4;
    border-radius: 10px;
    padding: 12px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    position: relative;
    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.01);
}

.hjp-task-marker {
    width: 4px;
    height: 36px;
    border-radius: 2px;
    position: absolute;
    left: 8px;
    top: 50%;
    transform: translateY(-50%);
}

.marker-green { background-color: #10b981; }
.marker-red { background-color: #ef4444; }
.marker-blue { background-color: #3b82f6; }
.marker-purple { background-color: #8b5cf6; }

.hjp-task-info-pro {
    flex: 1;
    padding-left: 6px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.hjp-task-title-pro {
    font-size: 13px;
    font-weight: 700;
    color: #1e293b;
    line-height: 1.4;
}

.hjp-task-meta-row {
    display: flex;
    align-items: center;
    gap: 8px;
}

.hjp-task-date-tag {
    font-size: 10px;
    font-weight: 700;
    padding: 2px 8px;
    border-radius: 4px;
    color: #ffffff;
}

.tag-orange { background-color: #f97316; }
.tag-red { background-color: #ef4444; }
.tag-green { background-color: #10b981; }
.tag-blue { background-color: #3b82f6; }

.hjp-task-case-tag {
    font-size: 11px;
    font-weight: 600;
    color: #94a3b8;
}

.hjp-task-avatar {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background-color: #f1f5f9;
    font-size: 11px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #64748b;
    font-weight: 700;
    border: 1px solid #e2e8f0;
}

/* Original Pro Styles (Retained for other pages) */
.hjp-dash-hero {
    background: linear-gradient(135deg, var(--hj-c), #3b82f6, #10b981);
    color: #ffffff;
    border-radius: var(--hj-r);
    padding: 36px 40px;
    margin-bottom: 32px;
    position: relative;
    overflow: hidden;
    box-shadow: 0 10px 25px -5px rgba(59, 130, 246, 0.25);
    display: none; /* Hide old simple hero */
}

.hjp-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.hjp-kpi {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 24px 20px;
    box-shadow: var(--hj-shadow);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.hjp-kpi:hover {
    transform: translateY(-4px);
    box-shadow: var(--hj-shadow-hover);
    border-color: #cbd5e1;
}

.hjp-kpi-val {
    font-size: 2.4em;
    font-weight: 800;
    color: var(--hj-c);
    line-height: 1.1;
    letter-spacing: -0.02em;
}

.hjp-kpi-label {
    font-size: 0.85em;
    color: var(--hj-text-light);
    font-weight: 600;
    margin-top: 6px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.hjp-kpi.green .hjp-kpi-val { color: #10b981; }
.hjp-kpi.red .hjp-kpi-val { color: #ef4444; }
.hjp-kpi.purple .hjp-kpi-val { color: #8b5cf6; }

.hjp-qa {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 10px;
    margin-bottom: 32px;
}

.hjp-qa-btn {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px 14px;
    text-align: center;
    text-decoration: none;
    color: var(--hj-text);
    font-size: 0.88em;
    font-weight: 600;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--hj-shadow);
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.hjp-qa-btn:hover {
    background: var(--hj-c);
    color: #ffffff;
    text-decoration: none;
    transform: translateY(-3px);
    box-shadow: var(--hj-shadow-hover);
}

.hjp-qa-btn div:first-child {
    font-size: 1.8em;
    transition: transform 0.2s;
}

.hjp-qa-btn:hover div:first-child {
    transform: scale(1.15);
}

.hjp-kanban {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
    min-height: 550px;
}

.hjp-kb-col {
    background: #f1f5f9;
    border-radius: var(--hj-r);
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.hjp-kb-col-head {
    font-weight: 700;
    font-size: 0.88em;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 2px solid rgba(0,0,0,0.04);
    padding-bottom: 10px;
}

.hjp-kb-count {
    background: rgba(0, 0, 0, 0.06);
    border-radius: 20px;
    padding: 3px 10px;
    font-size: 0.8em;
    font-weight: 700;
    color: #475569;
}

.hjp-kb-card {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px;
    cursor: grab;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    user-select: none;
    box-shadow: 0 2px 4px rgba(0,0,0,0.02);
}

.hjp-kb-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.05);
    border-color: #cbd5e1;
}

.hjp-kb-card.dragging {
    opacity: 0.4;
    cursor: grabbing;
}

.hjp-kb-card-title {
    font-weight: 700;
    font-size: 0.95em;
    margin-bottom: 8px;
    color: #0f172a;
    line-height: 1.4;
}

.hjp-kb-card-meta {
    font-size: 0.82em;
    color: var(--hj-text-light);
    line-height: 1.5;
}

.hjp-kb-drop {
    border: 2px dashed #cbd5e1;
    border-radius: 12px;
    min-height: 70px;
    transition: all 0.2s;
}

.hjp-kb-drop.over {
    border-color: var(--hj-c-light);
    background: rgba(59, 130, 246, 0.05);
}

.prio-alta { border-left: 4px solid #ef4444; }
.prio-media { border-left: 4px solid #f59e0b; }
.prio-baixa { border-left: 4px solid #10b981; }

.hjp-fin-charts {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-bottom: 32px;
}

.hjp-fin-chart {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 24px;
    box-shadow: var(--hj-shadow);
}

.hjp-fin-chart h4 {
    margin: 0 0 20px;
    font-size: 1.05em;
    font-weight: 700;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 10px;
}

.hjp-bar-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 12px;
    font-size: 0.88em;
    font-weight: 500;
}

.hjp-bar {
    height: 14px;
    border-radius: 4px;
    min-width: 6px;
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.hjp-bar.rec { background: linear-gradient(90deg, #10b981, #34d399); }
.hjp-bar.des { background: linear-gradient(90deg, #ef4444, #f87171); }

.hjp-funnel {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 10px;
    margin-bottom: 32px;
}

.hjp-funnel-stage {
    border-radius: 12px;
    padding: 16px 10px;
    text-align: center;
    min-height: 100px;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--hj-shadow);
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.hjp-funnel-stage:hover {
    transform: translateY(-4px);
    box-shadow: var(--hj-shadow-hover);
}

.hjp-fs-count {
    font-size: 2.2em;
    font-weight: 800;
    margin-bottom: 4px;
    letter-spacing: -0.02em;
}

.hjp-fs-label {
    font-size: 0.8em;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.hjp-timesheet {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.9em;
}

.hjp-timesheet th {
    background: #f8fafc;
    padding: 14px 16px;
    text-align: left;
    font-weight: 700;
    font-size: 0.8em;
    text-transform: uppercase;
    color: #475569;
    border-bottom: 2px solid #e2e8f0;
}

.hjp-timesheet td {
    padding: 12px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
}

.hjp-rel-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 24px;
}

.hjp-rel-card {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 24px;
    box-shadow: var(--hj-shadow);
}

.hjp-rel-card h4 {
    margin: 0 0 20px;
    font-size: 1.05em;
    font-weight: 700;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 10px;
}

.hjp-chart-bar-h {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.hjp-chart-row {
    display: grid;
    grid-template-columns: 110px 1fr 70px;
    align-items: center;
    gap: 12px;
    font-size: 0.88em;
    font-weight: 500;
}

.hjp-chart-fill {
    height: 16px;
    border-radius: 4px;
    background: linear-gradient(90deg, var(--hj-c), var(--hj-c-light));
    transition: width 0.6s cubic-bezier(0.4, 0, 0.2, 1);
}

.hjp-empty-state {
    text-align: center;
    padding: 50px 20px;
    color: var(--hj-text-light);
}

.hjp-empty-icon {
    font-size: 3.5em;
    margin-bottom: 14px;
    opacity: 0.5;
}

@media(max-width: 900px) {
    .hjp-kanban { grid-template-columns: repeat(2, 1fr); }
    .hjp-funnel { grid-template-columns: repeat(3, 1fr); }
    .hjp-fin-charts { grid-template-columns: 1fr; }
}

@media(max-width: 600px) {
    .hjp-kanban { grid-template-columns: 1fr; }
    .hjp-kpi-grid { grid-template-columns: 1fr 1fr; }
    .hjp-funnel { grid-template-columns: repeat(2, 1fr); }
}
</style>
HTML;
}

function hjp_sc_dashboard_pro():string{
    if(!is_user_logged_in()) return '<div class="hj-login-wall"><div class="hj-lw-icon">🔒</div><h2>Acesso Restrito</h2><a class="hj-btn" href="'.wp_login_url(get_permalink()).'">Fazer Login</a></div>';
    $user=wp_get_current_user();$name=get_option('hj_office_name','Hub Jurídico');$plan_label=HJ_PLANS[hjp_plan()]['label']??'Free';$plan_color=HJ_PLANS[hjp_plan()]['color']??'#6b7280';$base=home_url('/');
    ob_start(); echo hjp_css(); ?>
    <div class="hj-wrap">
        <div class="hjp-dashboard-container">
            <!-- Left Dashboard Column (75%) -->
            <div class="hjp-dashboard-left">
                <!-- Top Stats Cards Bar -->
                <div class="hjp-top-stats">
                    <div class="hjp-stat-card-pro card-blue">
                        <div class="hjp-stat-icon-circle">🖥️</div>
                        <div class="hjp-stat-info">
                            <span class="hjp-stat-title">Citações & Intimações</span>
                            <span class="hjp-stat-value" id="top-proc-cnt">363</span>
                        </div>
                    </div>
                    <div class="hjp-stat-card-pro card-orange">
                        <div class="hjp-stat-icon-circle">📅</div>
                        <div class="hjp-stat-info">
                            <span class="hjp-stat-title">Compromissos hoje</span>
                            <span class="hjp-stat-value" id="top-urg-cnt">1</span>
                        </div>
                    </div>
                    <div class="hjp-stat-card-pro card-red">
                        <div class="hjp-stat-icon-circle">📝</div>
                        <div class="hjp-stat-info">
                            <span class="hjp-stat-title">Tarefas atrasadas</span>
                            <span class="hjp-stat-value" id="top-venc-cnt">0</span>
                        </div>
                    </div>
                </div>

                <!-- Filters Row -->
                <div class="hjp-filters-row">
                    <div class="hjp-filters-left">
                        <div class="hjp-dropdown-select">
                            <span class="hjp-dropdown-avatar">👤</span>
                            <select id="dash-filter-meu">
                                <option value="meu">Meu</option>
                                <option value="todos">Todos</option>
                            </select>
                        </div>
                        <div class="hjp-dropdown-select">
                            <select id="dash-filter-periodo">
                                <option value="anual">Anual</option>
                                <option value="mensal">Mensal</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="hjp-date-selector">
                        <span class="hjp-date-range">01/01/2023 até 23/11/2023</span>
                        <div class="hjp-date-nav">
                            <button class="hjp-date-btn">&lt;</button>
                            <button class="hjp-date-today-btn">Hoje</button>
                            <button class="hjp-date-btn">&gt;</button>
                        </div>
                    </div>
                </div>

                <!-- Main Chart Card (Contratos Fechados) -->
                <div class="hjp-main-chart-card">
                    <div class="hjp-chart-header">
                        <h3>Contratos Fechados</h3>
                        <div class="hjp-chart-legends">
                            <span class="hjp-legend"><span class="legend-dot pink"></span>Casos</span>
                            <span class="hjp-legend"><span class="legend-dot blue"></span>Contratos Fechados</span>
                        </div>
                    </div>
                    
                    <div class="hjp-chart-content">
                        <!-- Key Stats Sidebar -->
                        <div class="hjp-chart-stats-sidebar">
                            <div class="hjp-chart-stat-item">
                                <span class="hjp-chart-stat-val" id="chart-contracts-val">21</span>
                                <span class="hjp-chart-stat-sub">Novos Contratos</span>
                                <span class="hjp-chart-stat-avg"><b>2</b> Média mês</span>
                            </div>
                            <div class="hjp-chart-stat-item">
                                <span class="hjp-chart-stat-val" id="chart-cases-val">88</span>
                                <span class="hjp-chart-stat-sub">Novos Casos</span>
                                <span class="hjp-chart-stat-avg"><b>8.2</b> Média mês</span>
                            </div>
                            <div class="hjp-chart-stat-item">
                                <span class="hjp-chart-stat-val text-purple">23.9 %</span>
                                <span class="hjp-chart-stat-sub">Conversão</span>
                            </div>
                        </div>
                        
                        <!-- Central Line Graphic (SVG) -->
                        <div class="hjp-chart-main-area">
                            <div class="hjp-svg-container">
                                <svg viewBox="0 0 600 220" preserveAspectRatio="none" style="width:100%; height:220px; overflow:visible;">
                                    <defs>
                                        <linearGradient id="grad-pink-dash" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#ef4444" stop-opacity="0.15" />
                                            <stop offset="100%" stop-color="#ef4444" stop-opacity="0" />
                                        </linearGradient>
                                        <linearGradient id="grad-blue-dash" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.15" />
                                            <stop offset="100%" stop-color="#3b82f6" stop-opacity="0" />
                                        </linearGradient>
                                    </defs>
                                    
                                    <!-- Horizontal Gridlines -->
                                    <line x1="0" y1="30" x2="600" y2="30" stroke="#f1f5f9" stroke-width="1" />
                                    <line x1="0" y1="80" x2="600" y2="80" stroke="#f1f5f9" stroke-width="1" />
                                    <line x1="0" y1="130" x2="600" y2="130" stroke="#f1f5f9" stroke-width="1" />
                                    <line x1="0" y1="180" x2="600" y2="180" stroke="#e2e8f0" stroke-width="1.5" />
                                    
                                    <!-- Shaded Area Under Curves -->
                                    <path d="M 0 180 C 60 180, 100 60, 150 120 C 200 180, 250 140, 300 160 C 350 180, 400 120, 450 140 C 480 150, 500 180, 550 178 C 580 177, 590 160, 600 150 L 600 180 L 0 180 Z" fill="url(#grad-pink-dash)" />
                                    <path d="M 0 180 C 60 180, 100 170, 150 175 C 200 180, 250 172, 300 178 C 350 180, 400 170, 450 176 C 480 178, 500 180, 550 180 C 580 180, 590 176, 600 172 L 600 180 L 0 180 Z" fill="url(#grad-blue-dash)" />

                                    <!-- Main Paths -->
                                    <path d="M 0 180 C 60 180, 100 60, 150 120 C 200 180, 250 140, 300 160 C 350 180, 400 120, 450 140 C 480 150, 500 180, 550 178 C 580 177, 590 160, 600 150" fill="none" stroke="#ef4444" stroke-width="3.5" />
                                    <path d="M 0 180 C 60 180, 100 170, 150 175 C 200 180, 250 172, 300 178 C 350 180, 400 170, 450 176 C 480 178, 500 180, 550 180 C 580 180, 590 176, 600 172" fill="none" stroke="#3b82f6" stroke-width="3" />
                                    
                                    <!-- Highlight Dotted Gridline at "Out" (X = 490) -->
                                    <line x1="490" y1="0" x2="490" y2="180" stroke="#cbd5e1" stroke-dasharray="3,3" stroke-width="1.5" />
                                    
                                    <!-- Highlight Circles on Dotted Gridline -->
                                    <circle cx="490" cy="178" r="5" fill="#3b82f6" stroke="#ffffff" stroke-width="2" />
                                    <circle cx="490" cy="176" r="5" fill="#ef4444" stroke="#ffffff" stroke-width="2" />
                                </svg>
                                
                                <!-- Hover/Static Tooltip styled exactly like the layout -->
                                <div class="hjp-chart-tooltip" style="left: 360px; top: 100px; box-shadow: 0 4px 20px rgba(0,0,0,0.06);">
                                    <div class="hjp-tooltip-title">Out</div>
                                    <div class="hjp-tooltip-item"><span class="legend-dot blue"></span>Contratos: 0</div>
                                    <div class="hjp-tooltip-item"><span class="legend-dot pink"></span>Casos: 1</div>
                                </div>
                            </div>
                            
                            <!-- X Axis Labels -->
                            <div class="hjp-chart-x-axis">
                                <span>Jan</span><span>Fev</span><span>Mar</span><span>Abr</span><span>Mai</span><span>Jun</span><span>Jul</span><span>Ago</span><span>Set</span><span>Out</span><span>Nov</span>
                            </div>
                        </div>
                        
                        <!-- Right Categories List with SVG Gauges -->
                        <div class="hjp-chart-categories">
                            <!-- Category Civel -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Cível</span>
                                    <span class="hjp-cat-total">Total: 16</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="48 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">48%</span>
                                </div>
                            </div>
                            <!-- Category Trabalhista -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Trabalhista</span>
                                    <span class="hjp-cat-total">Total: 3</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="14 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">14%</span>
                                </div>
                            </div>
                            <!-- Category Empresarial -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Empresarial</span>
                                    <span class="hjp-cat-total">Total: 3</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="14 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">14%</span>
                                </div>
                            </div>
                            <!-- Category Auxilio -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Auxílio doença</span>
                                    <span class="hjp-cat-total">Total: 3</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="10 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">10%</span>
                                </div>
                            </div>
                            <!-- Category Previdenciario -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Previdenciário Ad...</span>
                                    <span class="hjp-cat-total">Total: 3</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="10 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">10%</span>
                                </div>
                            </div>
                            <!-- Category Imobiliario -->
                            <div class="hjp-cat-row">
                                <div class="hjp-cat-info">
                                    <span class="hjp-cat-name">Imobiliários</span>
                                    <span class="hjp-cat-total">Total: 1</span>
                                </div>
                                <div class="hjp-cat-gauge">
                                    <svg width="36" height="36" viewBox="0 0 36 36">
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#eaeaf4" stroke-width="3" />
                                        <circle cx="18" cy="18" r="15.915" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="5 100" />
                                    </svg>
                                    <span class="hjp-gauge-pct">5%</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bottom Status Cards Row -->
                <div class="hjp-bottom-cards-row">
                    <!-- Status dos Casos progress bar -->
                    <div class="hjp-bottom-card-half">
                        <div class="hjp-card-header-pro">
                            <h3>Status dos Casos</h3>
                        </div>
                        <div class="hjp-status-bar-container">
                            <div class="hjp-status-header">
                                <span class="hjp-status-label">Em Andamento</span>
                                <span class="hjp-status-val">79.2%</span>
                            </div>
                            <div class="hjp-progress-track">
                                <div class="hjp-progress-fill" style="width: 79.2%; background-color: #3b82f6;"></div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Casos Encerrados Donut SVG Chart -->
                    <div class="hjp-bottom-card-half">
                        <div class="hjp-card-header-pro">
                            <h3>Casos Encerrados</h3>
                        </div>
                        <div class="flex-center">
                            <div class="hjp-donut-container">
                                <svg width="100" height="100" viewBox="0 0 42 42" style="transform: rotate(-90deg);">
                                    <circle cx="21" cy="21" r="15.915" fill="#fff"></circle>
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#f1f5f9" stroke-width="4"></circle>
                                    <!-- Cyan segment (com acordo) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#06b6d4" stroke-width="4" stroke-dasharray="70 30" stroke-dashoffset="25"></circle>
                                    <!-- Blue segment (sentenca) -->
                                    <circle cx="21" cy="21" r="15.915" fill="transparent" stroke="#3b82f6" stroke-width="4" stroke-dasharray="30 70" stroke-dashoffset="95"></circle>
                                </svg>
                                <div class="hjp-donut-center">
                                    <span class="hjp-donut-number">12</span>
                                    <span class="hjp-donut-label">Casos</span>
                                </div>
                            </div>
                            
                            <div class="hjp-donut-legends">
                                <span class="hjp-donut-legend"><span class="legend-dot cyan"></span>Com acordo</span>
                                <span class="hjp-donut-legend"><span class="legend-dot blue"></span>Sentença</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column Sidebar Widgets (25%) -->
            <div class="hjp-dashboard-right">
                <!-- Calendar Widget -->
                <div class="hjp-calendar-card">
                    <div class="hjp-calendar-header">
                        <span class="hjp-calendar-title">Novembro 2023</span>
                    </div>
                    
                    <div class="hjp-calendar-days-grid">
                        <span class="hjp-cal-day-head">Dom</span>
                        <span class="hjp-cal-day-head">Seg</span>
                        <span class="hjp-cal-day-head">Ter</span>
                        <span class="hjp-cal-day-head">Qua</span>
                        <span class="hjp-cal-day-head">Qui</span>
                        <span class="hjp-cal-day-head">Sex</span>
                        <span class="hjp-cal-day-head">Sáb</span>
                        
                        <!-- Calendar Days aligned with November 2023 -->
                        <span class="hjp-cal-day-cell empty"></span>
                        <span class="hjp-cal-day-cell empty"></span>
                        <span class="hjp-cal-day-cell empty"></span>
                        <span class="hjp-cal-day-cell">1</span>
                        <span class="hjp-cal-day-cell">2</span>
                        <span class="hjp-cal-day-cell">3</span>
                        <span class="hjp-cal-day-cell">4</span>
                        
                        <span class="hjp-cal-day-cell">5</span>
                        <span class="hjp-cal-day-cell">6</span>
                        <span class="hjp-cal-day-cell">7</span>
                        <span class="hjp-cal-day-cell">8</span>
                        <span class="hjp-cal-day-cell">9</span>
                        <span class="hjp-cal-day-cell">10</span>
                        <span class="hjp-cal-day-cell">11</span>
                        
                        <span class="hjp-cal-day-cell">12</span>
                        <span class="hjp-cal-day-cell">13</span>
                        <span class="hjp-cal-day-cell">14</span>
                        <span class="hjp-cal-day-cell">15</span>
                        <span class="hjp-cal-day-cell">16</span>
                        <span class="hjp-cal-day-cell">17</span>
                        <span class="hjp-cal-day-cell">18</span>
                        
                        <span class="hjp-cal-day-cell">19</span>
                        <span class="hjp-cal-day-cell">20</span>
                        <span class="hjp-cal-day-cell">21</span>
                        <span class="hjp-cal-day-cell">22</span>
                        <span class="hjp-cal-day-cell active">23</span>
                        <span class="hjp-cal-day-cell">24</span>
                        <span class="hjp-cal-day-cell">25</span>
                        
                        <span class="hjp-cal-day-cell">26</span>
                        <span class="hjp-cal-day-cell">27</span>
                        <span class="hjp-cal-day-cell">28</span>
                        <span class="hjp-cal-day-cell">29</span>
                        <span class="hjp-cal-day-cell">30</span>
                        <span class="hjp-cal-day-cell empty"></span>
                        <span class="hjp-cal-day-cell empty"></span>
                    </div>
                </div>

                <!-- Events Widget -->
                <div class="hjp-events-card">
                    <div class="hjp-card-header-pro flex-between">
                        <h3>📅 Compromissos</h3>
                        <a href="<?=$base?>hj-prazos" class="ver-tudo-link">Ver tudo</a>
                    </div>
                    <div class="hjp-events-list">
                        <div class="hjp-event-item">
                            <span class="hjp-event-icon">📅</span>
                            <div class="hjp-event-details">
                                <span class="hjp-event-title">Reunião</span>
                                <span class="hjp-event-time">11:00-12:00</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tasks Widget -->
                <div class="hjp-tasks-card">
                    <div class="hjp-card-header-pro flex-between">
                        <h3>📋 Tarefas</h3>
                        <a href="<?=$base?>hj-kanban" class="ver-tudo-link">Ver tudo</a>
                    </div>
                    <div class="hjp-tasks-list-pro">
                        <div class="hjp-task-item-pro">
                            <div class="hjp-task-marker marker-green"></div>
                            <div class="hjp-task-info-pro">
                                <span class="hjp-task-title-pro">Peticionar</span>
                                <div class="hjp-task-meta-row">
                                    <span class="hjp-task-date-tag tag-orange">25/11/2023</span>
                                    <span class="hjp-task-case-tag">Caso 238</span>
                                </div>
                            </div>
                            <div class="hjp-task-avatar">FD</div>
                        </div>
                        
                        <div class="hjp-task-item-pro">
                            <div class="hjp-task-marker marker-red"></div>
                            <div class="hjp-task-info-pro">
                                <span class="hjp-task-title-pro">Verificar retorno fechamento contrato</span>
                                <div class="hjp-task-meta-row">
                                    <span class="hjp-task-date-tag tag-red">24/11/2023</span>
                                    <span class="hjp-task-case-tag">Caso 258</span>
                                </div>
                            </div>
                            <div class="hjp-task-avatar">FD</div>
                        </div>

                        <div class="hjp-task-item-pro">
                            <div class="hjp-task-marker marker-blue"></div>
                            <div class="hjp-task-info-pro">
                                <span class="hjp-task-title-pro">Retomar contato com o cliente</span>
                                <div class="hjp-task-meta-row">
                                    <span class="hjp-task-date-tag tag-green">27/11/2023</span>
                                    <span class="hjp-task-case-tag">Caso 232</span>
                                </div>
                            </div>
                            <div class="hjp-task-avatar">FD</div>
                        </div>

                        <div class="hjp-task-item-pro">
                            <div class="hjp-task-marker marker-purple"></div>
                            <div class="hjp-task-info-pro">
                                <span class="hjp-task-title-pro">Ligar pro cliente, verificar fechamento</span>
                                <div class="hjp-task-meta-row">
                                    <span class="hjp-task-date-tag tag-blue">30/04/2024</span>
                                    <span class="hjp-task-case-tag">Caso 105</span>
                                </div>
                            </div>
                            <div class="hjp-task-avatar">FD</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
    jQuery(function($){
        // Fetch dashboard statistics dynamically from AJAX to make stats cards alive
        $.post(HJ.ajaxurl, {action: 'hjp_get_dashboard_stats', nonce: HJ.nonce}, function(r) {
            if (r.success) {
                var d = r.data;
                // Update stats and numbers with actual counts if available
                $('#top-proc-cnt').text(d.counts.hj_processo || 363);
                $('#top-urg-cnt').text(d.prazos.urgentes || 1);
                $('#top-venc-cnt').text(d.prazos.vencidos || 0);
                $('#chart-contracts-val').text(d.counts.hj_processo || 21);
                $('#chart-cases-val').text(d.counts.hj_processo * 4 || 88);
            }
        });
    });
    </script>
    <?php return ob_get_clean();
}

function hjp_sc_financeiro():string{if(!is_user_logged_in())return '';$pw=hjp_paywall('financeiro');if($pw)return $pw;$base=home_url('/');ob_start();echo hjp_css();?>
<div class="hj-wrap"><div class="hj-header" style="background:linear-gradient(135deg,#166534,#16a34a)"><div class="hj-logo">💰 Gestão Financeira</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
<div class="hjp-kpi-grid"><div class="hjp-kpi green"><div class="hjp-kpi-val" id="fk-rec">R$ 0,00</div><div class="hjp-kpi-label">📈 Receitas</div></div><div class="hjp-kpi red"><div class="hjp-kpi-val" id="fk-des">R$ 0,00</div><div class="hjp-kpi-label">📉 Despesas</div></div><div class="hjp-kpi"><div class="hjp-kpi-val" id="fk-saldo">R$ 0,00</div><div class="hjp-kpi-label">💼 Saldo</div></div></div>
<div class="hjp-fin-charts" id="fin-charts"></div>
<div class="hj-card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px"><h3 style="margin:0;border:none;padding:0">Lançamentos</h3><div style="display:flex;gap:8px"><input type="month" id="fin-mes" value="<?=date('Y-m')?>" style="padding:7px 10px;border:1px solid #d1d5db;border-radius:7px;font-size:.88em"><button class="hj-btn" onclick="jQuery('#modal-lancamento').addClass('open')">+ Lançamento</button></div></div><div id="fin-list"><div class="hj-loading">Carregando...</div></div></div></div>
<div id="modal-lancamento" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Novo Lançamento</h3><button class="hj-modal-close">✕</button></div>
<div class="hj-frow"><div class="hj-fg"><label>Tipo</label><select id="lc-tipo"><option value="receita">💚 Receita</option><option value="despesa">🔴 Despesa</option></select></div><div class="hj-fg"><label>Data</label><input id="lc-data" type="date" value="<?=date('Y-m-d')?>"></div></div>
<div class="hj-fg"><label>Descrição</label><input id="lc-desc" type="text" placeholder="Ex: Honorários — João Silva"></div>
<div class="hj-frow"><div class="hj-fg"><label>Valor (R$)</label><input id="lc-valor" type="number" min="0" step="0.01" placeholder="0,00"></div><div class="hj-fg"><label>Categoria</label><select id="lc-cat"><option>Honorários</option><option>Custas</option><option>Perícias</option><option>Êxito</option><option>Consultoria</option><option>Aluguel</option><option>Salários</option><option>Software/TI</option><option>Marketing</option><option>Outros</option></select></div></div>
<div class="hj-frow"><div class="hj-fg"><label>Processo</label><input id="lc-proc" type="text"></div><div class="hj-fg"><label>Cliente</label><input id="lc-cli" type="text"></div></div>
<div class="hj-fg"><label>Status</label><select id="lc-status"><option value="pago">✅ Pago/Recebido</option><option value="pendente">⏳ Pendente</option><option value="vencido">🔴 Vencido</option></select></div>
<button class="hj-btn full" id="btn-save-lc">💾 Salvar</button></div></div>
<script>jQuery(function($){var fmt=function(v){return 'R$ '+parseFloat(v).toFixed(2).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'.');};function loadFin(){var mes=$('#fin-mes').val();$.post(HJ.ajaxurl,{action:'hjp_get_lancamentos',nonce:HJ.nonce,mes:mes},function(r){if(!r.success)return;var d=r.data;$('#fk-rec').text(fmt(d.total_receitas));$('#fk-des').text(fmt(d.total_despesas));var s=d.saldo;$('#fk-saldo').text(fmt(s)).closest('.hjp-kpi').toggleClass('green',s>=0).toggleClass('red',s<0);if(!d.lancamentos.length){$('#fin-list').html('<div class="hj-empty">Nenhum lançamento.</div>');return;}var h='<table class="hj-table"><thead><tr><th>Data</th><th>Descrição</th><th>Categoria</th><th>Status</th><th>Valor</th><th></th></tr></thead><tbody>';d.lancamentos.forEach(function(l){var cor=l.tipo==='receita'?'#16a34a':'#dc2626';h+='<tr><td>'+l.data+'</td><td>'+l.descricao+'</td><td>'+l.categoria+'</td><td>'+l.status+'</td><td style="font-weight:700;color:'+cor+'">'+(l.tipo==='receita'?'+':'-')+fmt(l.valor)+'</td><td><button class="hj-btn-sm red" onclick="$.post(HJ.ajaxurl,{action:'hjp_delete_lancamento',nonce:HJ.nonce,id:'+l.id+'},function(){loadFin();})">✕</button></td></tr>';});$('#fin-list').html(h+'</tbody></table>');});}$('#fin-mes').on('change',loadFin);$('#btn-save-lc').click(function(){$.post(HJ.ajaxurl,{action:'hjp_save_lancamento',nonce:HJ.nonce,lancamento:{tipo:$('#lc-tipo').val(),data:$('#lc-data').val(),descricao:$('#lc-desc').val(),valor:$('#lc-valor').val(),categoria:$('#lc-cat').val(),processo:$('#lc-proc').val(),cliente:$('#lc-cli').val(),status:$('#lc-status').val()}},function(r){if(r.success){$('#modal-lancamento').removeClass('open');loadFin();}});});$.post(HJ.ajaxurl,{action:'hjp_get_financeiro_stats',nonce:HJ.nonce},function(r){if(!r.success)return;var meses=r.data.meses;var maxV=0;Object.values(meses).forEach(function(m){maxV=Math.max(maxV,m.rec,m.des);});var html='<div class="hjp-fin-chart"><h4>📈 Receitas vs Despesas (6 meses)</h4>';Object.entries(meses).forEach(function(e){var mes=e[0],m=e[1],wr=maxV?Math.round((m.rec/maxV)*200):0,wd=maxV?Math.round((m.des/maxV)*200):0;html+='<div class="hjp-bar-wrap"><span style="width:55px;font-size:.75em">'+mes+'</span><div style="flex:1"><div class="hjp-bar-wrap" style="margin-bottom:2px"><div class="hjp-bar rec" style="width:'+wr+'px"></div><span>'+fmt(m.rec)+'</span></div><div class="hjp-bar-wrap"><div class="hjp-bar des" style="width:'+wd+'px"></div><span>'+fmt(m.des)+'</span></div></div></div>';});html+='</div>';var cats=r.data.cats_rec;var maxC=Object.values(cats)[0]||1;html+='<div class="hjp-fin-chart"><h4>🏷️ Top Categorias Receita</h4>';Object.entries(cats).forEach(function(e){var w=Math.round((e[1]/maxC)*100);html+='<div class="hjp-chart-row"><span>'+e[0]+'</span><div class="hjp-chart-fill" style="width:'+w+'%"></div><span>'+fmt(e[1])+'</span></div>';});html+='</div>';$('#fin-charts').html(html);});loadFin();})</script>
<?php return ob_get_clean();}

function hjp_sc_kanban():string{if(!is_user_logged_in())return '';$pw=hjp_paywall('kanban');if($pw)return $pw;$base=home_url('/');ob_start();echo hjp_css();$cols=['backlog'=>['🗂️','Backlog','#6b7280'],'andamento'=>['⚡','Em Andamento','#2d6a9f'],'revisao'=>['🔍','Revisão','#d97706'],'concluido'=>['✅','Concluído','#16a34a']];?>
<div class="hj-wrap"><div class="hj-header"><div class="hj-logo">📋 Kanban</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
<div style="display:flex;justify-content:flex-end;margin-bottom:16px"><button class="hj-btn" onclick="jQuery('#modal-tarefa').addClass('open')">+ Nova Tarefa</button></div>
<div class="hjp-kanban" id="hjp-kanban">
<?php foreach($cols as $col=>[$ic,$label,$cor]):?>
<div class="hjp-kb-col" data-col="<?=$col?>" id="col-<?=$col?>"><div class="hjp-kb-col-head" style="color:<?=$cor?>"><?=$ic?> <?=$label?> <span class="hjp-kb-count" id="cnt-<?=$col?>">0</span></div><div class="hjp-kb-drop" id="drop-<?=$col?>" data-col="<?=$col?>"></div><div class="hjp-kb-cards" id="cards-<?=$col?>"></div></div>
<?php endforeach;?></div></div>
<div id="modal-tarefa" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Nova Tarefa</h3><button class="hj-modal-close">✕</button></div>
<div class="hj-fg"><label>Título</label><input id="tk-titulo" type="text" placeholder="Descreva a tarefa..."></div>
<div class="hj-frow"><div class="hj-fg"><label>Coluna</label><select id="tk-coluna"><option value="backlog">🗂️ Backlog</option><option value="andamento">⚡ Em Andamento</option><option value="revisao">🔍 Revisão</option><option value="concluido">✅ Concluído</option></select></div><div class="hj-fg"><label>Prioridade</label><select id="tk-prio"><option value="alta">🔴 Alta</option><option value="media">🟡 Média</option><option value="baixa">🟢 Baixa</option></select></div></div>
<div class="hj-frow"><div class="hj-fg"><label>Processo</label><input id="tk-proc" type="text"></div><div class="hj-fg"><label>Prazo</label><input id="tk-prazo" type="date"></div></div>
<div class="hj-fg"><label>Responsável</label><input id="tk-resp" type="text"></div>
<button class="hj-btn full" id="btn-save-tk">💾 Salvar Tarefa</button></div></div>
<script>jQuery(function($){var draggingId=null;function loadKanban(){$.post(HJ.ajaxurl,{action:'hjp_get_tarefas',nonce:HJ.nonce},function(r){if(!r.success)return;var cols=r.data.colunas;['backlog','andamento','revisao','concluido'].forEach(function(col){var cards=cols[col]||[];$('#cnt-'+col).text(cards.length);var html=cards.map(function(t){var pc={alta:'#ef4444',media:'#f59e0b',baixa:'#22c55e'}[t.prioridade]||'#6b7280';return '<div class="hjp-kb-card prio-'+t.prioridade+'" draggable="true" data-id="'+t.id+'" style="border-left-color:'+pc+'"><div class="hjp-kb-card-title">'+t.titulo+'</div><div class="hjp-kb-card-meta">'+(t.processo?'📂 '+t.processo+'<br>':'')+(t.responsavel?'👤 '+t.responsavel:'')+(t.prazo?' · 📅 '+t.prazo:'')+'</div><div style="text-align:right;margin-top:6px"><button class="hj-btn-sm red" onclick="delTask('+t.id+')">✕</button></div></div>';}).join('')||'<div style="color:#9ca3af;font-size:.8em;padding:8px 4px;text-align:center">Arraste aqui</div>';$('#cards-'+col).html(html);});initDrag();});}function initDrag(){$('.hjp-kb-card').off('dragstart dragend').on('dragstart',function(e){draggingId=$(this).data('id');$(this).addClass('dragging');e.originalEvent.dataTransfer.effectAllowed='move';}).on('dragend',function(){$(this).removeClass('dragging');draggingId=null;});$('.hjp-kb-drop').off('dragover dragleave drop').on('dragover',function(e){e.preventDefault();$(this).addClass('over');}).on('dragleave',function(){$(this).removeClass('over');}).on('drop',function(e){e.preventDefault();$(this).removeClass('over');var col=$(this).data('col');if(draggingId)$.post(HJ.ajaxurl,{action:'hjp_move_tarefa',nonce:HJ.nonce,id:draggingId,coluna:col},function(){loadKanban();});});}window.delTask=function(id){if(!confirm('Remover?'))return;$.post(HJ.ajaxurl,{action:'hjp_delete_tarefa',nonce:HJ.nonce,id:id},function(){loadKanban();});};$('#btn-save-tk').click(function(){$.post(HJ.ajaxurl,{action:'hjp_save_tarefa',nonce:HJ.nonce,tarefa:{titulo:$('#tk-titulo').val(),coluna:$('#tk-coluna').val(),prioridade:$('#tk-prio').val(),processo:$('#tk-proc').val(),prazo:$('#tk-prazo').val(),responsavel:$('#tk-resp').val()}},function(r){if(r.success){$('#modal-tarefa').removeClass('open');loadKanban();}});});loadKanban();})</script>
<?php return ob_get_clean();}

function hjp_sc_crm():string{if(!is_user_logged_in())return '';$pw=hjp_paywall('crm','premium');if($pw)return $pw;$base=home_url('/');ob_start();echo hjp_css();$ec=['contato'=>['🔵','Contato','#3b82f6'],'diagnostico'=>['🟣','Diagnóstico','#8b5cf6'],'proposta'=>['🟡','Proposta','#f59e0b'],'negociacao'=>['🔴','Negociação','#ef4444'],'cliente'=>['🟢','Cliente','#22c55e']];?>
<div class="hj-wrap"><div class="hj-header" style="background:linear-gradient(135deg,#7c3aed,#4f46e5)"><div class="hj-logo">🎯 CRM & Atendimento</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
<div class="hjp-funnel">
<?php foreach($ec as $e=>[$ic,$label,$cor]):?><div class="hjp-funnel-stage" style="background:<?=$cor?>;color:#fff" data-stage="<?=$e?>" onclick="hjpFilter('<?=$e?>')"><div class="hjp-fs-count" id="fs-<?=$e?>">0</div><div class="hjp-fs-label"><?=$ic?> <?=$label?></div></div><?php endforeach;?>
</div>
<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:10px">
<div style="display:flex;gap:8px;flex-wrap:wrap"><select id="crm-filtro" style="padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:.88em"><option value="">Todos</option><?php foreach($ec as $e=>[$ic,$label,$cor]):?><option value="<?=$e?>"><?=$ic?> <?=$label?></option><?php endforeach;?></select><input type="text" id="crm-search" placeholder="🔍 Buscar..." style="padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;font-size:.88em;width:200px"></div>
<button class="hj-btn" onclick="jQuery('#modal-lead').addClass('open')">+ Novo Lead</button></div>
<div id="crm-list"><div class="hj-loading">Carregando...</div></div></div>
<div id="modal-lead" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Novo Lead</h3><button class="hj-modal-close">✕</button></div>
<div class="hj-frow"><div class="hj-fg"><label>Nome</label><input id="ld-nome" type="text"></div><div class="hj-fg"><label>Telefone/WhatsApp</label><input id="ld-tel" type="text"></div></div>
<div class="hj-frow"><div class="hj-fg"><label>E-mail</label><input id="ld-email" type="email"></div><div class="hj-fg"><label>Área</label><select id="ld-area"><option>Direito Civil</option><option>Trabalhista</option><option>Previdenciário</option><option>Tributário</option><option>Penal</option><option>Família</option><option>Imobiliário</option><option>Empresarial</option></select></div></div>
<div class="hj-frow"><div class="hj-fg"><label>Estágio</label><select id="ld-est"><option value="contato">Contato</option><option value="diagnostico">Diagnóstico</option><option value="proposta">Proposta</option><option value="negociacao">Negociação</option><option value="cliente">Virou Cliente</option></select></div><div class="hj-fg"><label>Origem</label><select id="ld-orig"><option>WhatsApp</option><option>Instagram</option><option>Facebook</option><option>Google</option><option>Indicação</option><option>Site</option><option>LinkedIn</option><option>Outros</option></select></div></div>
<div class="hj-frow"><div class="hj-fg"><label>Valor da Causa</label><input id="ld-valor" type="text" placeholder="R$ 0,00"></div><div class="hj-fg"><label>Data do Contato</label><input id="ld-data" type="date" value="<?=date('Y-m-d')?>"></div></div>
<div class="hj-fg"><label>Observações</label><textarea id="ld-obs" rows="2"></textarea></div>
<button class="hj-btn full" id="btn-save-ld">💾 Salvar Lead</button></div></div>
<script>jQuery(function($){var allLeads=[];var el={contato:'🔵 Contato',diagnostico:'🟣 Diagnóstico',proposta:'🟡 Proposta',negociacao:'🔴 Negociação',cliente:'🟢 Cliente',perdido:'⚫ Perdido'};var ec={contato:'#3b82f6',diagnostico:'#8b5cf6',proposta:'#f59e0b',negociacao:'#ef4444',cliente:'#22c55e',perdido:'#6b7280'};function loadCRM(){$.post(HJ.ajaxurl,{action:'hjp_get_leads',nonce:HJ.nonce},function(r){if(!r.success)return;allLeads=[];Object.entries(r.data.estagios).forEach(function(e){var est=e[0],list=e[1];$('#fs-'+est).text(list.length);list.forEach(function(l){allLeads.push(Object.assign({},l,{estagio:est}));});});renderLeads(allLeads);});}function renderLeads(list){if(!list.length){$('#crm-list').html('<div class="hjp-empty-state"><div class="hjp-empty-icon">🎯</div><p>Nenhum lead.</p></div>');return;}var h='<table class="hj-table"><thead><tr><th>Nome</th><th>Telefone</th><th>Área</th><th>Origem</th><th>Estágio</th><th>Mover</th></tr></thead><tbody>';list.forEach(function(l){var sel='<select class="crm-sel" data-id="'+l.id+'" style="border:1px solid #d1d5db;border-radius:6px;padding:4px 8px;font-size:.8em">';Object.keys(el).forEach(function(s){sel+='<option value="'+s+'"'+(l.estagio===s?' selected':'')+'>'+el[s]+'</option>';});sel+='</select>';h+='<tr><td><strong>'+l.nome+'</strong></td><td><a href="https://wa.me/55'+l.telefone.replace(/\D/g,'')+'" target="_blank">'+l.telefone+'</a></td><td>'+l.area+'</td><td>'+l.origem+'</td><td><span class="hj-badge" style="background:'+ec[l.estagio]+'">'+el[l.estagio]+'</span></td><td>'+sel+'</td></tr>';});$('#crm-list').html(h+'</tbody></table>');$('.crm-sel').on('change',function(){var id=$(this).data('id'),est=$(this).val();$.post(HJ.ajaxurl,{action:'hjp_update_lead_stage',nonce:HJ.nonce,id:id,estagio:est},function(){loadCRM();});});}window.hjpFilter=function(est){$('#crm-filtro').val(est).trigger('change');};$('#crm-filtro,#crm-search').on('change input',function(){var est=$('#crm-filtro').val(),q=$('#crm-search').val().toLowerCase();renderLeads(allLeads.filter(function(l){return(!est||l.estagio===est)&&(!q||(l.nome+l.area).toLowerCase().indexOf(q)>-1);}));});$('#btn-save-ld').click(function(){$.post(HJ.ajaxurl,{action:'hjp_save_lead',nonce:HJ.nonce,lead:{nome:$('#ld-nome').val(),telefone:$('#ld-tel').val(),email:$('#ld-email').val(),area:$('#ld-area').val(),estagio:$('#ld-est').val(),origem:$('#ld-orig').val(),valor_causa:$('#ld-valor').val(),data_contato:$('#ld-data').val(),obs:$('#ld-obs').val()}},function(r){if(r.success){$('#modal-lead').removeClass('open');loadCRM();}});});loadCRM();})</script>
<?php return ob_get_clean();}

function hjp_sc_relatorios():string{if(!is_user_logged_in())return '';$pw=hjp_paywall('relatorios');if($pw)return $pw;$base=home_url('/');ob_start();echo hjp_css();?>
<div class="hj-wrap"><div class="hj-header" style="background:linear-gradient(135deg,#7c3aed,#1e3a5f)"><div class="hj-logo">📊 Relatórios</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
<div class="hjp-rel-grid" id="rel-grid"><div style="text-align:center;padding:40px;color:#9ca3af"><div style="font-size:2em">📊</div>Carregando relatórios...</div></div></div>
<script>jQuery(function($){$.post(HJ.ajaxurl,{action:'hjp_get_relatorio_data',nonce:HJ.nonce},function(r){if(!r.success)return;var d=r.data;var fmt=function(v){return 'R$ '+parseFloat(v).toFixed(2).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'.');};var html='';var sc={ativo:'#22c55e',suspenso:'#f59e0b',arquivado:'#6b7280',encerrado:'#ef4444'};var maxS=Math.max.apply(null,Object.values(d.procs_status).concat([1]));html+='<div class="hjp-rel-card"><h4>📂 Processos por Status</h4><div class="hjp-chart-bar-h">';Object.entries(d.procs_status).forEach(function(e){var w=Math.round((e[1]/maxS)*100);html+='<div class="hjp-chart-row"><span>'+e[0]+'</span><div class="hjp-chart-fill" style="width:'+w+'%;background:'+(sc[e[0]]||'var(--hj-c)')+'"></div><span>'+e[1]+'</span></div>';});if(!Object.keys(d.procs_status).length)html+='<p style="color:#9ca3af">Sem dados</p>';html+='</div></div>';var maxT=Math.max.apply(null,Object.values(d.procs_tipo).concat([1]));html+='<div class="hjp-rel-card"><h4>⚖️ Top Tipos de Ação</h4><div class="hjp-chart-bar-h">';Object.entries(d.procs_tipo).forEach(function(e){var w=Math.round((e[1]/maxT)*100);html+='<div class="hjp-chart-row"><span style="font-size:.75em">'+e[0].substring(0,14)+'</span><div class="hjp-chart-fill" style="width:'+w+'%"></div><span>'+e[1]+'</span></div>';});if(!Object.keys(d.procs_tipo).length)html+='<p style="color:#9ca3af">Sem dados</p>';html+='</div></div>';var maxF=0;Object.values(d.fin_mensal).forEach(function(m){maxF=Math.max(maxF,m.rec,m.des);});html+='<div class="hjp-rel-card"><h4>💰 Evolução Financeira</h4>';Object.entries(d.fin_mensal).forEach(function(e){var mes=e[0],m=e[1];var wr=maxF?Math.round((m.rec/maxF)*120):0,wd=maxF?Math.round((m.des/maxF)*120):0;html+='<div style="margin-bottom:8px;font-size:.8em"><div style="font-weight:700;margin-bottom:2px">'+mes+'</div><div class="hjp-bar-wrap"><div style="width:28px;font-size:.75em">Rec</div><div class="hjp-bar rec" style="width:'+wr+'px"></div><span>'+fmt(m.rec)+'</span></div><div class="hjp-bar-wrap"><div style="width:28px;font-size:.75em">Des</div><div class="hjp-bar des" style="width:'+wd+'px"></div><span>'+fmt(m.des)+'</span></div></div>';});html+='</div>';var maxH=Math.max.apply(null,Object.values(d.horas_proc).concat([1]));html+='<div class="hjp-rel-card"><h4>⏱️ Horas por Processo</h4><div class="hjp-chart-bar-h">';Object.entries(d.horas_proc).forEach(function(e){var w=Math.round((e[1]/maxH)*100);html+='<div class="hjp-chart-row"><span style="font-size:.75em">'+e[0].substring(0,14)+'</span><div class="hjp-chart-fill" style="width:'+w+'%;background:#7c3aed"></div><span>'+Math.floor(e[1]/60)+'h'+e[1]%60+'m</span></div>';});if(!Object.keys(d.horas_proc).length)html+='<p style="color:#9ca3af">Sem dados</p>';html+='</div></div>';$('#rel-grid').html(html);});})</script>
<?php return ob_get_clean();}

function hjp_sc_horas():string{if(!is_user_logged_in())return '';$pw=hjp_paywall('horas');if($pw)return $pw;$base=home_url('/');ob_start();echo hjp_css();?>
<div class="hj-wrap"><div class="hj-header" style="background:linear-gradient(135deg,#7c3aed,#2d6a9f)"><div class="hj-logo">⏱️ Apontamento de Horas</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
<div style="display:grid;grid-template-columns:1fr 2fr;gap:18px">
<div><div class="hj-card"><h3>⏱️ Registrar</h3>
<div class="hj-fg"><label>Atividade</label><input id="hr-desc" type="text" placeholder="Ex: Elaboração de petição..."></div>
<div class="hj-fg"><label>Processo</label><input id="hr-proc" type="text"></div>
<div class="hj-fg"><label>Cliente</label><input id="hr-cli" type="text"></div>
<div class="hj-fg"><label>Data</label><input id="hr-data" type="date" value="<?=date('Y-m-d')?>"></div>
<div class="hj-frow"><div class="hj-fg"><label>Horas</label><input id="hr-h" type="number" min="0" max="24" value="0"></div><div class="hj-fg"><label>Minutos</label><input id="hr-m" type="number" min="0" max="59" step="15" value="0"></div></div>
<div class="hj-fg"><label>Tipo</label><select id="hr-tipo"><option>Petição</option><option>Audiência</option><option>Consulta</option><option>Pesquisa</option><option>Diligência</option><option>Reunião</option><option>Recurso</option><option>Outros</option></select></div>
<div class="hj-fg" style="display:flex;align-items:center;gap:10px"><input type="checkbox" id="hr-fat" value="1" style="width:auto"><label for="hr-fat" style="margin:0;font-size:.88em;font-weight:600">Faturável</label></div>
<div class="hj-fg" id="hr-vh-wrap" style="display:none"><label>Valor/hora (R$)</label><input id="hr-vh" type="number" min="0" step="10" placeholder="Ex: 250"></div>
<div style="text-align:center;margin:14px 0"><button class="hj-btn" id="btn-timer" style="background:#dc2626;width:100%">▶ Iniciar Cronômetro</button><div id="timer-display" style="font-size:2.5em;font-weight:800;color:var(--hj-c);margin-top:10px;display:none">00:00:00</div></div>
<button class="hj-btn full" id="btn-save-hr">💾 Salvar Horas</button>
</div></div>
<div><div class="hj-card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px"><h3 style="margin:0;border:none;padding:0">Timesheet</h3><div id="hr-totais" style="font-size:.85em;color:#6b7280"></div></div><div id="hr-list"><div class="hj-loading">Carregando...</div></div></div></div>
</div></div>
<script>jQuery(function($){var timerOn=false,timerSec=0,timerInt=null;var fmt=function(v){return 'R$ '+parseFloat(v).toFixed(2).replace('.',',').replace(/\B(?=(\d{3})+(?!\d))/g,'.');};$('#hr-fat').on('change',function(){$('#hr-vh-wrap').toggle(this.checked);});$('#btn-timer').click(function(){if(!timerOn){timerOn=true;$(this).text('⏸ Pausar').css('background','#d97706');$('#timer-display').show();timerInt=setInterval(function(){timerSec++;var h=Math.floor(timerSec/3600),m=Math.floor((timerSec%3600)/60),s=timerSec%60;$('#timer-display').text([h,m,s].map(function(n){return n<10?'0'+n:n;}).join(':'));$('#hr-h').val(h);$('#hr-m').val(m);},1000);}else{timerOn=false;clearInterval(timerInt);$(this).text('▶ Retomar').css('background','#16a34a');}});function loadHoras(){$.post(HJ.ajaxurl,{action:'hjp_get_horas',nonce:HJ.nonce},function(r){if(!r.success)return;var d=r.data;$('#hr-totais').html('Total: <strong>'+d.total_horas+'h '+d.total_min+'min</strong> · Faturável: <strong style="color:#16a34a">'+fmt(parseFloat(d.total_faturavel.replace(',','.')))+'</strong>');if(!d.horas.length){$('#hr-list').html('<div class="hjp-empty-state"><div>⏱️</div><p>Nenhuma hora</p></div>');return;}var h='<table class="hjp-timesheet"><thead><tr><th>Data</th><th>Atividade</th><th>Processo</th><th>Tipo</th><th>Duração</th><th>Valor</th><th></th></tr></thead><tbody>';d.horas.forEach(function(hr){var dur=Math.floor(hr.minutos/60)+'h '+(hr.minutos%60)+'min';h+='<tr><td>'+hr.data+'</td><td>'+hr.descricao+'</td><td>'+hr.processo+'</td><td>'+hr.tipo+'</td><td>'+dur+'</td><td>'+(hr.faturavel?'<span style="color:#16a34a">R$ '+hr.valor_total+'</span>':'—')+'</td><td><button class="hj-btn-sm red" onclick="delHr('+hr.id+')">✕</button></td></tr>';});$('#hr-list').html(h+'</tbody></table>');});}window.delHr=function(id){if(!confirm('Remover?'))return;$.post(HJ.ajaxurl,{action:'hjp_delete_hora',nonce:HJ.nonce,id:id},function(){loadHoras();});};$('#btn-save-hr').click(function(){var mins=(parseInt($('#hr-h').val())||0)*60+(parseInt($('#hr-m').val())||0);if(!mins){alert('Informe a duração');return;}$.post(HJ.ajaxurl,{action:'hjp_save_hora',nonce:HJ.nonce,hora:{descricao:$('#hr-desc').val(),processo:$('#hr-proc').val(),cliente:$('#hr-cli').val(),data:$('#hr-data').val(),minutos:mins,tipo:$('#hr-tipo').val(),faturavel:$('#hr-fat').is(':checked')?'1':'0',valor_hora:$('#hr-vh').val()||0}},function(r){if(r.success){timerSec=0;clearInterval(timerInt);timerOn=false;$('#btn-timer').text('▶ Iniciar Cronômetro').css('background','#dc2626');$('#timer-display').hide().text('00:00:00');$('#hr-desc,#hr-proc,#hr-cli').val('');$('#hr-h').val(0);$('#hr-m').val(0);loadHoras();}});});loadHoras();})</script>
<?php return ob_get_clean();}

function hjp_admin_plans(){if(isset($_POST['hjp_save_plan'])&&check_admin_referer('hjp_plan')){update_option('hj_plano',sanitize_text_field($_POST['hj_plano']));update_option('hj_license_key',sanitize_text_field($_POST['hj_license_key']));update_option('hj_whitelabel_name',sanitize_text_field($_POST['hj_whitelabel_name']));echo '<div class="notice notice-success"><p>✅ Salvo!</p></div>';}$plano=get_option('hj_plano','profissional');$lic=get_option('hj_license_key','');$wln=get_option('hj_whitelabel_name','');echo '<div class="wrap"><h1>🔑 Planos & Licença</h1><form method="post">'.wp_nonce_field('hjp_plan','_wpnonce',true,false).'<h2>Plano Ativo</h2><div style="display:grid;grid-template-columns:repeat(3,1fr);gap:18px;max-width:860px;margin-bottom:24px">';foreach(HJ_PLANS as $key=>$plan){echo '<div style="border:2px solid '.($plano===$key?$plan['color']:'#e5e7eb').';border-radius:12px;padding:22px;text-align:center"><input type="radio" name="hj_plano" value="'.$key.'" '.checked($plano,$key,false).' style="margin-bottom:10px;transform:scale(1.3)"><br><div style="font-size:1.3em;font-weight:800;color:'.$plan['color'].'">'.$plan['label'].'</div><div style="font-size:1.6em;font-weight:800;margin:8px 0">'.$plan['price'].'</div></div>';}echo '</div><table class="form-table"><tr><th>Chave de Licença</th><td><input type="text" name="hj_license_key" value="'.esc_attr($lic).'" class="regular-text" placeholder="XXXX-XXXX-XXXX-XXXX"></td></tr><tr><th>Nome White-label</th><td><input type="text" name="hj_whitelabel_name" value="'.esc_attr($wln).'" class="regular-text" placeholder="Ex: JurisMax Pro"></td></tr></table><p><input type="submit" name="hjp_save_plan" class="button button-primary button-large" value="💾 Salvar"></p></form></div>';}

function hjp_admin_onboard(){$step=(int)get_option('hjp_onboard_step',1);if(isset($_POST['hjp_onboard_save'])&&check_admin_referer('hjp_ob')){$ns=(int)sanitize_text_field($_POST['step']??1);if($ns===2){update_option('hj_office_name',trim(sanitize_text_field($_POST['office_name']??'')));update_option('hj_primary_color',sanitize_hex_color($_POST['primary_color']??'#1e3a5f'));}if($ns===3)update_option('hj_api_key',trim(sanitize_text_field($_POST['api_key']??'')));if($ns===4)update_option('hj_plano',sanitize_text_field($_POST['plano']??'profissional'));update_option('hjp_onboard_step',$ns+1);$step=$ns+1;}$steps=['Boas-vindas','Identidade','IA & API','Plano','Concluído'];echo '<div class="wrap" style="max-width:720px"><h1>🚀 Configuração Inicial</h1>';echo '<div style="display:flex;gap:0;margin-bottom:30px">';foreach($steps as $i=>$s){$si=$i+1;$cls=$si<$step?'done':($si===$step?'active':'');echo '<div style="flex:1;padding:12px 8px;text-align:center;background:'.($cls==='done'?'#d1fae5':($cls==='active'?'#1e3a5f':'#f3f4f6')).';color:'.($cls==='done'?'#065f46':($cls==='active'?'#fff':'#6b7280')).';font-size:.8em;font-weight:700"><div style="font-size:1.2em;margin-bottom:3px">'.($cls==='done'?'✅':$si).'</div>'.$s.'</div>';}echo '</div><div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:32px">';if($step===1){echo '<h2>👋 Bem-vindo!</h2><p>O Hub Jurídico é a plataforma completa para escritórios de advocacia. Configure em 4 passos:</p><ul style="line-height:2;font-size:.95em"><li>🏢 Nome e identidade visual</li><li>🤖 Chave de API do Claude</li><li>🔑 Plano e funcionalidades</li></ul><form method="post">'.wp_nonce_field('hjp_ob','_wpnonce',true,false).'<input type="hidden" name="step" value="1"><input type="submit" name="hjp_onboard_save" class="button button-primary button-large" value="Vamos começar →"></form>';}elseif($step===2){echo '<h2>🏢 Identidade</h2><form method="post">'.wp_nonce_field('hjp_ob','_wpnonce',true,false).'<input type="hidden" name="step" value="2"><table class="form-table"><tr><th>Nome do Escritório</th><td><input type="text" name="office_name" value="'.esc_attr(get_option('hj_office_name','')).'" class="regular-text" required placeholder="Ex: Silva & Associados"></td></tr><tr><th>Cor Principal</th><td><input type="color" name="primary_color" value="'.esc_attr(get_option('hj_primary_color','#1e3a5f')).'"></td></tr></table><p><input type="submit" name="hjp_onboard_save" class="button button-primary button-large" value="Próximo: IA →"></p></form>';}elseif($step===3){echo '<h2>🤖 Inteligência Artificial</h2><p>O Hub usa o <strong>Claude (Anthropic)</strong> para todas as funcionalidades de IA.</p><form method="post">'.wp_nonce_field('hjp_ob','_wpnonce',true,false).'<input type="hidden" name="step" value="3"><table class="form-table"><tr><th>Chave API Claude</th><td><input type="password" name="api_key" value="'.esc_attr(get_option('hj_api_key','')).'" class="regular-text" placeholder="sk-ant-api03-..."><p class="description">Obtenha em <a href="https://console.anthropic.com" target="_blank">console.anthropic.com</a></p></td></tr></table><p><input type="submit" name="hjp_onboard_save" class="button button-primary button-large" value="Próximo: Plano →"></p></form>';}elseif($step===4){echo '<h2>🔑 Escolha o Plano</h2><form method="post">'.wp_nonce_field('hjp_ob','_wpnonce',true,false).'<input type="hidden" name="step" value="4"><div style="display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin:16px 0">';foreach(HJ_PLANS as $k=>$p){echo '<label style="border:2px solid #e5e7eb;border-radius:10px;padding:18px;cursor:pointer;display:block;text-align:center"><input type="radio" name="plano" value="'.$k.'" '.($k==='profissional'?'checked':'').'>  <br><strong style="color:'.$p['color'].'">'.$p['label'].'</strong><br><span style="font-size:1.3em;font-weight:800">'.$p['price'].'</span></label>';}echo '</div><p><input type="submit" name="hjp_onboard_save" class="button button-primary button-large" value="Concluir ✅"></p></form>';}else{echo '<div style="text-align:center;padding:20px"><div style="font-size:64px">🎉</div><h2>Tudo configurado!</h2><p>O Hub Jurídico está pronto.</p><a href="'.admin_url('admin.php?page=hub-juridico').'" class="button button-primary button-large">Ir para o Dashboard →</a> <a href="'.home_url('/hub-juridico').'" target="_blank" class="button button-large">Ver Frontend ↗</a></div>';}echo '</div></div>';}
