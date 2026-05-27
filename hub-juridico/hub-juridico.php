<?php
/**
 * Plugin Name: Hub Jurídico — FalandoDireito
 * Plugin URI:  https://falandodireito.com
 * Description: Plataforma jurídica completa com IA para advogados e escritórios. Petições, análise de riscos, gestão de processos, prazos, jurisprudência e portal do cliente.
 * Version:     1.0.0
 * Author:      FalandoDireito
 * Text Domain: hub-juridico
 */

defined('ABSPATH') || exit;

define('HJ_VERSION', '1.0.0');
define('HJ_DIR',     plugin_dir_path(__FILE__));
define('HJ_URL',     plugin_dir_url(__FILE__));
define('HJ_API_URL', 'https://api.anthropic.com/v1/messages');
define('HJ_MODEL',   'claude-3-5-sonnet-latest');

final class HubJuridico {

    private static $inst = null;
    public static function get(): self { if (!self::$inst) self::$inst = new self(); return self::$inst; }

    private function __construct() {
        register_activation_hook(__FILE__, [$this, 'activate']);
        add_action('init',               [$this, 'cpts']);
        add_action('admin_menu',         [$this, 'admin_menu']);
        add_action('admin_init',         [$this, 'admin_settings']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue']);
        foreach (['ai_request','save_processo','save_prazo','save_cliente','get_processos','get_prazos','get_clientes','delete_post'] as $a)
            add_action("wp_ajax_hj_{$a}", [$this, $a]);
        add_action('wp_ajax_nopriv_hj_ai_request', [$this, 'ai_request']);
        foreach (['dashboard','peticoes','analisador','processos','prazos','jurisprudencia','cliente','contratos'] as $s)
            add_shortcode("hj_{$s}", [$this, "sc_{$s}"]);
        add_shortcode('hub_juridico', [$this, 'sc_dashboard']);
    }

    public function activate() { $this->cpts(); $this->create_pages(); flush_rewrite_rules(); }

    public function cpts() {
        foreach (['hj_processo'=>['Processos','Processo'],'hj_prazo'=>['Prazos','Prazo'],'hj_cliente'=>['Clientes','Cliente'],'hj_peticao'=>['Petições','Petição']] as $slug=>[$plural,$sing])
            register_post_type($slug,['labels'=>['name'=>$plural,'singular_name'=>$sing],'public'=>false,'show_ui'=>true,'show_in_menu'=>false,'supports'=>['title','editor','custom-fields']]);
    }

    private function create_pages() {
        foreach ([
            ['Hub Jurídico','hub-juridico','[hub_juridico]'],
            ['Criador de Petições','hj-peticoes','[hj_peticoes]'],
            ['Criador de Contratos','hj-contratos','[hj_contratos]'],
            ['Analisador Jurídico','hj-analisador','[hj_analisador]'],
            ['Gestão de Processos','hj-processos','[hj_processos]'],
            ['Controle de Prazos','hj-prazos','[hj_prazos]'],
            ['Pesquisa Jurisprudência','hj-jurisprudencia','[hj_jurisprudencia]'],
            ['Portal do Cliente','hj-cliente','[hj_cliente]'],
            ['Gestão Financeira','hj-financeiro','[hj_financeiro]'],
            ['Kanban de Tarefas','hj-kanban','[hj_kanban]'],
            ['CRM & Atendimento','hj-crm','[hj_crm]'],
            ['Relatórios','hj-relatorios','[hj_relatorios]'],
            ['Apontamento de Horas','hj-horas','[hj_horas]'],
            ['Módulo Previdenciário','hj-previdenciario','[hj_previdenciario]'],
            ['Calculadora Previdenciária','hj-calculadora-prev','[hj_calculadora_prev]'],
        ] as [$t,$s,$c])
            if (!get_page_by_path($s)) wp_insert_post(['post_title'=>$t,'post_name'=>$s,'post_content'=>$c,'post_status'=>'publish','post_type'=>'page']);
    }

    public function enqueue() {
        wp_enqueue_script('hj-js',false,['jquery'],HJ_VERSION,true);
        wp_localize_script('jquery','HJ',['ajaxurl'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('hj_nonce'),'color'=>get_option('hj_primary_color','#1e3a5f')]);
    }

    public function admin_menu() {
        add_menu_page('Hub Jurídico','Hub Jurídico','manage_options','hub-juridico',[$this,'page_admin_dash'],'dashicons-hammer',28);
        add_submenu_page('hub-juridico','Dashboard','Dashboard','manage_options','hub-juridico',[$this,'page_admin_dash']);
        add_submenu_page('hub-juridico','Processos','Processos','manage_options','edit.php?post_type=hj_processo');
        add_submenu_page('hub-juridico','Clientes','Clientes','manage_options','edit.php?post_type=hj_cliente');
        add_submenu_page('hub-juridico','Prazos','Prazos','manage_options','edit.php?post_type=hj_prazo');
        add_submenu_page('hub-juridico','Configurações','Configurações','manage_options','hj-settings',[$this,'page_settings']);
    }

    public function admin_settings() {
        register_setting('hj_settings','hj_api_key');
        register_setting('hj_settings','hj_office_name');
        register_setting('hj_settings','hj_primary_color');
    }

    public function ai_request() {
        check_ajax_referer('hj_nonce','nonce');
        $key = get_option('hj_api_key');
        if (!$key) wp_send_json_error(['msg'=>'Chave de API não configurada. Vá em Hub Jurídico → Configurações.']);
        $type = sanitize_text_field($_POST['type'] ?? '');
        $data = $_POST['data'] ?? [];
        $prompt = $this->build_prompt($type, $data);
        $res = wp_remote_post(HJ_API_URL,['timeout'=>90,'headers'=>['x-api-key'=>$key,'anthropic-version'=>'2023-06-01','content-type'=>'application/json'],'body'=>wp_json_encode(['model'=>HJ_MODEL,'max_tokens'=>4096,'system'=>'Você é um especialista jurídico brasileiro com vasta experiência em todas as áreas do direito. Respostas completas, precisas, em português do Brasil, com linguagem jurídica adequada.','messages'=>[['role'=>'user','content'=>$prompt]]])]);
        if (is_wp_error($res)) wp_send_json_error(['msg'=>'Erro: '.$res->get_error_message()]);
        $body = json_decode(wp_remote_retrieve_body($res),true);
        if (!empty($body['content'][0]['text'])) wp_send_json_success(['result'=>$body['content'][0]['text']]);
        else wp_send_json_error(['msg'=>'Erro API: '.($body['error']['message']??'Desconhecido')]);
    }

    private function build_prompt(string $type, array $d): string {
        $d = array_map('sanitize_textarea_field',$d);
        switch ($type) {
            case 'peticao': return "Crie uma petição jurídica completa e profissional para o direito brasileiro.

Tipo de Ação: {$d['tipo_acao']}
Vara/Tribunal: {$d['vara']}
Autor: {$d['autor']} | CPF/CNPJ: {$d['cpf_autor']}
Réu: {$d['reu']} | CPF/CNPJ: {$d['cpf_reu']}
Advogado: {$d['advogado']} | OAB: {$d['oab']}
Fatos: {$d['fatos']}
Pedidos: {$d['pedidos']}
Fundamentos: {$d['fundamentos']}
Valor da Causa: {$d['valor']}

Estruture com: Endereçamento, Qualificação, Dos Fatos, Do Direito (artigos e jurisprudência STJ/STF), Dos Pedidos, Do Valor da Causa, Dos Requerimentos, Fechamento.";
            case 'contrato': return "Crie um contrato jurídico completo e válido para o direito brasileiro.

Tipo: {$d['tipo']}
Contratante: {$d['parte_a']} | CPF/CNPJ: {$d['cpf_a']}
Contratada: {$d['parte_b']} | CPF/CNPJ: {$d['cpf_b']}
Objeto: {$d['objeto']}
Valor: {$d['valor']} | Pagamento: {$d['pagamento']}
Prazo: {$d['prazo']} | Foro: {$d['foro']}
Obs: {$d['obs']}

Inclua todas as cláusulas necessárias, obrigações, rescisão, penalidades, foro eleito e espaços para assinatura.";
            case 'analisar_peca': return "Analise a seguinte peça jurídica:

{$d['texto']}

Forneça:
1. RESUMO EXECUTIVO
2. PONTOS FORTES
3. PONTOS FRACOS
4. RISCOS PROCESSUAIS
5. JURISPRUDÊNCIA RELEVANTE (STF/STJ)
6. SUGESTÕES DE MELHORIA
7. NOTA TÉCNICA (0-10)";
            case 'analisar_risco': return "Análise de risco jurídico.

Área: {$d['area']} | Objetivo: {$d['objetivo']}
Texto:
{$d['texto']}

Forneça:
1. NÍVEL DE RISCO (Baixo/Médio/Alto/Crítico)
2. MAPA DE RISCOS
3. PONTOS PROBLEMÁTICOS
4. IMPACTO FINANCEIRO
5. AÇÕES IMEDIATAS
6. AÇÕES MÉDIO PRAZO
7. SCORE 0-100";
            case 'jurisprudencia': return "Pesquise jurisprudências brasileiras.

Tema: {$d['tema']} | Área: {$d['area']} | Tribunal: {$d['tribunal']}
Contexto: {$d['contexto']}

Forneça:
1. PRINCIPAIS DECISÕES (6 decisões com tribunal, nº, relator, data, ementa)
2. SÚMULAS APLICÁVEIS
3. TESES FIRMADAS
4. TENDÊNCIA ATUAL
5. DIVERGÊNCIAS
6. COMO USAR
7. PALAVRAS-CHAVE";
            case 'parecer': return "Elabore um parecer jurídico.

Consulente: {$d['consulente']} | Área: {$d['area']}
Assunto: {$d['assunto']}
Fatos: {$d['fatos']}
Questão: {$d['questao']}

Estruture com: Ementa, Relatório, Análise Jurídica, Conclusão objetiva.";
            case 'recurso': return "Elabore um recurso jurídico.

Tipo: {$d['tipo_recurso']} | Tribunal: {$d['tribunal']}
Decisão Recorrida: {$d['decisao']}
Fundamentos: {$d['fundamentos']}
Pedido: {$d['pedido']}

Inclua tempestividade, cabimento e razões bem fundamentadas.";
            default: return "Como especialista jurídico brasileiro, responda: ".($d['query']??'');
        }
    }

    public function save_processo() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $d = array_map('sanitize_text_field',$_POST['processo']??[]);
        $id = isset($d['id'])&&$d['id']?(int)$d['id']:0;
        $post=['post_title'=>trim($d['numero'].' — '.$d['cliente']),'post_type'=>'hj_processo','post_status'=>'publish','post_author'=>get_current_user_id()];
        if ($id){$post['ID']=$id;$id=wp_update_post($post);}else{$id=wp_insert_post($post);}
        if (is_wp_error($id)) wp_send_json_error(['msg'=>'Erro ao salvar']);
        foreach (['numero','cliente','vara','comarca','tipo','status','valor','parte_contraria','descricao'] as $f) update_post_meta($id,"hj_{$f}",$d[$f]??'');
        wp_send_json_success(['id'=>$id,'msg'=>'Processo salvo!']);
    }

