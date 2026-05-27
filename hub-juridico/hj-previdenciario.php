<?php
/**
 * Hub Jurídico — Módulo Previdenciário
 * Arquivo: hj-previdenciario.php
 */
defined('ABSPATH') || exit;

add_action('init','hjprev_register');
function hjprev_register(){
    if(!get_page_by_path('hj-previdenciario')) wp_insert_post(['post_title'=>'Módulo Previdenciário','post_name'=>'hj-previdenciario','post_content'=>'[hj_previdenciario]','post_status'=>'publish','post_type'=>'page']);
    if(!get_page_by_path('hj-calculadora-prev')) wp_insert_post(['post_title'=>'Calculadora Previdenciária','post_name'=>'hj-calculadora-prev','post_content'=>'[hj_calculadora_prev]','post_status'=>'publish','post_type'=>'page']);
}
add_shortcode('hj_previdenciario','hj_sc_previdenciario');
add_shortcode('hj_calculadora_prev','hj_sc_calculadora');
add_action('wp_ajax_hj_prev_ai','hj_ajax_prev_ai');
add_action('wp_ajax_hj_calc_tc','hj_ajax_calc_tc');
add_action('wp_ajax_hj_calc_rmi','hj_ajax_calc_rmi');
add_action('wp_ajax_hj_save_segurado','hj_ajax_save_segurado');
add_action('wp_ajax_hj_get_segurados','hj_ajax_get_segurados');

