<?php
function whatsapp_modelos_eventos():array{
 return [
 'mensalidade_gerada'=>['empresa','valor','vencimento'],
 'lembrete_vencimento'=>['empresa','valor','vencimento'],
 'mensalidade_vencida'=>['empresa','valor','vencimento'],
 'pagamento_confirmado'=>['empresa','valor'],
 'chamado_resposta'=>['empresa','chamado']
 ];
}
function whatsapp_parametros(string $codigo,array $dados):array{
 $campos=whatsapp_modelos_eventos()[$codigo]??null;if(!$campos)throw new InvalidArgumentException('Evento inválido.');
 $out=[];foreach($campos as $campo){$v=$dados[$campo]??null;if(!is_string($v)||trim($v)===''||strlen($v)>256||preg_match('/[\x00-\x1f\x7f]/',$v))throw new InvalidArgumentException('Parâmetro inválido.');$out[]=['type'=>'text','text'=>$v];}return $out;
}