    public function save_prazo() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $d = array_map('sanitize_text_field',$_POST['prazo']??[]);
        $id = wp_insert_post(['post_title'=>$d['titulo'],'post_type'=>'hj_prazo','post_status'=>'publish','post_author'=>get_current_user_id()]);
        if (is_wp_error($id)) wp_send_json_error(['msg'=>'Erro ao salvar']);
        foreach (['processo','data_limite','tipo','prioridade','descricao'] as $f) update_post_meta($id,"hj_{$f}",$d[$f]??'');
        wp_send_json_success(['id'=>$id,'msg'=>'Prazo salvo!']);
    }

    public function save_cliente() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $d = array_map('sanitize_text_field',$_POST['cliente']??[]);
        $id = wp_insert_post(['post_title'=>$d['nome'],'post_type'=>'hj_cliente','post_status'=>'publish','post_author'=>get_current_user_id()]);
        foreach (['cpf_cnpj','email','telefone','endereco','tipo','obs'] as $f) update_post_meta($id,"hj_{$f}",$d[$f]??'');
        wp_send_json_success(['id'=>$id,'msg'=>'Cliente salvo!']);
    }

    public function get_processos() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $q=new WP_Query(['post_type'=>'hj_processo','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);
        $out=[];
        foreach ($q->posts as $p) $out[]=['id'=>$p->ID,'numero'=>get_post_meta($p->ID,'hj_numero',true),'cliente'=>get_post_meta($p->ID,'hj_cliente',true),'vara'=>get_post_meta($p->ID,'hj_vara',true),'comarca'=>get_post_meta($p->ID,'hj_comarca',true),'tipo'=>get_post_meta($p->ID,'hj_tipo',true),'status'=>get_post_meta($p->ID,'hj_status',true),'valor'=>get_post_meta($p->ID,'hj_valor',true),'parte_contraria'=>get_post_meta($p->ID,'hj_parte_contraria',true),'data'=>get_the_date('d/m/Y',$p->ID)];
        wp_send_json_success(['processos'=>$out]);
    }

    public function get_prazos() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $q=new WP_Query(['post_type'=>'hj_prazo','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish','meta_key'=>'hj_data_limite','orderby'=>'meta_value','order'=>'ASC']);
        $today=date('Y-m-d'); $out=[];
        foreach ($q->posts as $p) { $dl=get_post_meta($p->ID,'hj_data_limite',true); $dias=$dl?(int)ceil((strtotime($dl)-strtotime($today))/86400):999; $out[]=['id'=>$p->ID,'titulo'=>$p->post_title,'processo'=>get_post_meta($p->ID,'hj_processo',true),'data_limite'=>$dl?date('d/m/Y',strtotime($dl)):'','tipo'=>get_post_meta($p->ID,'hj_tipo',true),'prioridade'=>get_post_meta($p->ID,'hj_prioridade',true),'dias'=>$dias,'vencido'=>$dias<0,'urgente'=>$dias>=0&&$dias<=5]; }
        wp_send_json_success(['prazos'=>$out]);
    }

    public function get_clientes() {
        check_ajax_referer('hj_nonce','nonce');
        if (!is_user_logged_in()) wp_send_json_error(['msg'=>'Não autorizado']);
        $q=new WP_Query(['post_type'=>'hj_cliente','posts_per_page'=>-1,'author'=>get_current_user_id(),'post_status'=>'publish']);
        $out=[];
        foreach ($q->posts as $p) $out[]=['id'=>$p->ID,'nome'=>$p->post_title,'cpf_cnpj'=>get_post_meta($p->ID,'hj_cpf_cnpj',true),'email'=>get_post_meta($p->ID,'hj_email',true),'telefone'=>get_post_meta($p->ID,'hj_telefone',true),'tipo'=>get_post_meta($p->ID,'hj_tipo',true)];
        wp_send_json_success(['clientes'=>$out]);
    }

    public function delete_post() {
        check_ajax_referer('hj_nonce','nonce');
        if (!current_user_can('manage_options')) wp_send_json_error(['msg'=>'Sem permissão']);
        $id=(int)($_POST['post_id']??0);
        if ($id){wp_delete_post($id,true);wp_send_json_success(['msg'=>'Removido!']);}
        wp_send_json_error(['msg'=>'ID inválido']);
    }

    private static $css_done=false;
    private function css(): string {
        if (self::$css_done) return ''; self::$css_done=true;
        $c=get_option('hj_primary_color','#1e3a5f');
        return <<<'HTML'
<style>
@import url("https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap");

:root {
    --hj-c: #5850ec;
    --hj-c-light: #2563eb;
    --hj-bg: #f4f4fa;
    --hj-card-bg: #ffffff;
    --hj-r: 16px;
    --hj-text: #1e293b;
    --hj-text-light: #64748b;
    --hj-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05), 0 0 0 1px rgba(0, 0, 0, 0.03);
    --hj-shadow-hover: 0 20px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.08);
    --hj-shadow-soft: 0 10px 15px -3px rgba(0, 0, 0, 0.04), 0 4px 6px -4px rgba(0, 0, 0, 0.04);
}

/* Premium App Shell Layout */
.hj-app-container {
    display: flex;
    min-height: 100vh;
    background-color: #f3f3fa;
    font-family: 'Outfit', sans-serif;
    color: #1e293b;
}

.hj-sidebar {
    width: 80px;
    background-color: #ffffff;
    border-right: 1px solid #eaeaf4;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 24px 0;
    position: fixed;
    height: 100vh;
    left: 0;
    top: 0;
    z-index: 1000;
    box-shadow: 4px 0 20px rgba(0, 0, 0, 0.015);
}

.hj-sidebar-logo {
    font-size: 28px;
    margin-bottom: 32px;
    color: #5850ec;
    background: #f3f4ff;
    width: 48px;
    height: 48px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    box-shadow: 0 4px 10px rgba(88, 80, 236, 0.1);
}

.hj-sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 16px;
    width: 100%;
    align-items: center;
}

.hj-nav-item {
    width: 48px;
    height: 48px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    color: #94a3b8;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    cursor: pointer;
    position: relative;
}

.hj-nav-item:hover {
    background-color: #f8fafc;
    color: #5850ec;
    transform: translateY(-2px);
}