function hj_ajax_prev_ai(){
    check_ajax_referer('hj_nonce','nonce');
    if(!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
    $key=get_option('hj_api_key');
    if(!$key) wp_send_json_error(['msg'=>'Chave de API não configurada.']);
    $type=sanitize_text_field($_POST['type']??'');
    $data=array_map('sanitize_textarea_field',$_POST['data']??[]);
    $prompt=hj_prev_prompt($type,$data);
    $res=wp_remote_post(HJ_API_URL,['timeout'=>90,'headers'=>['x-api-key'=>$key,'anthropic-version'=>'2023-06-01','content-type'=>'application/json'],'body'=>wp_json_encode(['model'=>HJ_MODEL,'max_tokens'=>4096,'system'=>'Você é um especialista em Direito Previdenciário brasileiro com amplo conhecimento na legislação (Lei 8.213/91, Lei 8.212/91, EC 103/2019), jurisprudência do STJ e STF. Respostas técnicas, precisas e em português do Brasil.','messages'=>[['role'=>'user','content'=>$prompt]]])]);
    if(is_wp_error($res)) wp_send_json_error(['msg'=>'Erro: '.$res->get_error_message()]);
    $body=json_decode(wp_remote_retrieve_body($res),true);
    if(!empty($body['content'][0]['text'])) wp_send_json_success(['result'=>$body['content'][0]['text']]);
    else wp_send_json_error(['msg'=>'Erro API: '.($body['error']['message']??'Desconhecido')]);
}

function hj_ajax_calc_tc(){
    check_ajax_referer('hj_nonce','nonce');
    $periodos=$_POST['periodos']??[];
    if(!is_array($periodos)||empty($periodos)) wp_send_json_error(['msg'=>'Nenhum período informado.']);
    $total_dias=0; $detalhes=[];
    foreach($periodos as $p){
        $ini=sanitize_text_field($p['inicio']??''); $fim=sanitize_text_field($p['fim']??''); $cat=sanitize_text_field($p['cat']??'urbano');
        if(!$ini||!$fim) continue;
        $ts_ini=strtotime($ini); $ts_fim=strtotime($fim);
        if($ts_fim<=$ts_ini) continue;
        $dias=(int)(($ts_fim-$ts_ini)/86400);
        $mult=1.0; $obs='';
        if($cat==='especial_15'){$mult=2.0;$obs='Especial 15 anos (x2.0)';}
        if($cat==='especial_20'){$mult=1.5;$obs='Especial 20 anos (x1.5)';}
        if($cat==='especial_25'){$mult=1.2;$obs='Especial 25 anos (x1.2)';}
        if($cat==='rural') $obs='Rural';
        $dias_conv=(int)round($dias*$mult); $total_dias+=$dias_conv;
        $detalhes[]=['inicio'=>date('d/m/Y',$ts_ini),'fim'=>date('d/m/Y',$ts_fim),'categoria'=>$cat,'obs'=>$obs,'dias_raw'=>$dias,'dias_conv'=>$dias_conv,'anos'=>floor($dias_conv/365),'meses'=>floor(($dias_conv%365)/30),'resto_d'=>$dias_conv%365%30];
    }
    $anos=floor($total_dias/365); $meses=floor(($total_dias%365)/30); $dias_r=$total_dias%365%30;
    wp_send_json_success(['total_dias'=>$total_dias,'resumo'=>"{$anos} anos, {$meses} meses e {$dias_r} dias",'detalhes'=>$detalhes]);
}

function hj_ajax_calc_rmi(){
    check_ajax_referer('hj_nonce','nonce');
    $salarios=$_POST['salarios']??[];
    $regra=sanitize_text_field($_POST['regra']??'ec103');
    $tc_anos=(float)sanitize_text_field($_POST['tc_anos']??0);
    $sexo=sanitize_text_field($_POST['sexo']??'M');
    if(!is_array($salarios)||empty($salarios)) wp_send_json_error(['msg'=>'Informe os salários.']);
    $vals=array_filter(array_map(function($s){return(float)str_replace(['.','R$',' ',','],['',' ','','.'],$s);},$salarios),fn($v)=>$v>0);
    if(empty($vals)) wp_send_json_error(['msg'=>'Nenhum salário válido.']);
    sort($vals); $n=count($vals); $resultado=[];
    if($regra==='ec103'){
        $media=array_sum($vals)/$n;
        $min_tc=($sexo==='F')?15:20;
        $pct=min(100,60+max(0,($tc_anos-$min_tc))*2);
        $rmi=$media*($pct/100);
        $resultado=['regra'=>'EC 103/2019','media'=>number_format($media,2,',','.'),'percentual'=>$pct.'%','rmi'=>number_format($rmi,2,',','.'),'detalhes'=>"Média: R$ ".number_format($media,2,',','.')."
Alíquota: {$pct}%
RMI: R$ ".number_format($rmi,2,',','.')];
    } elseif($regra==='vidatoda'){
        $media_vt=array_sum($vals)/$n;
        $n80=max(1,(int)round($n*0.8)); $top80=array_slice($vals,$n-$n80);
        $media_80=array_sum($top80)/count($top80);
        $mais_vant=$media_vt>$media_80*0.85?'Vida Toda':'Regra antiga';
        $rmi=max($media_vt,$media_80*0.85);
        $resultado=['regra'=>'Revisão Vida Toda','media'=>number_format($media_vt,2,',','.'),'percentual'=>'100%','rmi'=>number_format($rmi,2,',','.'),'detalhes'=>"Média Vida Toda: R$ ".number_format($media_vt,2,',','.')."
Média 80%: R$ ".number_format($media_80,2,',','.')."
Mais vantajosa: {$mais_vant}"];
    } elseif($regra==='tema1070'){
        $media=array_sum($vals)/$n;
        $min_tc=($sexo==='F')?15:20;
        $pct=min(100,60+max(0,($tc_anos-$min_tc))*2);
        $rmi=$media*($pct/100);
        $resultado=['regra'=>'Tema 1070/STJ','media'=>number_format($media,2,',','.'),'percentual'=>$pct.'%','rmi'=>number_format($rmi,2,',','.'),'detalhes'=>"Recálculo Tema 1070/STJ
Média: R$ ".number_format($media,2,',','.')."
Alíquota: {$pct}%
Nova RMI: R$ ".number_format($rmi,2,',','.')];
    }
    wp_send_json_success($resultado);
}

function hj_ajax_save_segurado(){
    check_ajax_referer('hj_nonce','nonce');
    if(!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
    $d=array_map('sanitize_text_field',$_POST['segurado']??[]);
    $id=wp_insert_post(['post_title'=>$d['nome'],'post_type'=>'hj_cliente','post_status'=>'publish','post_author'=>get_current_user_id()]);
    foreach(['cpf','nascimento','sexo','categoria','situacao','nb','dib','rmi_atual','obs_prev'] as $f) update_post_meta($id,"hjp_{$f}",$d[$f]??'');
    wp_send_json_success(['id'=>$id,'msg'=>'Segurado salvo!']);
}

function hj_ajax_get_segurados(){
    check_ajax_referer('hj_nonce','nonce');
    if(!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
    $q=new WP_Query(['post_type'=>'hj_cliente','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);
    $out=[];
    foreach($q->posts as $p) $out[]=['id'=>$p->ID,'nome'=>$p->post_title,'cpf'=>get_post_meta($p->ID,'hjp_cpf',true),'nascimento'=>get_post_meta($p->ID,'hjp_nascimento',true),'sexo'=>get_post_meta($p->ID,'hjp_sexo',true),'categoria'=>get_post_meta($p->ID,'hjp_categoria',true),'situacao'=>get_post_meta($p->ID,'hjp_situacao',true),'nb'=>get_post_meta($p->ID,'hjp_nb',true),'dib'=>get_post_meta($p->ID,'hjp_dib',true),'rmi_atual'=>get_post_meta($p->ID,'hjp_rmi_atual',true)];
    wp_send_json_success(['segurados'=>$out]);
}

function hj_prev_prompt(string $type,array $d):string{
    switch($type){
        case 'analise_cnis': return "Analise os dados previdenciários do segurado abaixo e forneça um relatório completo.

Nome: {$d['nome']} | Sexo: {$d['sexo']} | Nascimento: {$d['nascimento']}
Categoria: {$d['categoria']} | TC Informado: {$d['tc']}

Dados do CNIS:
{$d['cnis']}

Forneça:
1. QUALIDADE DE SEGURADO (art. 15 Lei 8.213/91)
2. CARÊNCIA (art. 25 Lei 8.213/91)
3. BENEFÍCIOS A QUE TEM DIREITO (aposentadoria por idade, TC, especial, invalidez, BPC, pensão, salário-maternidade)
4. TESES REVISIONAIS (Vida Toda, Tema 1070, Tema 995/STJ, EC 103)
5. DATA ESTIMADA DE APOSENTADORIA
6. VALOR ESTIMADO DO BENEFÍCIO
7. RECOMENDAÇÃO ESTRATÉGICA";
        case 'planejamento_prev': return "Elabore um Planejamento Previdenciário completo e personalizado.

Nome: {$d['nome']} | Sexo: {$d['sexo']} | Nascimento: {$d['nascimento']}
Categoria: {$d['categoria']} | Salário: R$ {$d['salario']}
TC acumulado: {$d['tc']} | Renda desejada: R$ {$d['renda_desejada']}

Forneça:
1. DIAGNÓSTICO ATUAL
2. REGRAS DE TRANSIÇÃO EC 103/2019 (pedágio 50%, pontos, idade progressiva)
3. CALENDÁRIO DE APOSENTADORIA (tabela com todas as datas)
4. PROJEÇÃO DE RENDA por cenário
5. RECOMENDAÇÃO FINAL
6. ALERTAS E CUIDADOS";
        case 'peticao_prev': return "Redija uma petição inicial previdenciária completa.

Tipo: {$d['tipo_peticao']} | Vara: {$d['vara']} | JEF: {$d['jef']}
Autor: {$d['autor']} | CPF: {$d['cpf_autor']} | Nascimento: {$d['nasc_autor']}
Advogado: {$d['advogado']} | OAB: {$d['oab']}
NB: {$d['nb']} | DIB: {$d['dib']} | TC: {$d['tc']} | RMI: {$d['rmi_atual']}
Fatos: {$d['fatos']}
Fundamentos: {$d['fundamentos']}

Estrutura: Endereçamento, Qualificação (INSS CNPJ 29.979.036/0001-40), Dos Fatos, Do Direito (Lei 8.213/91, EC 103/2019, jurisprudência STJ/STF), Tutela de Urgência, Dos Pedidos (principal + atrasados IPCA-E + Selic Tema 905/STJ), Do Valor da Causa, Dos Requerimentos, Fechamento.";
        case 'calc_atrasados': return "Calcule os atrasados previdenciários.

Benefício: {$d['beneficio']} | DIB: {$d['dib']} | Data implantação: {$d['data_impl']} | RMI: R$ {$d['rmi']}

Calcule:
1. PERÍODO EM ATRASO
2. PARCELAS DEVIDAS (mês a mês)
3. CORREÇÃO MONETÁRIA (IPCA-E — Tema 905/STJ)
4. JUROS DE MORA (Selic a partir de 09/12/2021)
5. 13º PROPORCIONAL
6. TOTAL BRUTO
7. HONORÁRIOS (10% sobre atrasados)
8. TOTAL LÍQUIDO
9. PRESCRIÇÃO (5 anos — Súmula 85 STJ)";
        case 'gerar_documento': return "Redija o documento jurídico previdenciário: {$d['tipo_doc']}

Nome: {$d['nome']} | CPF: {$d['cpf']} | Nascimento: {$d['nascimento']}
Endereço: {$d['endereco']}
Advogado: {$d['advogado']} | OAB: {$d['oab']} | E-mail: {$d['email_adv']}
NB: {$d['nb']} | Benefício: {$d['beneficio']}
Obs: {$d['obs']}

Redija completo, profissional e pronto para uso jurídico imediato.";
        default: return "Como especialista em Direito Previdenciário brasileiro, responda: ".($d['query']??'');
    }
}

function hj_prev_css():string{
    static $done=false; if($done) return ''; $done=true;
    $c=get_option('hj_primary_color','#1e3a5f');
    return <<<'HTML'
<style>
.hj-prev-hero {
    background: linear-gradient(135deg, var(--hj-c), #3b82f6, #0f172a);
    color: #ffffff;
    border-radius: var(--hj-r);
    padding: 36px 40px;
    margin-bottom: 32px;
    display: flex;
    align-items: center;
    gap: 32px;
    box-shadow: 0 10px 25px -5px rgba(29, 78, 216, 0.25);
    position: relative;
    overflow: hidden;
}

.hj-prev-hero::after {
    content: "";
    position: absolute;
    right: -30px; top: -30px; width: 180px; height: 180px;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%);
    border-radius: 50%;
    pointer-events: none;
}

.hj-prev-hero-icon {
    font-size: 4.5em;
    filter: drop-shadow(0 8px 12px rgba(0,0,0,0.15));
}

.hj-prev-hero h2 {
    margin: 0 0 10px;
    font-size: 1.8em;
    font-weight: 700;
    letter-spacing: -0.01em;
}

.hj-prev-hero p {
    margin: 0;
    opacity: 0.9;
    font-size: 1.05em;
    line-height: 1.5;
}

.hj-prev-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.hj-prev-mod {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 24px 20px;
    text-align: center;
    text-decoration: none;
    color: var(--hj-text);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--hj-shadow);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.hj-prev-mod:hover {
    transform: translateY(-5px);
    box-shadow: var(--hj-shadow-hover);
    border-color: #3b82f6;
    color: var(--hj-text);
    text-decoration: none;
}

.hj-prev-mod-icon {
    font-size: 2.6em;
    margin-bottom: 12px;
    filter: drop-shadow(0 4px 6px rgba(0,0,0,0.05));
    transition: transform 0.3s ease;
}

.hj-prev-mod:hover .hj-prev-mod-icon {
    transform: scale(1.18);
}

.hj-prev-mod-title {
    font-weight: 600;
    font-size: 1em;
    margin-bottom: 6px;
    color: #0f172a;
}

.hj-prev-mod-desc {
    font-size: 0.82em;
    color: var(--hj-text-light);
    line-height: 1.4;
}

.hj-tc-period {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
    margin-bottom: 14px;
    position: relative;
    transition: all 0.2s;
}

.hj-tc-period:hover {
    border-color: #cbd5e1;
    background-color: #f1f5f9;
}

.hj-tc-period .remove-p {
    position: absolute;
    top: -10px;
    right: -10px;
    background: #fee2e2;
    border: 1px solid #fca5a5;
    border-radius: 50%;
    color: #dc2626;
    width: 28px;
    height: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-weight: 700;
    transition: all 0.2s;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.hj-tc-period .remove-p:hover {
    background: #fca5a5;
    transform: scale(1.1);
}

.hj-tc-result {
    background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
    border: 2px solid #22c55e;
    border-radius: 12px;
    padding: 24px;
    text-align: center;
    margin-top: 20px;
    display: none;
    box-shadow: 0 4px 12px rgba(34, 197, 94, 0.15);
}

.hj-tc-total {
    font-size: 2.4em;
    font-weight: 800;
    color: #15803d;
    letter-spacing: -0.02em;
}

.hj-rmi-box {
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    border: 2px solid #3b82f6;
    border-radius: 12px;
    padding: 24px;
    margin-top: 20px;
    display: none;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
}

.hj-rmi-valor {
    font-size: 2.6em;
    font-weight: 800;
    color: #1d4ed8;
    margin: 10px 0;
    letter-spacing: -0.02em;
}

.hj-seg-card {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 18px;
    margin-bottom: 12px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: var(--hj-shadow);
    transition: all 0.2s;
}

.hj-seg-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 12px rgba(0,0,0,0.04);
    border-color: #cbd5e1;
}

.hj-seg-avatar {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: linear-gradient(135deg, var(--hj-c), #3b82f6);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 1.25em;
    flex-shrink: 0;
    box-shadow: 0 4px 6px rgba(30, 58, 95, 0.2);
}

.hj-seg-name {
    font-weight: 700;
    font-size: 1em;
    color: #0f172a;
}

.hj-seg-sub {
    font-size: 0.82em;
    color: var(--hj-text-light);
    margin-top: 3px;
}

@media(max-width:760px) {
    .hj-prev-hero {
        flex-direction: column;
        text-align: center;
        padding: 24px;
        gap: 16px;
    }
    .hj-prev-grid {
        grid-template-columns: 1fr 1fr;
    }
}
</style>
HTML;
}

function hj_sc_previdenciario():string{
    if(!is_user_logged_in()) return '<div class="hj-login-wall"><div class="hj-lw-icon">🔒</div><h2>Acesso Restrito</h2><p>Faça login para acessar o Módulo Previdenciário.</p><a class="hj-btn" href="'.wp_login_url(get_permalink()).'">Fazer Login</a></div>';
    $base=home_url('/'); ob_start(); echo hj_prev_css(); ?>
    <div class="hj-wrap">
        <div class="hj-header" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)"><div class="hj-logo">🏛️ Módulo Previdenciário</div><a class="hj-back" href="<?=$base?>hub-juridico">← Hub Jurídico</a></div>
        <div class="hj-prev-hero"><div class="hj-prev-hero-icon">🏛️</div><div><h2>Hub Previdenciário Inteligente</h2><p>Análise de CNIS, cálculos, planejamento, petições e documentos — com IA especializada</p></div></div>
        <div class="hj-prev-grid">
            <a href="<?=$base?>hj-previdenciario#analise" class="hj-prev-mod"><div class="hj-prev-mod-icon">🔍</div><div class="hj-prev-mod-title">Análise de CNIS</div><div class="hj-prev-mod-desc">Identifique benefícios com IA</div></a>
            <a href="<?=$base?>hj-calculadora-prev" class="hj-prev-mod"><div class="hj-prev-mod-icon">📊</div><div class="hj-prev-mod-title">Calculadora TC</div><div class="hj-prev-mod-desc">Tempo de contribuição exato</div></a>
            <a href="<?=$base?>hj-calculadora-prev#rmi" class="hj-prev-mod"><div class="hj-prev-mod-icon">💰</div><div class="hj-prev-mod-title">Calculadora RMI</div><div class="hj-prev-mod-desc">Vida Toda, Tema 1070</div></a>
            <a href="<?=$base?>hj-previdenciario#planejamento" class="hj-prev-mod"><div class="hj-prev-mod-icon">📅</div><div class="hj-prev-mod-title">Planejamento Prev.</div><div class="hj-prev-mod-desc">Quando e quanto aposentar</div></a>
            <a href="<?=$base?>hj-previdenciario#peticoes" class="hj-prev-mod"><div class="hj-prev-mod-icon">📝</div><div class="hj-prev-mod-title">Petições Prev.</div><div class="hj-prev-mod-desc">Concessão e revisão com IA</div></a>
            <a href="<?=$base?>hj-previdenciario#documentos" class="hj-prev-mod"><div class="hj-prev-mod-icon">📄</div><div class="hj-prev-mod-title">Documentos</div><div class="hj-prev-mod-desc">Procuração, honorários...</div></a>
            <a href="<?=$base?>hj-previdenciario#atrasados" class="hj-prev-mod"><div class="hj-prev-mod-icon">💸</div><div class="hj-prev-mod-title">Cálculo Atrasados</div><div class="hj-prev-mod-desc">Parcelas, correção, juros</div></a>
            <a href="<?=$base?>hj-previdenciario#segurados" class="hj-prev-mod"><div class="hj-prev-mod-icon">👥</div><div class="hj-prev-mod-title">Segurados</div><div class="hj-prev-mod-desc">Carteira previdenciária</div></a>
        </div>
        <div class="hj-tabs" id="hj-prev-tabs">
            <button class="hj-tab active" data-tab="analise">🔍 CNIS</button>
            <button class="hj-tab" data-tab="planejamento">📅 Planejamento</button>
            <button class="hj-tab" data-tab="peticoes">📝 Petições</button>
            <button class="hj-tab" data-tab="documentos">📄 Documentos</button>
            <button class="hj-tab" data-tab="atrasados">💸 Atrasados</button>
            <button class="hj-tab" data-tab="segurados">👥 Segurados</button>
        </div>
        <div id="tc-analise" class="hj-tc active"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>🔍 Análise do CNIS</h3>
            <div class="hj-frow"><div class="hj-fg"><label>Nome</label><input id="cn-nome" type="text"></div><div class="hj-fg"><label>Sexo</label><select id="cn-sexo"><option value="M">Masculino</option><option value="F">Feminino</option></select></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nascimento</label><input id="cn-nasc" type="date"></div><div class="hj-fg"><label>Categoria</label><select id="cn-cat"><option value="urbano">Urbano / CLT</option><option value="autonomo">Autônomo</option><option value="rural">Rural</option><option value="servidor">Servidor</option><option value="facultativo">Facultativo</option></select></div></div>
            <div class="hj-fg"><label>TC Estimado</label><input id="cn-tc" type="text" placeholder="Ex: 28 anos e 4 meses"></div>
            <div class="hj-fg"><label>Dados do CNIS / Histórico</label><textarea id="cn-cnis" rows="10" placeholder="Cole os dados do extrato CNIS, vínculos, períodos..."></textarea></div>
            <button class="hj-btn full" id="btn-cn" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)">🤖 Analisar com IA</button>
        </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-cn"><div class="hj-placeholder"><div class="hj-placeholder-icon">🏛️</div><p>Preencha os dados e a IA identificará benefícios, qualidade de segurado e teses revisionais</p></div></div></div></div></div>
        <div id="tc-planejamento" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>📅 Planejamento Previdenciário</h3>
            <div class="hj-frow"><div class="hj-fg"><label>Nome</label><input id="pl-nome" type="text"></div><div class="hj-fg"><label>Sexo</label><select id="pl-sexo"><option value="M">Masculino</option><option value="F">Feminino</option></select></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nascimento</label><input id="pl-nasc" type="date"></div><div class="hj-fg"><label>Categoria</label><select id="pl-cat"><option>Empregado CLT</option><option>Autônomo</option><option>Rural</option><option>Servidor</option><option>Facultativo</option></select></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>TC Acumulado</label><input id="pl-tc" type="text" placeholder="Ex: 25 anos e 6 meses"></div><div class="hj-fg"><label>Salário Atual</label><input id="pl-sal" type="text" placeholder="R$ 0,00"></div></div>
            <div class="hj-fg"><label>Renda Desejada</label><input id="pl-renda" type="text" placeholder="R$ 0,00"></div>
            <button class="hj-btn full" id="btn-pl" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)">📊 Gerar Planejamento</button>
        </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-pl"><div class="hj-placeholder"><div class="hj-placeholder-icon">📅</div><p>Gere um planejamento com todas as regras de transição EC 103/2019</p></div></div></div></div></div>
        <div id="tc-peticoes" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>📝 Petições Previdenciárias</h3>
            <div class="hj-fg"><label>Tipo de Ação</label><select id="pp-tipo"><optgroup label="Concessão"><option value="apos_idade">Aposentadoria por Idade</option><option value="apos_tc">Aposentadoria por TC</option><option value="apos_especial">Aposentadoria Especial</option><option value="apos_invalide">Aposentadoria por Incapacidade</option><option value="aux_incap">Auxílio por Incapacidade</option><option value="bpc_loas">BPC/LOAS</option><option value="pensao_morte">Pensão por Morte</option><option value="salario_mat">Salário-Maternidade</option></optgroup><optgroup label="Revisão"><option value="rev_vida_toda">Revisão — Vida Toda</option><option value="rev_tema1070">Revisão — Tema 1070/STJ</option><option value="rev_der">Revisão — DER (Tema 995/STJ)</option><option value="rev_ec103">Revisão — EC 103/2019</option></optgroup></select></div>
            <div class="hj-frow"><div class="hj-fg"><label>Vara</label><input id="pp-vara" type="text" placeholder="Ex: JEF de Recife/PE"></div><div class="hj-fg"><label>JEF ou Vara Federal</label><select id="pp-jef"><option>Juizado Especial Federal</option><option>Vara Federal</option></select></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nome do Autor</label><input id="pp-autor" type="text"></div><div class="hj-fg"><label>CPF</label><input id="pp-cpf" type="text"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nascimento</label><input id="pp-nasc" type="date"></div><div class="hj-fg"><label>TC Total</label><input id="pp-tc" type="text" placeholder="Ex: 30 anos"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>NB</label><input id="pp-nb" type="text"></div><div class="hj-fg"><label>DIB</label><input id="pp-dib" type="text" placeholder="dd/mm/aaaa"></div></div>
            <div class="hj-fg"><label>RMI Atual</label><input id="pp-rmi" type="text" placeholder="R$ 0,00"></div>
            <div class="hj-frow"><div class="hj-fg"><label>Advogado</label><input id="pp-adv" type="text"></div><div class="hj-fg"><label>OAB nº</label><input id="pp-oab" type="text"></div></div>
            <div class="hj-fg"><label>Fatos</label><textarea id="pp-fatos" rows="3" placeholder="Histórico do cliente, negativa do INSS..."></textarea></div>
            <div class="hj-fg"><label>Fundamentos</label><input id="pp-fund" type="text" placeholder="Teses específicas..."></div>
            <button class="hj-btn full" id="btn-pp" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)">⚡ Gerar Petição com IA</button>
        </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-pp"><div class="hj-placeholder"><div class="hj-placeholder-icon">📝</div><p>Selecione o tipo e preencha os dados</p></div></div></div></div></div>
        <div id="tc-documentos" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>📄 Gerador de Documentos</h3>
            <div class="hj-fg"><label>Tipo</label><select id="doc-tipo"><option value="procuracao">Procuração Ad Judicia</option><option value="honorarios">Contrato de Honorários</option><option value="declaracao_hip">Declaração de Hipossuficiência</option><option value="autorizacao_inss">Autorização INSS/CNIS</option><option value="notif_adm">Notificação ao INSS</option><option value="requerimento">Requerimento Administrativo</option></select></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nome</label><input id="doc-nome" type="text"></div><div class="hj-fg"><label>CPF</label><input id="doc-cpf" type="text"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nascimento</label><input id="doc-nasc" type="date"></div><div class="hj-fg"><label>Benefício</label><input id="doc-ben" type="text" placeholder="Ex: Aposentadoria por Idade"></div></div>
            <div class="hj-fg"><label>Endereço</label><input id="doc-end" type="text"></div>
            <div class="hj-fg"><label>NB</label><input id="doc-nb" type="text"></div>
            <div class="hj-frow"><div class="hj-fg"><label>Advogado</label><input id="doc-adv" type="text"></div><div class="hj-fg"><label>OAB</label><input id="doc-oab" type="text"></div></div>
            <div class="hj-fg"><label>E-mail do Advogado</label><input id="doc-email" type="email"></div>
            <div class="hj-fg"><label>Observações</label><textarea id="doc-obs" rows="2"></textarea></div>
            <button class="hj-btn full" id="btn-doc" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)">📄 Gerar Documento com IA</button>
        </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-doc"><div class="hj-placeholder"><div class="hj-placeholder-icon">📋</div><p>Selecione o documento e preencha</p></div></div></div></div></div>
        <div id="tc-atrasados" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>💸 Cálculo de Atrasados</h3>
            <div class="hj-fg"><label>Tipo de Benefício</label><input id="at-ben" type="text" placeholder="Ex: Aposentadoria por Idade"></div>
            <div class="hj-frow"><div class="hj-fg"><label>DIB</label><input id="at-dib" type="date"></div><div class="hj-fg"><label>Data de Implantação</label><input id="at-impl" type="date"></div></div>
            <div class="hj-fg"><label>RMI</label><input id="at-rmi" type="text" placeholder="R$ 0,00"></div>
            <button class="hj-btn full" id="btn-at" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)">💰 Calcular com IA</button>
            <p style="font-size:.78em;color:#6b7280;margin-top:8px">* Valores estimativos. Confirme com planilha oficial para protocolo.</p>
        </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-at"><div class="hj-placeholder"><div class="hj-placeholder-icon">💸</div><p>Informe os dados para calcular</p></div></div></div></div></div>
        <div id="tc-segurados" class="hj-tc"><div class="hj-card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px"><h3 style="margin:0;border:none;padding:0">👥 Carteira de Segurados</h3><button class="hj-btn" onclick="jQuery('#modal-seg').addClass('open')">+ Cadastrar</button></div>
            <div id="hj-seg-list"><div class="hj-loading">Carregando...</div></div>
        </div></div>
    </div>
    <div id="modal-seg" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Cadastrar Segurado</h3><button class="hj-modal-close">✕</button></div>
        <div class="hj-frow"><div class="hj-fg"><label>Nome</label><input id="sg-nome" type="text"></div><div class="hj-fg"><label>CPF</label><input id="sg-cpf" type="text"></div></div>
        <div class="hj-frow"><div class="hj-fg"><label>Nascimento</label><input id="sg-nasc" type="date"></div><div class="hj-fg"><label>Sexo</label><select id="sg-sexo"><option value="M">Masculino</option><option value="F">Feminino</option></select></div></div>
        <div class="hj-frow"><div class="hj-fg"><label>Categoria</label><select id="sg-cat"><option>Empregado CLT</option><option>Autônomo</option><option>Rural</option><option>Servidor</option><option>Facultativo</option></select></div><div class="hj-fg"><label>Situação</label><select id="sg-sit"><option>Segurado Ativo</option><option>Período de Graça</option><option>Sem Qualidade</option><option>Aposentado</option><option>Pensionista</option></select></div></div>
        <div class="hj-frow"><div class="hj-fg"><label>NB</label><input id="sg-nb" type="text"></div><div class="hj-fg"><label>DIB</label><input id="sg-dib" type="date"></div></div>
        <div class="hj-fg"><label>RMI Atual</label><input id="sg-rmi" type="text" placeholder="R$ 0,00"></div>
        <div class="hj-fg"><label>Observações</label><textarea id="sg-obs" rows="2"></textarea></div>
        <button class="hj-btn full" id="btn-save-seg">💾 Salvar Segurado</button>
    </div></div>
    <script>
    jQuery(function($){
        if(typeof hjLoad==='undefined'){window.hjLoad=function(el){$(el).html('<div class="hj-ai-load"><div class="hj-spinner"></div><p>IA processando...</p></div>');};window.hjResult=function(el,txt){var f=txt.replace(/\*\*(.*?)\*\*/g,'<strong>$1</strong>').replace(/## (.*)/g,'<h3>$1</h3>').replace(/### (.*)/g,'<h4>$1</h4>').replace(/\n/g,'<br>');$(el).html('<div class="hj-result-header"><h3>✅ Resultado</h3><button class="hj-btn-sm" onclick="navigator.clipboard.writeText(document.getElementById(\'hjrc2\').innerText)">📋 Copiar</button></div><div class="hj-result-body" id="hjrc2">'+f+'</div>');};window.hjErr=function(el,msg){$(el).html('<div class="hj-error">❌ '+msg+'</div>');};};
        function prevAI(type,data,res){hjLoad(res);$.post(HJ.ajaxurl,{action:'hj_prev_ai',nonce:HJ.nonce,type:type,data:data},function(r){if(r.success)hjResult(res,r.data.result);else hjErr(res,r.data.msg);});}
        $('#btn-cn').click(function(){prevAI('analise_cnis',{nome:$('#cn-nome').val(),sexo:$('#cn-sexo').val(),nascimento:$('#cn-nasc').val(),categoria:$('#cn-cat').val(),tc:$('#cn-tc').val(),cnis:$('#cn-cnis').val()},'#res-cn');});
        $('#btn-pl').click(function(){prevAI('planejamento_prev',{nome:$('#pl-nome').val(),sexo:$('#pl-sexo').val(),nascimento:$('#pl-nasc').val(),categoria:$('#pl-cat').val(),tc:$('#pl-tc').val(),salario:$('#pl-sal').val(),renda_desejada:$('#pl-renda').val()},'#res-pl');});
        $('#btn-pp').click(function(){prevAI('peticao_prev',{tipo_peticao:$('#pp-tipo').val(),vara:$('#pp-vara').val(),jef:$('#pp-jef').val(),autor:$('#pp-autor').val(),cpf_autor:$('#pp-cpf').val(),nasc_autor:$('#pp-nasc').val(),tc:$('#pp-tc').val(),nb:$('#pp-nb').val(),dib:$('#pp-dib').val(),rmi_atual:$('#pp-rmi').val(),advogado:$('#pp-adv').val(),oab:$('#pp-oab').val(),fatos:$('#pp-fatos').val(),fundamentos:$('#pp-fund').val()},'#res-pp');});
        $('#btn-doc').click(function(){prevAI('gerar_documento',{tipo_doc:$('#doc-tipo').val(),nome:$('#doc-nome').val(),cpf:$('#doc-cpf').val(),nascimento:$('#doc-nasc').val(),beneficio:$('#doc-ben').val(),endereco:$('#doc-end').val(),nb:$('#doc-nb').val(),advogado:$('#doc-adv').val(),oab:$('#doc-oab').val(),email_adv:$('#doc-email').val(),obs:$('#doc-obs').val()},'#res-doc');});
        $('#btn-at').click(function(){prevAI('calc_atrasados',{beneficio:$('#at-ben').val(),dib:$('#at-dib').val(),data_impl:$('#at-impl').val(),rmi:$('#at-rmi').val()},'#res-at');});
        function loadSegs(){$.post(HJ.ajaxurl,{action:'hj_get_segurados',nonce:HJ.nonce},function(r){if(!r.success||!r.data.segurados.length){$('#hj-seg-list').html('<div class="hj-empty">Nenhum segurado cadastrado.</div>');return;}var sc={ativo:'badge-ativo',suspenso:'badge-suspenso',arquivado:'badge-arquivado',encerrado:'badge-encerrado'};var html=r.data.segurados.map(function(s){return '<div class="hj-seg-card"><div class="hj-seg-avatar">'+s.nome.charAt(0).toUpperCase()+'</div><div class="hj-seg-info"><div class="hj-seg-name">'+s.nome+'</div><div class="hj-seg-sub">CPF: '+s.cpf+' | '+s.categoria+' | '+s.situacao+'</div>'+(s.nb?'<div class="hj-seg-sub">NB: '+s.nb+' | DIB: '+s.dib+'</div>':'')+'</div></div>';}).join('');$('#hj-seg-list').html(html);});}
        $('#btn-save-seg').click(function(){$.post(HJ.ajaxurl,{action:'hj_save_segurado',nonce:HJ.nonce,segurado:{nome:$('#sg-nome').val(),cpf:$('#sg-cpf').val(),nascimento:$('#sg-nasc').val(),sexo:$('#sg-sexo').val(),categoria:$('#sg-cat').val(),situacao:$('#sg-sit').val(),nb:$('#sg-nb').val(),dib:$('#sg-dib').val(),rmi_atual:$('#sg-rmi').val(),obs_prev:$('#sg-obs').val()}},function(r){if(r.success){$('#modal-seg').removeClass('open');loadSegs();}});});
        loadSegs();
    });
    </script>
    <?php return ob_get_clean();
}

function hj_sc_calculadora():string{
    if(!is_user_logged_in()) return '';
    $base=home_url('/'); ob_start(); echo hj_prev_css(); ?>
    <div class="hj-wrap">
        <div class="hj-header" style="background:linear-gradient(135deg,#1e3a5f,#2d6a9f)"><div class="hj-logo">📊 Calculadora Previdenciária</div><a class="hj-back" href="<?=$base?>hj-previdenciario">← Módulo Prev.</a></div>
        <div class="hj-tabs"><button class="hj-tab active" data-tab="tc">📅 Tempo de Contribuição</button><button class="hj-tab" data-tab="rmi">💰 Cálculo de RMI</button></div>
        <div id="tc-tc" class="hj-tc active"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Períodos de Contribuição</h3>
            <div id="periodos-container"></div>
            <button class="hj-btn outline" id="btn-add-per" style="width:100%;margin-bottom:16px">+ Adicionar Período</button>
            <button class="hj-btn full" id="btn-calc-tc">🔢 Calcular TC</button>
            <div id="tc-result-box" class="hj-tc-result"><p style="font-size:.85em;margin-bottom:8px">⏱️ Tempo Total</p><div class="hj-tc-total" id="tc-total-str">—</div><p id="tc-total-dias" style="font-size:.82em;margin-top:6px;opacity:.7"></p></div>
        </div></div><div class="hj-col"><div class="hj-card"><h3>Detalhamento</h3><div id="tc-detalhe"><div class="hj-empty">Calcule para ver o detalhamento.</div></div><div style="margin-top:16px;padding:14px;background:#fffbeb;border:1px solid #fbbf24;border-radius:8px;font-size:.82em"><strong>⚠️ Multiplicadores:</strong><br>Especial 15 anos → ×2,0 | 20 anos → ×1,5 | 25 anos → ×1,2<br>(Decreto 3.048/99, art. 70)</div></div></div></div></div>
        <div id="tc-rmi" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Dados para RMI</h3>
            <div class="hj-fg"><label>Regra</label><select id="rmi-regra"><option value="ec103">EC 103/2019 — Regra Permanente</option><option value="vidatoda">Revisão Vida Toda (STF)</option><option value="tema1070">Tema 1070/STJ</option></select></div>
            <div class="hj-frow"><div class="hj-fg"><label>Sexo</label><select id="rmi-sexo"><option value="M">Masculino</option><option value="F">Feminino</option></select></div><div class="hj-fg"><label>TC Total (anos)</label><input id="rmi-tc" type="number" min="0" max="60" step="0.5" placeholder="Ex: 30"></div></div>
            <div class="hj-fg"><label>Idade na Aposentadoria</label><input id="rmi-idade" type="number" min="40" max="85" placeholder="Ex: 65"></div>
            <div class="hj-fg"><label>Salários de Contribuição</label><div id="salarios-container"></div><button class="hj-btn outline" id="btn-add-sal" style="margin-top:8px">+ Adicionar Salário</button></div>
            <button class="hj-btn full" id="btn-calc-rmi" style="margin-top:14px">💰 Calcular RMI</button>
        </div></div><div class="hj-col"><div class="hj-card"><h3>Resultado</h3><div id="rmi-result"><div class="hj-empty">Preencha os dados e calcule.</div></div><div style="margin-top:18px;padding:14px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;font-size:.82em"><strong>📌 EC 103/2019:</strong><br>• Alíquota base: 60% sobre 100% dos salários<br>• +2% por ano acima do mínimo de TC<br>• Mínimo: 20 anos (H) / 15 anos (M)</div></div></div></div></div>
    </div>
    <script>
    jQuery(function($){
        var nPer=0,nSal=0;
        function addPeriodo(){nPer++;var n=nPer;$('#periodos-container').append('<div class="hj-tc-period" id="per-'+n+'"><button class="remove-p" onclick="this.closest(\'.hj-tc-period\').remove()">✕</button><div class="hj-frow3"><div class="hj-fg"><label>Início</label><input type="date" class="per-ini"></div><div class="hj-fg"><label>Fim</label><input type="date" class="per-fim"></div><div class="hj-fg"><label>Categoria</label><select class="per-cat"><option value="urbano">Urbano/CLT</option><option value="autonomo">Autônomo</option><option value="rural">Rural</option><option value="especial_15">Especial 15a (×2,0)</option><option value="especial_20">Especial 20a (×1,5)</option><option value="especial_25">Especial 25a (×1,2)</option></select></div></div></div>');}
        $('#btn-add-per').click(function(){addPeriodo();}); addPeriodo();
        $('#btn-calc-tc').click(function(){var periodos=[];$('.hj-tc-period').each(function(){periodos.push({inicio:$(this).find('.per-ini').val(),fim:$(this).find('.per-fim').val(),cat:$(this).find('.per-cat').val()});});$.post(HJ.ajaxurl,{action:'hj_calc_tc',nonce:HJ.nonce,periodos:periodos},function(r){if(r.success){$('#tc-total-str').text(r.data.resumo);$('#tc-total-dias').text('('+r.data.total_dias+' dias)');$('#tc-result-box').show();if(r.data.detalhes&&r.data.detalhes.length){var th='<table class="hj-table"><thead><tr><th>Início</th><th>Fim</th><th>Categoria</th><th>Dias</th><th>Convertidos</th><th>Equivale</th></tr></thead><tbody>';r.data.detalhes.forEach(function(d){th+='<tr><td>'+d.inicio+'</td><td>'+d.fim+'</td><td>'+d.categoria+(d.obs?' ('+d.obs+')':'')+'</td><td>'+d.dias_raw+'</td><td>'+d.dias_conv+'</td><td>'+d.anos+'a '+d.meses+'m '+d.resto_d+'d</td></tr>';});$('#tc-detalhe').html(th+'</tbody></table>');}else{alert(r.data.msg);}}});});
        function addSalario(){nSal++;var n=nSal;$('#salarios-container').append('<div style="display:flex;gap:8px;margin-bottom:6px" id="sal-'+n+'"><input type="text" class="sal-val" placeholder="R$ 0,00" style="flex:1;padding:8px 10px;border:1px solid #d1d5db;border-radius:7px;font-size:.88em"><button onclick="this.parentElement.remove()" style="background:#fee2e2;border:none;border-radius:7px;padding:0 10px;cursor:pointer;color:#dc2626;font-weight:700">✕</button></div>');}
        $('#btn-add-sal').click(function(){addSalario();}); for(var i=0;i<3;i++) addSalario();
        $('#btn-calc-rmi').click(function(){var sals=$('.sal-val').map(function(){return $(this).val();}).get();$.post(HJ.ajaxurl,{action:'hj_calc_rmi',nonce:HJ.nonce,salarios:sals,regra:$('#rmi-regra').val(),tc_anos:$('#rmi-tc').val(),idade:$('#rmi-idade').val(),sexo:$('#rmi-sexo').val()},function(r){if(r.success){var d=r.data;$('#rmi-result').html('<div class="hj-rmi-box" style="display:block!important"><p style="margin:0 0 4px;font-size:.85em;color:#1e40af">💰 Regra: <strong>'+d.regra+'</strong></p><p style="margin:0 0 2px;font-size:.88em">Média: <strong>R$ '+d.media+'</strong></p><p style="margin:0 0 10px;font-size:.88em">Alíquota: <strong>'+d.percentual+'</strong></p><div class="hj-rmi-valor">R$ '+d.rmi+'</div><p style="margin:0;font-size:.78em;white-space:pre-line;color:#1e40af">'+d.detalhes+'</p></div>');}else{alert(r.data.msg);}});});
    });
    </script>
    <?php return ob_get_clean();
}

add_action('admin_menu',function(){add_submenu_page('hub-juridico','Previdenciário','⚖️ Previdenciário','manage_options','hj-previdenciario-admin',function(){echo '<div class="wrap"><h1>🏛️ Módulo Previdenciário</h1><p><a href="'.home_url('/hj-previdenciario').'" target="_blank" class="button button-primary">Abrir Hub Previdenciário ↗</a> <a href="'.home_url('/hj-calculadora-prev').'" target="_blank" class="button">Abrir Calculadoras ↗</a></p></div>';});});
