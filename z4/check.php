<?php
require __DIR__.'/../_app/bootstrap.php';header('Content-Type: application/json; charset=UTF-8');
if(!user()){http_response_code(401);echo json_encode(['error'=>'Zaloguj się']);exit;}
$rows=run('SELECT * FROM monitors '.(admin()?'':' WHERE user_id=?').' ORDER BY id LIMIT 100',admin()?[]:[uid()])->fetchAll();
$out=[];
foreach($rows as $r){
 $host=$r['host'];$port=(int)$r['port'];$ip=gethostbyname($host);$up=false;$message='';
 if($ip===$host && !filter_var($ip,FILTER_VALIDATE_IP)){$message='Brak odpowiedzi DNS';}
 else{
  try {
   if(!function_exists('stream_socket_client'))throw new RuntimeException('Hosting blokuje połączenia wychodzące (stream_socket_client).');
   $scheme=$port===443?'tls':'tcp';
   $context=stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'peer_name'=>$host]]);
   $target=$scheme.'://'.($port===443?$host:$ip).':'.$port;
   $socket=@stream_socket_client($target,$errno,$errstr,1.2,STREAM_CLIENT_CONNECT,$context);
   if(!$socket){$message=$errstr?:'Nie można nawiązać połączenia';}
   else{
    stream_set_timeout($socket,1);
    if(in_array($port,[80,443,8080,8000],true)){
       @fwrite($socket,"HEAD / HTTP/1.1\r\nHost: ".$host."\r\nConnection: close\r\n\r\n");
       $response=@fgets($socket,256);
       $up=is_string($response)&&preg_match('#^HTTP/\d(?:\.\d)? \d{3}#',$response)===1;
       if(!$up)$message='Brak odpowiedzi HTTP';
    } else $up=true;
    fclose($socket);
   }
  } catch(Throwable $e){$message=substr($e->getMessage(),0,180);$up=false;}
 }
 $new=$up?'up':'down';
 $fails=(int)$r['fail_count']+($up?0:1); // licznik łącznych nieudanych prób
 $streak=$up?0:(int)$r['fail_streak']+1; // kolejnych nieudanych prób aktualnej awarii
 $since=$up?null:(($r['status']==='down'&&!empty($r['down_since']))?$r['down_since']:date('Y-m-d H:i:s'));
 $seconds=$since?max(0,time()-strtotime((string)$since)):0;
 run('UPDATE monitors SET status=?,fail_count=?,fail_streak=?,down_since=?,last_error=?,last_check=NOW() WHERE id=?',
     [$new,$fails,$streak,$since,$up?null:substr($message,0,255),$r['id']]);
 $out[]=['id'=>(int)$r['id'],'up'=>$up,'status'=>$new,'ip'=>$ip,'error'=>$message,'fails'=>$fails,
         'down_seconds'=>$seconds,'fail_streak'=>$streak,'time'=>date('Y-m-d H:i:s')];
}
echo json_encode(['items'=>$out,'checked'=>date('H:i:s'),'total'=>count($out),'down'=>count(array_filter($out,fn($x)=>!$x['up'])),'fails'=>array_sum(array_column($out,'fails'))],JSON_UNESCAPED_UNICODE);