.hj-nav-item.active {
    background-color: #5850ec;
    color: #ffffff;
    box-shadow: 0 8px 16px rgba(88, 80, 236, 0.25);
}

.hj-nav-icon {
    font-size: 22px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.hj-nav-label {
    display: none;
}

.hj-main-content {
    flex: 1;
    margin-left: 80px;
    display: flex;
    flex-direction: column;
    min-height: 100vh;
    background-color: #f3f3fa;
}

.hj-top-header {
    height: 70px;
    background-color: #ffffff;
    border-bottom: 1px solid #eaeaf4;
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 30px;
    position: sticky;
    top: 0;
    z-index: 999;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.01);
}

.hj-header-search {
    position: relative;
    width: 380px;
}

.hj-header-search input {
    width: 100%;
    height: 40px;
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    padding: 0 40px 0 18px;
    font-size: 14px;
    background-color: #f8fafc;
    color: #334155;
    outline: none;
    transition: all 0.2s;
    font-family: inherit;
}

.hj-header-search input:focus {
    border-color: #5850ec;
    background-color: #ffffff;
    box-shadow: 0 0 0 3px rgba(88, 80, 236, 0.08);
}

.hj-search-icon {
    position: absolute;
    right: 16px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 14px;
    color: #94a3b8;
    pointer-events: none;
}

.hj-header-profile {
    display: flex;
    align-items: center;
    gap: 24px;
}

.hj-notification-icon {
    font-size: 22px;
    color: #94a3b8;
    cursor: pointer;
    position: relative;
    transition: color 0.2s;
}

.hj-notification-icon:hover {
    color: #5850ec;
}

.hj-notification-icon::after {
    content: "";
    position: absolute;
    top: 2px;
    right: 2px;
    width: 7px;
    height: 7px;
    background-color: #ef4444;
    border-radius: 50%;
    border: 1.5px solid #ffffff;
}

.hj-user-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background-color: #f3f4ff;
    color: #5850ec;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    font-weight: 700;
    border: 2px solid #ffffff;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.hj-user-info {
    display: flex;
    flex-direction: column;
}

.hj-user-name {
    font-size: 13px;
    font-weight: 600;
    color: #1e293b;
    line-height: 1.2;
}

.hj-user-status {
    font-size: 11px;
    color: #10b981;
    font-weight: 600;
    margin-top: 2px;
}

.hj-page-body {
    flex: 1;
    padding: 0;
}

.hj-app-container .hj-wrap {
    max-width: 100% !important;
    margin: 0 !important;
    padding: 30px !important;
    background-color: #f3f3fa !important;
    box-shadow: none !important;
}

.hj-app-container .hj-header {
    display: none !important; /* Hide old generic header in shell mode */
}

* {
    box-sizing: border-box;
}

.hj-wrap {
    font-family: 'Outfit', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px 24px;
    color: var(--hj-text);
    background-color: var(--hj-bg);
}

.hj-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: linear-gradient(135deg, var(--hj-c), #0f172a);
    color: #ffffff;
    padding: 24px 36px;
    border-radius: var(--hj-r);
    margin-bottom: 32px;
    box-shadow: 0 10px 25px -5px rgba(30, 58, 95, 0.3);
    position: relative;
    overflow: hidden;
}

.hj-header::after {
    content: "";
    position: absolute;
    right: 0; top: 0; bottom: 0; width: 350px;
    background: radial-gradient(circle, rgba(255,255,255,0.08) 0%, rgba(255,255,255,0) 70%);
    pointer-events: none;
}

