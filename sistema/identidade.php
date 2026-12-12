<?php
function identidade_saas(): array {
    $c=['nome_sistema'=>'Sistema Automotivo','logo_url'=>'','cor_primaria'=>'#27272A','cor_secundaria'=>'#18181B','mensagem_login'=>'Acesso administrativo'];
    try {
        $r=db()->query('SELECT nome_sistema,logo_url,cor_primaria,cor_secundaria,mensagem_login FROM saas_configuracoes WHERE id=1')->fetch();
        if($r)foreach($c as $k=>$v)if(isset($r[$k])&&$r[$k]!=='')$c[$k]=$r[$k];
    } catch(Throwable $ex) { /* Keep login available before migration. */ }
    foreach(['cor_primaria'=>'#27272A','cor_secundaria'=>'#18181B'] as $k=>$v)if(!preg_match('/^#[0-9a-fA-F]{6}$/D',$c[$k]))$c[$k]=$v;
    if(strtolower($c['cor_primaria'])==='#061b3a')$c['cor_primaria']='#27272A';
    if(strtolower($c['cor_secundaria'])==='#07152d')$c['cor_secundaria']='#18181B';
    // Approved automotive palette takes precedence over legacy saved colors.
    $c['cor_primaria']='#27272A';
    $c['cor_secundaria']='#18181B';
    if(!filter_var($c['logo_url'],FILTER_VALIDATE_URL)||strtolower((string)parse_url($c['logo_url'],PHP_URL_SCHEME))!=='https'||parse_url($c['logo_url'],PHP_URL_USER)!==null)$c['logo_url']='';
    return $c;
}
function contraste_saas(string $hex): string {
    $v=[];foreach([1,3,5] as $i){$n=hexdec(substr($hex,$i,2))/255;$v[]=$n<=0.04045?$n/12.92:pow(($n+0.055)/1.055,2.4);}
    return (0.2126*$v[0]+0.7152*$v[1]+0.0722*$v[2])>0.179?'#000000':'#ffffff';
}