.hj-logo {
    font-size: 1.6em;
    font-weight: 700;
    letter-spacing: -0.02em;
    display: flex;
    align-items: center;
    gap: 10px;
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.hj-back {
    color: rgba(255, 255, 255, 0.85);
    text-decoration: none;
    font-size: 0.95em;
    font-weight: 500;
    transition: all 0.2s;
    background: rgba(255, 255, 255, 0.1);
    padding: 8px 16px;
    border-radius: 30px;
    border: 1px solid rgba(255, 255, 255, 0.15);
}

.hj-back:hover {
    color: #ffffff;
    background: rgba(255, 255, 255, 0.2);
    transform: translateX(-3px);
    text-decoration: none;
}

.hj-stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.hj-stat {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 24px 20px;
    text-align: center;
    box-shadow: var(--hj-shadow);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    position: relative;
    overflow: hidden;
}

.hj-stat:hover {
    transform: translateY(-4px);
    box-shadow: var(--hj-shadow-hover);
    border-color: #cbd5e1;
}

.hj-stat-n {
    font-size: 2.8em;
    font-weight: 800;
    color: var(--hj-c);
    line-height: 1.1;
    letter-spacing: -0.02em;
}

.hj-stat-l {
    font-size: 0.85em;
    color: var(--hj-text-light);
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-top: 8px;
}

.hj-stat.warn {
    border-left: 4px solid #f59e0b;
    background: linear-gradient(180deg, #fffbeb 0%, #ffffff 40px);
}

.hj-stat.danger {
    border-left: 4px solid #ef4444;
    background: linear-gradient(180deg, #fef2f2 0%, #ffffff 40px);
}

.hj-stat.danger .hj-stat-n {
    color: #dc2626;
}

.hj-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 32px;
}

.hj-mod {
    background: var(--hj-card-bg);
    border: 1px solid rgba(226, 232, 240, 0.8);
    border-radius: var(--hj-r);
    padding: 28px 20px;
    text-align: center;
    text-decoration: none;
    color: var(--hj-text);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: var(--hj-shadow);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    position: relative;
    overflow: hidden;
}

.hj-mod::before {
    content: "";
    position: absolute;
    top: 0; left: 0; right: 0; height: 4px;
    background: linear-gradient(90deg, var(--hj-c), var(--hj-c-light));
    opacity: 0;
    transition: opacity 0.3s;
}

.hj-mod:hover::before {
    opacity: 1;
}

.hj-mod:hover {
    transform: translateY(-6px);
    box-shadow: var(--hj-shadow-hover);
    border-color: var(--hj-c);
    color: var(--hj-text);
    text-decoration: none;
}

.hj-mod-icon {
    font-size: 2.8em;
    margin-bottom: 14px;
    filter: drop-shadow(0 4px 6px rgba(0,0,0,0.06));
    transition: transform 0.3s ease;
}

.hj-mod:hover .hj-mod-icon {
    transform: scale(1.18) rotate(5deg);
}

.hj-mod-title {
    font-weight: 600;
    font-size: 1.05em;
    margin-bottom: 6px;
    color: #0f172a;
}

.hj-mod-desc {
    font-size: 0.82em;
    color: var(--hj-text-light);
    line-height: 1.45;
}

.hj-card {
    background: var(--hj-card-bg);
    border: 1px solid #e2e8f0;
    border-radius: var(--hj-r);
    padding: 30px;
    margin-bottom: 24px;
    box-shadow: var(--hj-shadow);
    transition: box-shadow 0.3s;
}

.hj-card h3 {
    margin: 0 0 22px;
    font-size: 1.25em;
    font-weight: 700;
    color: #0f172a;
    border-bottom: 1px solid #f1f5f9;
    padding-bottom: 14px;
    letter-spacing: -0.01em;
}

.hj-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
}

.hj-col {
    min-width: 0;
}

.hj-fg {
    margin-bottom: 18px;
}

.hj-fg label {
    display: block;
    font-weight: 600;
    font-size: 0.85em;
    color: #475569;
    margin-bottom: 6px;
    text-transform: uppercase;
    letter-spacing: 0.04em;
}

.hj-fg input, .hj-fg select, .hj-fg textarea {
    width: 100%;
    padding: 12px 16px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    font-size: 0.95em;
    font-family: inherit;
    color: var(--hj-text);
    background-color: #f8fafc;
    transition: all 0.2s ease-in-out;
}

.hj-fg input:focus, .hj-fg select:focus, .hj-fg textarea:focus {
    outline: none;
    border-color: var(--hj-c);
    background-color: #ffffff;
    box-shadow: 0 0 0 4px rgba(30, 58, 95, 0.12);
}

.hj-frow {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}

.hj-frow3 {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr;
    gap: 16px;
}

.hj-btn {
    background: linear-gradient(135deg, var(--hj-c), var(--hj-c-light));
    color: #ffffff;
    border: none;
    padding: 13px 26px;
    border-radius: 10px;
    cursor: pointer;
    font-size: 0.95em;
    font-weight: 600;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    display: inline-block;
    text-decoration: none;
    text-align: center;
    box-shadow: 0 4px 6px -1px rgba(30, 58, 95, 0.2);
}

.hj-btn:hover {
    opacity: 0.95;
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(30, 58, 95, 0.3);
    color: #ffffff;
    text-decoration: none;
}

.hj-btn:active {
    transform: translateY(0);
}

.hj-btn.full {
    width: 100%;
}

.hj-btn.red {
    background: linear-gradient(135deg, #dc2626, #ef4444);
    box-shadow: 0 4px 6px -1px rgba(220, 38, 38, 0.2);
}

.hj-btn.red:hover {
    box-shadow: 0 10px 15px -3px rgba(220, 38, 38, 0.3);
}

.hj-btn.outline {
    background: transparent;
    border: 2px solid var(--hj-c);
    color: var(--hj-c);
    box-shadow: none;
}

.hj-btn.outline:hover {
    background: rgba(30, 58, 95, 0.05);
    color: var(--hj-c);
}

.hj-btn-sm {
    background: var(--hj-c);
    color: #ffffff;
    border: none;
    padding: 6px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-size: 0.82em;
    font-weight: 600;
    transition: all 0.2s;
}

.hj-btn-sm:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.hj-btn-sm.red {
    background: #dc2626;
}

.hj-result-wrap {
    min-height: 320px;
    display: flex;
    flex-direction: column;
}

.hj-placeholder {
    text-align: center;
    padding: 60px 20px;
    color: var(--hj-text-light);
    margin: auto;
}

.hj-placeholder-icon {
    font-size: 3.5em;
    margin-bottom: 16px;
    opacity: 0.5;
}

.hj-result-header {
    display: flex;
    align-items: center;
    margin-bottom: 18px;
    padding-bottom: 14px;
    border-bottom: 1px solid #e2e8f0;
}

.hj-result-header h3 {
    margin: 0;
    flex: 1;
    font-size: 1.15em;
}

.hj-result-body {
    line-height: 1.8;
    font-size: 0.95em;
    max-height: 600px;
    overflow-y: auto;
    white-space: pre-line;
    color: #334155;
    padding-right: 8px;
}

.hj-result-body strong {
    color: #0f172a;
}

.hj-ai-load {
    text-align: center;
    padding: 60px 20px;
    color: var(--hj-text-light);
    margin: auto;
}

.hj-spinner {
    width: 44px;
    height: 44px;
    border: 3.5px solid #e2e8f0;
    border-top-color: var(--hj-c);
    border-radius: 50%;
    animation: spin 0.8s cubic-bezier(0.5, 0.1, 0.4, 0.9) infinite;
    margin: 0 auto 18px;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

.hj-loading {
    text-align: center;
    padding: 30px;
    color: var(--hj-text-light);
    font-style: italic;
    font-size: 0.95em;
}

.hj-tabs {
    display: flex;
    gap: 6px;
    margin-bottom: 24px;
    background: #f1f5f9;
    padding: 6px;
    border-radius: var(--hj-r);
}

.hj-tab {
    flex: 1;
    padding: 12px;
    border: none;
    background: transparent;
    cursor: pointer;
    border-radius: 10px;
    font-size: 0.95em;
    font-weight: 600;
    color: var(--hj-text-light);
    transition: all 0.2s;
    font-family: inherit;
}

.hj-tab:hover {
    color: var(--hj-text);
}

.hj-tab.active {
    background: #ffffff;
    color: var(--hj-c);
    box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
}

.hj-tc {
    display: none;
}

.hj-tc.active {
    display: block;
}

.hj-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.92em;
    text-align: left;
}

.hj-table th {
    background: #f8fafc;
    padding: 14px 16px;
    font-weight: 700;
    font-size: 0.8em;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: #475569;
    border-bottom: 2px solid #e2e8f0;
}

.hj-table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    color: #334155;
}

.hj-table tr:hover td {
    background: #f8fafc;
}

.hj-table tr.urg td {
    background: #fffbeb;
}

.hj-table tr.venc td {
    background: #fef2f2;
}

.hj-badge {
    color: #ffffff;
    padding: 4px 10px;
    border-radius: 30px;
    font-size: 0.78em;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    display: inline-block;
}

.badge-ativo { background: #10b981; }
.badge-suspenso { background: #f59e0b; }
.badge-arquivado { background: #64748b; }
.badge-encerrado { background: #ef4444; }
.badge-alta { background: #ef4444; }
.badge-media { background: #f59e0b; }
.badge-baixa { background: #10b981; }

.hj-modal {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(4px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
}

.hj-modal.open {
    display: flex;
}

.hj-modal-box {
    background: #ffffff;
    border-radius: var(--hj-r);
    padding: 36px;
    width: 90%;
    max-width: 600px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    border: 1px solid rgba(255,255,255,0.2);
}

.hj-modal-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
}

.hj-modal-head h3 {
    margin: 0;
    font-size: 1.3em;
    font-weight: 700;
}

.hj-modal-close {
    background: #f1f5f9;
    border: none;
    font-size: 1.2em;
    cursor: pointer;
    color: var(--hj-text-light);
    width: 36px;
    height: 36px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.hj-modal-close:hover {
    background: #e2e8f0;
    color: #0f172a;
}

.hj-error {
    background: #fef2f2;
    border: 1px solid #fca5a5;
    border-radius: 10px;
    padding: 16px;
    color: #dc2626;
    margin-top: 14px;
    font-size: 0.92em;
    font-weight: 500;
}

.hj-empty {
    text-align: center;
    padding: 44px;
    color: var(--hj-text-light);
    font-style: italic;
    font-size: 0.95em;
}

.hj-list-item {
    padding: 12px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 0.95em;
}

.hj-list-urg {
    border-left: 4px solid #f59e0b;
    padding-left: 12px;
    background: linear-gradient(90deg, #fffbeb, transparent);
}

.hj-list-venc {
    border-left: 4px solid #ef4444;
    padding-left: 12px;
    background: linear-gradient(90deg, #fef2f2, transparent);
}

.hj-login-wall {
    text-align: center;
    padding: 80px 20px;
}

.hj-lw-icon {
    font-size: 4.5em;
    margin-bottom: 20px;
    filter: drop-shadow(0 10px 15px rgba(0,0,0,0.1));
}

@media(max-width: 760px) {
    .hj-row, .hj-frow, .hj-frow3 {
        grid-template-columns: 1fr !important;
        gap: 12px;
    }
    .hj-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
</style>
HTML;
    }

    private static $js_done=false;
    private function js_helpers(): string {
        if (self::$js_done) return ''; self::$js_done=true;
        return <<<'HTML'
<script>
function hjLoad(el){
    jQuery(el).html('<div class="hj-ai-load"><div class="hj-spinner"></div><p>Aguarde, IA processando...</p></div>');
}
function hjResult(el,txt){
    var f=txt.replace(/\*\*(.*?)\*\*/g,"<strong>$1</strong>").replace(/### (.*)/g,"<h4>$1</h4>").replace(/## (.*)/g,"<h3>$1</h3>").replace(/\n/g,"<br>");
    jQuery(el).html('<div class="hj-result-header"><h3>✅ Resultado</h3><button class="hj-btn-sm" onclick="hjCopy(this)">📋 Copiar</button><button class="hj-btn-sm" onclick="hjPrint()">🖨️ Imprimir</button></div><div class="hj-result-body" id="hjrc">'+f+'</div>');
}
function hjErr(el,msg){
    jQuery(el).html('<div class="hj-error">❌ '+msg+'</div>');
}
function hjCopy(btn){
    navigator.clipboard.writeText(document.getElementById("hjrc").innerText).then(function(){
        btn.textContent="✅ Copiado!";
        setTimeout(function(){btn.textContent="📋 Copiar";},2000);
    });
}
function hjPrint(){
    var w=window.open("","_blank");
    w.document.write("<html><head><title>Hub Jurídico</title><style>body{font-family:Georgia,serif;padding:50px;line-height:1.8;}</style></head><body>"+document.getElementById("hjrc").innerHTML+"</body></html>");
    w.print();
}
jQuery(document).on("click",".hj-tab",function(){
    var p=jQuery(this).closest(".hj-wrap"),id=jQuery(this).data("tab");
    p.find(".hj-tab").removeClass("active");
    p.find(".hj-tc").removeClass("active");
    jQuery(this).addClass("active");
    p.find("#tc-"+id).addClass("active");
});
jQuery(document).on("click",".hj-modal-close",function(){
    jQuery(".hj-modal").removeClass("open");
});

// Dynamic layout injection to resemble Eterno Jurídico / High-end App
jQuery(function($){
    var wrap = $('.hj-wrap');
    if (wrap.length && !wrap.closest('.hj-app-container').length) {
        var ajaxurl = typeof HJ !== 'undefined' ? HJ.ajaxurl : '/wp-admin/admin-ajax.php';
        var base = ajaxurl.replace('wp-admin/admin-ajax.php', '');
        
        var menu = [
            { icon: '🏠', label: 'Dashboard', slug: 'hub-juridico' },
            { icon: '📂', label: 'Processos', slug: 'hj-processos' },
            { icon: '📅', label: 'Prazos', slug: 'hj-prazos' },
            { icon: '👥', label: 'Clientes', slug: 'hj-cliente' },
            { icon: '🏛️', label: 'Previdenciário', slug: 'hj-previdenciario' },
            { icon: '📝', label: 'Petições', slug: 'hj-peticoes' },
            { icon: '📄', label: 'Contratos', slug: 'hj-contratos' },
            { icon: '🔍', label: 'Analisador', slug: 'hj-analisador' },
            { icon: '⚖️', label: 'Jurisprudência', slug: 'hj-jurisprudencia' }
        ];

        // Add additional pro items if available
        menu.push({ icon: '💰', label: 'Financeiro', slug: 'hj-financeiro' });
        menu.push({ icon: '📋', label: 'Kanban', slug: 'hj-kanban' });
        menu.push({ icon: '🎯', label: 'CRM & Atendimento', slug: 'hj-crm' });
        menu.push({ icon: '📊', label: 'Relatórios', slug: 'hj-relatorios' });
        menu.push({ icon: '⏱️', label: 'Horas', slug: 'hj-horas' });
        
        var currentSlug = window.location.pathname.split('/').filter(Boolean).pop() || 'hub-juridico';
        
        var sidebarHtml = '<aside class="hj-sidebar"><div class="hj-sidebar-logo"><span class="hj-logo-icon">⚖️</span></div><nav class="hj-sidebar-nav">';
        menu.forEach(function(item) {
            var activeClass = (currentSlug.indexOf(item.slug) > -1) ? 'active' : '';
            sidebarHtml += '<a href="' + base + item.slug + '" class="hj-nav-item ' + activeClass + '" title="' + item.label + '"><span class="hj-nav-icon">' + item.icon + '</span><span class="hj-nav-label">' + item.label + '</span></a>';
        });
        sidebarHtml += '</nav></aside>';
        
        var headerHtml = '<header class="hj-top-header"><div class="hj-header-search"><input type="text" placeholder="Pesquisar no Hub..." /><span class="hj-search-icon">🔍</span></div><div class="hj-header-profile"><span class="hj-notification-icon">🔔</span><div class="hj-user-avatar">👤</div><div class="hj-user-info"><span class="hj-user-name">Eterno Advogado</span><span class="hj-user-status">● Online</span></div></div></header>';
        
        wrap.wrap('<div class="hj-app-container"><main class="hj-main-content"><div class="hj-page-body"></div></main></div>');
        var main = $('.hj-main-content');
        main.prepend(headerHtml);
        $('.hj-app-container').prepend(sidebarHtml);
    }
});
</script>
HTML;
    }

    private function need_login(): string { return '<div class="hj-login-wall"><div class="hj-lw-icon">🔒</div><h2>Acesso Restrito</h2><p>Faça login para acessar o Hub Jurídico.</p><a class="hj-btn" href="'.wp_login_url(get_permalink()).'">Fazer Login</a></div>'; }

    public function sc_dashboard(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $user=wp_get_current_user(); $name=get_option('hj_office_name','Hub Jurídico'); $base=home_url('/');
        ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">⚖️ <?=esc_html($name)?></div><div style="font-size:.85em;opacity:.85">👤 <?=esc_html($user->display_name)?></div></div>
            <div class="hj-stats"><div class="hj-stat"><div class="hj-stat-n" id="st-proc">—</div><div class="hj-stat-l">Processos</div></div><div class="hj-stat warn"><div class="hj-stat-n" id="st-urg">—</div><div class="hj-stat-l">Prazos Urgentes</div></div><div class="hj-stat danger"><div class="hj-stat-n" id="st-venc">—</div><div class="hj-stat-l">Prazos Vencidos</div></div><div class="hj-stat"><div class="hj-stat-n" id="st-cli">—</div><div class="hj-stat-l">Clientes</div></div></div>
            <div class="hj-grid">
                <a href="<?=$base?>hj-peticoes" class="hj-mod"><div class="hj-mod-icon">📝</div><div class="hj-mod-title">Petições</div><div class="hj-mod-desc">Criar com IA</div></a>
                <a href="<?=$base?>hj-contratos" class="hj-mod"><div class="hj-mod-icon">📄</div><div class="hj-mod-title">Contratos</div><div class="hj-mod-desc">Criar com IA</div></a>
                <a href="<?=$base?>hj-analisador" class="hj-mod"><div class="hj-mod-icon">🔍</div><div class="hj-mod-title">Analisador</div><div class="hj-mod-desc">Peças e riscos</div></a>
                <a href="<?=$base?>hj-processos" class="hj-mod"><div class="hj-mod-icon">📂</div><div class="hj-mod-title">Processos</div><div class="hj-mod-desc">Gestão completa</div></a>
                <a href="<?=$base?>hj-prazos" class="hj-mod"><div class="hj-mod-icon">📅</div><div class="hj-mod-title">Prazos</div><div class="hj-mod-desc">Controle total</div></a>
                <a href="<?=$base?>hj-jurisprudencia" class="hj-mod"><div class="hj-mod-icon">⚖️</div><div class="hj-mod-title">Jurisprudência</div><div class="hj-mod-desc">Busca inteligente</div></a>
                <a href="<?=$base?>hj-financeiro" class="hj-mod"><div class="hj-mod-icon">💰</div><div class="hj-mod-title">Financeiro</div><div class="hj-mod-desc">Receitas e despesas</div></a>
                <a href="<?=$base?>hj-kanban" class="hj-mod"><div class="hj-mod-icon">📋</div><div class="hj-mod-title">Kanban</div><div class="hj-mod-desc">Tarefas ágeis</div></a>
                <a href="<?=$base?>hj-crm" class="hj-mod"><div class="hj-mod-icon">🎯</div><div class="hj-mod-title">CRM</div><div class="hj-mod-desc">Funil de clientes</div></a>
                <a href="<?=$base?>hj-relatorios" class="hj-mod"><div class="hj-mod-icon">📊</div><div class="hj-mod-title">Relatórios</div><div class="hj-mod-desc">Análises completas</div></a>
                <a href="<?=$base?>hj-horas" class="hj-mod"><div class="hj-mod-icon">⏱️</div><div class="hj-mod-title">Horas</div><div class="hj-mod-desc">Timesheet</div></a>
                <a href="<?=$base?>hj-previdenciario" class="hj-mod"><div class="hj-mod-icon">🏛️</div><div class="hj-mod-title">Previdenciário</div><div class="hj-mod-desc">Módulo completo</div></a>
                <a href="<?=$base?>hj-cliente" class="hj-mod"><div class="hj-mod-icon">👥</div><div class="hj-mod-title">Portal Cliente</div><div class="hj-mod-desc">Área exclusiva</div></a>
            </div>
        </div>
        <script>jQuery(function($){$.post(HJ.ajaxurl,{action:'hj_get_processos',nonce:HJ.nonce},function(r){if(r.success)$('#st-proc').text(r.data.processos.length);});$.post(HJ.ajaxurl,{action:'hj_get_clientes',nonce:HJ.nonce},function(r){if(r.success)$('#st-cli').text(r.data.clientes.length);});$.post(HJ.ajaxurl,{action:'hj_get_prazos',nonce:HJ.nonce},function(r){if(r.success){$('#st-urg').text(r.data.prazos.filter(function(p){return p.urgente&&!p.vencido;}).length);$('#st-venc').text(r.data.prazos.filter(function(p){return p.vencido;}).length);}});})</script>
        <?php return ob_get_clean();
    }

    public function sc_peticoes(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">📝 Criador de Petições</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-tabs"><button class="hj-tab active" data-tab="inicial">Petição Inicial</button><button class="hj-tab" data-tab="contestacao">Contestação</button><button class="hj-tab" data-tab="recurso">Recurso</button><button class="hj-tab" data-tab="parecer">Parecer</button></div>
            <div id="tc-inicial" class="hj-tc active"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Dados da Petição</h3>
                <div class="hj-fg"><label>Tipo de Ação</label><select id="pi-tipo"><option>Ação de Cobrança</option><option>Indenização por Danos Morais</option><option>Indenização por Danos Materiais</option><option>Ação Trabalhista</option><option>Alimentos</option><option>Divórcio</option><option>Usucapião</option><option>Mandado de Segurança</option><option>Habeas Corpus</option><option>Ação de Despejo</option><option>Execução</option></select></div>
                <div class="hj-fg"><label>Vara / Tribunal</label><input id="pi-vara" type="text" placeholder="Ex: 3ª Vara Cível de Recife/PE"></div>
                <div class="hj-frow"><div class="hj-fg"><label>Autor</label><input id="pi-autor" type="text"></div><div class="hj-fg"><label>CPF/CNPJ do Autor</label><input id="pi-cpf-autor" type="text"></div></div>
                <div class="hj-frow"><div class="hj-fg"><label>Réu</label><input id="pi-reu" type="text"></div><div class="hj-fg"><label>CPF/CNPJ do Réu</label><input id="pi-cpf-reu" type="text"></div></div>
                <div class="hj-frow"><div class="hj-fg"><label>Advogado</label><input id="pi-adv" type="text"></div><div class="hj-fg"><label>OAB nº</label><input id="pi-oab" type="text"></div></div>
                <div class="hj-fg"><label>Valor da Causa</label><input id="pi-valor" type="text" placeholder="R$ 0,00"></div>
                <div class="hj-fg"><label>Fatos</label><textarea id="pi-fatos" rows="5" placeholder="Descreva os fatos..."></textarea></div>
                <div class="hj-fg"><label>Pedidos</label><textarea id="pi-pedidos" rows="3" placeholder="Liste os pedidos..."></textarea></div>
                <div class="hj-fg"><label>Fundamentos</label><input id="pi-fund" type="text" placeholder="Art. 186 CC, Súmula 227 STJ..."></div>
                <button class="hj-btn full" id="btn-pi">⚡ Gerar com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-pi"><div class="hj-placeholder"><div class="hj-placeholder-icon">📝</div><p>Preencha e clique em Gerar</p></div></div></div></div></div>
            <div id="tc-contestacao" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Contestação</h3>
                <div class="hj-fg"><label>Resumo da Petição do Autor</label><textarea id="ct-inicial" rows="5" placeholder="Cole ou resuma o que o autor alegou..."></textarea></div>
                <div class="hj-frow"><div class="hj-fg"><label>Réu (seu cliente)</label><input id="ct-reu" type="text"></div><div class="hj-fg"><label>Autor</label><input id="ct-autor" type="text"></div></div>
                <div class="hj-fg"><label>Fundamentos da Defesa</label><textarea id="ct-fund" rows="4" placeholder="Argumentos de defesa..."></textarea></div>
                <button class="hj-btn full" id="btn-ct">⚡ Gerar Contestação com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-ct"><div class="hj-placeholder"><div class="hj-placeholder-icon">🛡️</div><p>Preencha para gerar</p></div></div></div></div></div>
            <div id="tc-recurso" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Recurso</h3>
                <div class="hj-fg"><label>Tipo</label><select id="rec-tipo"><option>Apelação</option><option>Agravo de Instrumento</option><option>Agravo Interno</option><option>Recurso Especial (STJ)</option><option>Recurso Extraordinário (STF)</option><option>Embargos de Declaração</option></select></div>
                <div class="hj-fg"><label>Tribunal</label><input id="rec-tribunal" type="text" placeholder="Ex: TJPE, STJ..."></div>
                <div class="hj-fg"><label>Decisão Recorrida</label><textarea id="rec-decisao" rows="4" placeholder="O que foi decidido..."></textarea></div>
                <div class="hj-fg"><label>Fundamentos</label><textarea id="rec-fund" rows="3" placeholder="Por que deve ser reformada..."></textarea></div>
                <div class="hj-fg"><label>Pedido Recursal</label><textarea id="rec-pedido" rows="2"></textarea></div>
                <button class="hj-btn full" id="btn-rec">⚡ Gerar Recurso com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-rec"><div class="hj-placeholder"><div class="hj-placeholder-icon">⬆️</div><p>Preencha para gerar</p></div></div></div></div></div>
            <div id="tc-parecer" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Parecer</h3>
                <div class="hj-frow"><div class="hj-fg"><label>Consulente</label><input id="par-cons" type="text"></div><div class="hj-fg"><label>Área</label><select id="par-area"><option>Direito Civil</option><option>Empresarial</option><option>Trabalhista</option><option>Tributário</option><option>Penal</option><option>Imobiliário</option><option>Família</option></select></div></div>
                <div class="hj-fg"><label>Assunto</label><input id="par-ass" type="text"></div>
                <div class="hj-fg"><label>Fatos</label><textarea id="par-fatos" rows="4" placeholder="Descreva a situação..."></textarea></div>
                <div class="hj-fg"><label>Questão Jurídica</label><textarea id="par-questao" rows="3" placeholder="Qual pergunta precisa ser respondida?"></textarea></div>
                <button class="hj-btn full" id="btn-par">⚡ Gerar Parecer com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-par"><div class="hj-placeholder"><div class="hj-placeholder-icon">📋</div><p>Preencha para gerar</p></div></div></div></div></div>
        </div>
        <script>jQuery(function($){function ai(data,res){hjLoad(res);$.post(HJ.ajaxurl,{action:'hj_ai_request',nonce:HJ.nonce,type:data.type,data:data.data},function(r){if(r.success)hjResult(res,r.data.result);else hjErr(res,r.data.msg);});}$('#btn-pi').click(function(){ai({type:'peticao',data:{tipo_acao:$('#pi-tipo').val(),vara:$('#pi-vara').val(),autor:$('#pi-autor').val(),cpf_autor:$('#pi-cpf-autor').val(),reu:$('#pi-reu').val(),cpf_reu:$('#pi-cpf-reu').val(),advogado:$('#pi-adv').val(),oab:$('#pi-oab').val(),fatos:$('#pi-fatos').val(),pedidos:$('#pi-pedidos').val(),fundamentos:$('#pi-fund').val(),valor:$('#pi-valor').val()}},'#res-pi');});$('#btn-ct').click(function(){ai({type:'peticao',data:{tipo_acao:'Contestação',vara:'',autor:$('#ct-autor').val(),cpf_autor:'',reu:$('#ct-reu').val(),cpf_reu:'',advogado:'',oab:'',fatos:$('#ct-inicial').val(),pedidos:'Improcedência total',fundamentos:$('#ct-fund').val(),valor:''}},'#res-ct');});$('#btn-rec').click(function(){ai({type:'recurso',data:{tipo_recurso:$('#rec-tipo').val(),tribunal:$('#rec-tribunal').val(),decisao:$('#rec-decisao').val(),fundamentos:$('#rec-fund').val(),pedido:$('#rec-pedido').val()}},'#res-rec');});$('#btn-par').click(function(){ai({type:'parecer',data:{consulente:$('#par-cons').val(),assunto:$('#par-ass').val(),fatos:$('#par-fatos').val(),questao:$('#par-questao').val(),area:$('#par-area').val()}},'#res-par');});})</script>
        <?php return ob_get_clean();
    }

    public function sc_contratos(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">📄 Criador de Contratos</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Dados do Contrato</h3>
                <div class="hj-fg"><label>Tipo</label><select id="co-tipo"><option>Prestação de Serviços</option><option>Compra e Venda</option><option>Locação de Imóvel</option><option>Honorários Advocatícios</option><option>Parceria Comercial</option><option>Confidencialidade (NDA)</option><option>Trabalho Autônomo</option><option>Comodato</option><option>Mútuo</option></select></div>
                <div class="hj-frow"><div class="hj-fg"><label>Contratante</label><input id="co-a" type="text"></div><div class="hj-fg"><label>CPF/CNPJ</label><input id="co-cpf-a" type="text"></div></div>
                <div class="hj-frow"><div class="hj-fg"><label>Contratada</label><input id="co-b" type="text"></div><div class="hj-fg"><label>CPF/CNPJ</label><input id="co-cpf-b" type="text"></div></div>
                <div class="hj-fg"><label>Objeto</label><textarea id="co-obj" rows="3" placeholder="Descreva o objeto do contrato..."></textarea></div>
                <div class="hj-frow"><div class="hj-fg"><label>Valor</label><input id="co-val" type="text" placeholder="R$ 0,00"></div><div class="hj-fg"><label>Pagamento</label><input id="co-pag" type="text" placeholder="Ex: PIX mensal"></div></div>
                <div class="hj-frow"><div class="hj-fg"><label>Prazo</label><input id="co-prazo" type="text" placeholder="Ex: 12 meses"></div><div class="hj-fg"><label>Foro</label><input id="co-foro" type="text" placeholder="Ex: Comarca de Recife/PE"></div></div>
                <div class="hj-fg"><label>Observações</label><textarea id="co-obs" rows="2"></textarea></div>
                <button class="hj-btn full" id="btn-co">⚡ Gerar Contrato com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-co"><div class="hj-placeholder"><div class="hj-placeholder-icon">📄</div><p>Preencha e clique em Gerar</p></div></div></div></div>
        </div>
        <script>jQuery(function($){$('#btn-co').click(function(){hjLoad('#res-co');$.post(HJ.ajaxurl,{action:'hj_ai_request',nonce:HJ.nonce,type:'contrato',data:{tipo:$('#co-tipo').val(),parte_a:$('#co-a').val(),cpf_a:$('#co-cpf-a').val(),parte_b:$('#co-b').val(),cpf_b:$('#co-cpf-b').val(),objeto:$('#co-obj').val(),valor:$('#co-val').val(),pagamento:$('#co-pag').val(),prazo:$('#co-prazo').val(),foro:$('#co-foro').val(),obs:$('#co-obs').val()}},function(r){if(r.success)hjResult('#res-co',r.data.result);else hjErr('#res-co',r.data.msg);});});})</script>
        <?php return ob_get_clean();
    }

    public function sc_analisador(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">🔍 Analisador Jurídico</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-tabs"><button class="hj-tab active" data-tab="pecas">Análise de Peças</button><button class="hj-tab" data-tab="riscos">Análise de Riscos</button></div>
            <div id="tc-pecas" class="hj-tc active"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Cole a Peça Jurídica</h3><div class="hj-fg"><textarea id="ap-texto" rows="18" placeholder="Cole aqui o texto completo..."></textarea></div><button class="hj-btn full" id="btn-ap">🔍 Analisar com IA</button></div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-ap"><div class="hj-placeholder"><div class="hj-placeholder-icon">🔍</div><p>Cole uma peça e clique em analisar</p></div></div></div></div></div>
            <div id="tc-riscos" class="hj-tc"><div class="hj-row"><div class="hj-col"><div class="hj-card"><h3>Análise de Risco</h3>
                <div class="hj-frow"><div class="hj-fg"><label>Área</label><select id="ar-area"><option>Direito Civil</option><option>Trabalhista</option><option>Tributário</option><option>Empresarial</option><option>Penal</option><option>Consumidor</option><option>Família</option><option>Imobiliário</option></select></div><div class="hj-fg"><label>Objetivo</label><input id="ar-obj" type="text" placeholder="Ex: Verificar antes de assinar"></div></div>
                <div class="hj-fg"><label>Texto / Descrição do Caso</label><textarea id="ar-texto" rows="13" placeholder="Cole o contrato ou descreva o caso..."></textarea></div>
                <button class="hj-btn full red" id="btn-ar">🚨 Analisar Risco com IA</button>
            </div></div><div class="hj-col"><div class="hj-card hj-result-wrap" id="res-ar"><div class="hj-placeholder"><div class="hj-placeholder-icon">🚨</div><p>Insira o texto para análise</p></div></div></div></div></div>
        </div>
        <script>jQuery(function($){$('#btn-ap').click(function(){hjLoad('#res-ap');$.post(HJ.ajaxurl,{action:'hj_ai_request',nonce:HJ.nonce,type:'analisar_peca',data:{texto:$('#ap-texto').val()}},function(r){if(r.success)hjResult('#res-ap',r.data.result);else hjErr('#res-ap',r.data.msg);});});$('#btn-ar').click(function(){hjLoad('#res-ar');$.post(HJ.ajaxurl,{action:'hj_ai_request',nonce:HJ.nonce,type:'analisar_risco',data:{texto:$('#ar-texto').val(),area:$('#ar-area').val(),objetivo:$('#ar-obj').val()}},function(r){if(r.success)hjResult('#res-ar',r.data.result);else hjErr('#res-ar',r.data.msg);});});})</script>
        <?php return ob_get_clean();
    }

    public function sc_processos(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">📂 Gestão de Processos</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px"><h3 style="margin:0;border:none;padding:0">Processos</h3><button class="hj-btn" onclick="jQuery('#modal-proc').addClass('open')">+ Novo Processo</button></div>
                <div style="margin-bottom:14px"><input id="proc-search" type="text" placeholder="🔍 Buscar..." style="padding:9px 14px;border:1px solid #d1d5db;border-radius:8px;width:100%;font-size:.9em"></div>
                <div id="hj-proc-list"><div class="hj-loading">Carregando...</div></div>
            </div>
        </div>
        <div id="modal-proc" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Cadastrar Processo</h3><button class="hj-modal-close">✕</button></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nº do Processo</label><input id="p-num" type="text" placeholder="0000000-00.0000.0.00.0000"></div><div class="hj-fg"><label>Status</label><select id="p-status"><option value="ativo">Ativo</option><option value="suspenso">Suspenso</option><option value="arquivado">Arquivado</option><option value="encerrado">Encerrado</option></select></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Cliente</label><input id="p-cli" type="text"></div><div class="hj-fg"><label>Parte Contrária</label><input id="p-opp" type="text"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Tipo de Ação</label><input id="p-tipo" type="text"></div><div class="hj-fg"><label>Valor da Causa</label><input id="p-val" type="text" placeholder="R$ 0,00"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Vara</label><input id="p-vara" type="text"></div><div class="hj-fg"><label>Comarca</label><input id="p-com" type="text"></div></div>
            <div class="hj-fg"><label>Observações</label><textarea id="p-desc" rows="2"></textarea></div>
            <button class="hj-btn full" id="btn-save-proc">💾 Salvar Processo</button>
        </div></div>
        <script>jQuery(function($){var allProcs=[];function loadProcs(){$.post(HJ.ajaxurl,{action:'hj_get_processos',nonce:HJ.nonce},function(r){if(!r.success)return;allProcs=r.data.processos;renderProcs(allProcs);});}function renderProcs(list){if(!list.length){$('#hj-proc-list').html('<div class="hj-empty">Nenhum processo cadastrado.</div>');return;}var sc={ativo:'badge-ativo',suspenso:'badge-suspenso',arquivado:'badge-arquivado',encerrado:'badge-encerrado'};var h='<table class="hj-table"><thead><tr><th>Número</th><th>Cliente</th><th>Parte Contrária</th><th>Vara</th><th>Tipo</th><th>Status</th><th>Valor</th></tr></thead><tbody>';list.forEach(function(p){h+='<tr><td><strong>'+p.numero+'</strong></td><td>'+p.cliente+'</td><td>'+p.parte_contraria+'</td><td>'+p.vara+'</td><td>'+p.tipo+'</td><td><span class="hj-badge '+(sc[p.status]||'')+'">'+p.status+'</span></td><td>'+p.valor+'</td></tr>';});$('#hj-proc-list').html(h+'</tbody></table>');}$('#proc-search').on('input',function(){var q=$(this).val().toLowerCase();renderProcs(allProcs.filter(function(p){return(p.numero+p.cliente+p.tipo).toLowerCase().indexOf(q)>-1;}));});$('#btn-save-proc').click(function(){$.post(HJ.ajaxurl,{action:'hj_save_processo',nonce:HJ.nonce,processo:{numero:$('#p-num').val(),cliente:$('#p-cli').val(),vara:$('#p-vara').val(),comarca:$('#p-com').val(),tipo:$('#p-tipo').val(),status:$('#p-status').val(),valor:$('#p-val').val(),parte_contraria:$('#p-opp').val(),descricao:$('#p-desc').val()}},function(r){if(r.success){$('#modal-proc').removeClass('open');loadProcs();}});});loadProcs();})</script>
        <?php return ob_get_clean();
    }

    public function sc_prazos(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">📅 Controle de Prazos</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-card"><div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:18px"><h3 style="margin:0;border:none;padding:0">Prazos</h3><button class="hj-btn" onclick="jQuery('#modal-prazo').addClass('open')">+ Novo Prazo</button></div><div id="hj-prazo-list"><div class="hj-loading">Carregando...</div></div></div>
        </div>
        <div id="modal-prazo" class="hj-modal"><div class="hj-modal-box"><div class="hj-modal-head"><h3>Cadastrar Prazo</h3><button class="hj-modal-close">✕</button></div>
            <div class="hj-fg"><label>Título</label><input id="pr-tit" type="text" placeholder="Ex: Contestação — Processo 001234"></div>
            <div class="hj-frow"><div class="hj-fg"><label>Nº do Processo</label><input id="pr-proc" type="text"></div><div class="hj-fg"><label>Data Limite</label><input id="pr-data" type="date"></div></div>
            <div class="hj-frow"><div class="hj-fg"><label>Tipo</label><select id="pr-tipo"><option>Contestação</option><option>Recurso</option><option>Manifestação</option><option>Petição</option><option>Audiência</option><option>Diligência</option><option>Outro</option></select></div><div class="hj-fg"><label>Prioridade</label><select id="pr-prio"><option value="alta">Alta</option><option value="media">Média</option><option value="baixa">Baixa</option></select></div></div>
            <button class="hj-btn full" id="btn-save-prazo">💾 Salvar Prazo</button>
        </div></div>
        <script>jQuery(function($){function loadPrazos(){$.post(HJ.ajaxurl,{action:'hj_get_prazos',nonce:HJ.nonce},function(r){if(!r.success||!r.data.prazos.length){$('#hj-prazo-list').html('<div class="hj-empty">Nenhum prazo cadastrado.</div>');return;}var sp={alta:'badge-alta',media:'badge-media',baixa:'badge-baixa'};var h='<table class="hj-table"><thead><tr><th>Título</th><th>Processo</th><th>Data Limite</th><th>Tipo</th><th>Dias</th><th>Prioridade</th></tr></thead><tbody>';r.data.prazos.forEach(function(p){var cls=p.vencido?'venc':p.urgente?'urg':'';var dias=p.vencido?'<span style="color:#dc2626;font-weight:700">VENCIDO</span>':p.dias+' dias';h+='<tr class="'+cls+'"><td><strong>'+p.titulo+'</strong></td><td>'+p.processo+'</td><td>'+p.data_limite+'</td><td>'+p.tipo+'</td><td>'+dias+'</td><td><span class="hj-badge '+(sp[p.prioridade]||'')+'">'+p.prioridade+'</span></td></tr>';});$('#hj-prazo-list').html(h+'</tbody></table>');});}$('#btn-save-prazo').click(function(){$.post(HJ.ajaxurl,{action:'hj_save_prazo',nonce:HJ.nonce,prazo:{titulo:$('#pr-tit').val(),processo:$('#pr-proc').val(),data_limite:$('#pr-data').val(),tipo:$('#pr-tipo').val(),prioridade:$('#pr-prio').val()}},function(r){if(r.success){$('#modal-prazo').removeClass('open');loadPrazos();}});});loadPrazos();})</script>
        <?php return ob_get_clean();
    }

    public function sc_jurisprudencia(): string {
        if (!is_user_logged_in()) return $this->need_login();
        $base=home_url('/'); ob_start(); echo $this->css(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">⚖️ Jurisprudência</div><a class="hj-back" href="<?=$base?>hub-juridico">← Dashboard</a></div>
            <div class="hj-card"><h3>Busca com IA</h3>
                <div class="hj-frow3"><div class="hj-fg"><label>Área</label><select id="ju-area"><option>Direito Civil</option><option>Consumidor</option><option>Trabalhista</option><option>Penal</option><option>Tributário</option><option>Empresarial</option><option>Família</option><option>Administrativo</option><option>Previdenciário</option></select></div><div class="hj-fg"><label>Tribunal</label><select id="ju-trib"><option>STJ</option><option>STF</option><option>TST</option><option>TRF</option><option>TJPE</option><option>TJSP</option><option>TJRJ</option><option>Todos</option></select></div></div>
                <div class="hj-fg"><label>Tema / Palavras-chave</label><input id="ju-tema" type="text" placeholder="Ex: danos morais negativação indevida" style="padding:12px;font-size:1em"></div>
                <div class="hj-fg"><label>Contexto</label><textarea id="ju-ctx" rows="2" placeholder="Descreva brevemente o caso..."></textarea></div>
                <button class="hj-btn" id="btn-ju">🔍 Pesquisar com IA</button>
            </div>
            <div id="res-ju" style="display:none"><div class="hj-card hj-result-wrap"></div></div>
        </div>
        <script>jQuery(function($){$('#btn-ju').click(function(){$('#res-ju').show().find('.hj-card').html('<div class="hj-ai-load"><div class="hj-spinner"></div><p>Pesquisando...</p></div>');$.post(HJ.ajaxurl,{action:'hj_ai_request',nonce:HJ.nonce,type:'jurisprudencia',data:{tema:$('#ju-tema').val(),area:$('#ju-area').val(),tribunal:$('#ju-trib').val(),contexto:$('#ju-ctx').val()}},function(r){var el='#res-ju .hj-card';if(r.success)hjResult(el,r.data.result);else hjErr(el,r.data.msg);});});$('#ju-tema').on('keypress',function(e){if(e.which===13)$('#btn-ju').click();});})</script>
        <?php return ob_get_clean();
    }

    public function sc_cliente(): string {
        $base=home_url('/'); ob_start(); echo $this->css();
        if (!is_user_logged_in()): echo '<div class="hj-wrap"><div class="hj-header"><div class="hj-logo">👥 Portal do Cliente</div></div><div class="hj-card" style="max-width:420px;margin:40px auto;text-align:center"><div style="font-size:56px;margin-bottom:16px">🔒</div><h3>Acesso ao Portal</h3><p style="color:#6b7280;margin-bottom:16px">Faça login para acompanhar seus processos.</p>'.wp_login_form(['echo'=>false,'redirect'=>get_permalink()]).'</div></div>';
        else: $user=wp_get_current_user(); echo $this->js_helpers(); ?>
        <div class="hj-wrap">
            <div class="hj-header"><div class="hj-logo">👥 Portal do Cliente</div><div style="font-size:.85em;opacity:.85">Olá, <?=esc_html($user->display_name)?> · <a href="<?=wp_logout_url(get_permalink())?>" style="color:rgba(255,255,255,.75)">Sair</a></div></div>
            <div class="hj-card"><h3>📂 Meus Processos</h3><div id="cli-procs"><div class="hj-loading">Carregando...</div></div></div>
            <div class="hj-card"><h3>📅 Próximos Prazos</h3><div id="cli-prazos"><div class="hj-loading">Carregando...</div></div></div>
        </div>
        <script>jQuery(function($){$.post(HJ.ajaxurl,{action:'hj_get_processos',nonce:HJ.nonce},function(r){if(!r.success)return;if(r.data.processos.length){var sc={ativo:'badge-ativo',suspenso:'badge-suspenso',arquivado:'badge-arquivado',encerrado:'badge-encerrado'};var h='<table class="hj-table"><thead><tr><th>Número</th><th>Tipo</th><th>Status</th><th>Vara</th></tr></thead><tbody>';r.data.processos.forEach(function(p){h+='<tr><td><strong>'+p.numero+'</strong></td><td>'+p.tipo+'</td><td><span class="hj-badge '+(sc[p.status]||'')+'">'+p.status+'</span></td><td>'+p.vara+'</td></tr>';});$('#cli-procs').html(h+'</tbody></table>');}else{$('#cli-procs').html('<div class="hj-empty">Nenhum processo vinculado.</div>');}});$.post(HJ.ajaxurl,{action:'hj_get_prazos',nonce:HJ.nonce},function(r){if(!r.success)return;var urg=r.data.prazos.filter(function(p){return !p.vencido&&p.dias<=10;});if(urg.length){$('#cli-prazos').html(urg.map(function(p){return '<div class="hj-list-item hj-list-urg"><strong>'+p.titulo+'</strong><br><small>'+p.data_limite+' ('+p.dias+' dias)</small></div>';}).join(''));}else{$('#cli-prazos').html('<div class="hj-empty">✅ Nenhum prazo urgente.</div>');}});})</script>
        <?php endif;
        return ob_get_clean();
    }

    public function page_admin_dash() {
        $api=get_option('hj_api_key','');
        echo '<div class="wrap"><h1>⚖️ Hub Jurídico</h1>';
        if(!$api) echo '<div class="notice notice-warning is-dismissible"><p>⚠️ Chave de API não configurada. <a href="'.admin_url('admin.php?page=hj-settings').'">Configurar →</a></p></div>';
        echo '<p><a href="'.home_url('/hub-juridico').'" target="_blank" class="button button-primary button-large">Abrir Hub Jurídico ↗</a></p></div>';
    }

    public function page_settings() {
        if(isset($_POST['hj_save'])&&check_admin_referer('hj_settings')){
            update_option('hj_api_key',sanitize_text_field($_POST['hj_api_key']??''));
            update_option('hj_office_name',sanitize_text_field($_POST['hj_office_name']??''));
            update_option('hj_primary_color',sanitize_hex_color($_POST['hj_primary_color']??'#1e3a5f'));
            echo '<div class="notice notice-success"><p>✅ Configurações salvas!</p></div>';
        }
        $api=get_option('hj_api_key',''); $name=get_option('hj_office_name','FalandoDireito'); $color=get_option('hj_primary_color','#1e3a5f');
        echo '<div class="wrap" style="max-width:700px"><h1>⚖️ Configurações</h1><form method="post">'.wp_nonce_field('hj_settings','_wpnonce',true,false).'<table class="form-table"><tr><th>Nome do Escritório</th><td><input type="text" name="hj_office_name" value="'.esc_attr($name).'" class="regular-text"></td></tr><tr><th>Chave API Claude</th><td><input type="password" name="hj_api_key" value="'.esc_attr($api).'" class="regular-text"><p class="description">Obtenha em <a href="https://console.anthropic.com" target="_blank">console.anthropic.com</a></p></td></tr><tr><th>Cor Principal</th><td><input type="color" name="hj_primary_color" value="'.esc_attr($color).'"></td></tr></table><p><input type="submit" name="hj_save" class="button button-primary button-large" value="💾 Salvar"></p></form></div>';
    }
}

HubJuridico::get();
require_once HJ_DIR . 'hj-previdenciario.php';
require_once HJ_DIR . 'hj-profissional.php';
