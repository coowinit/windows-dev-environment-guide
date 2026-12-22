<?php
// Run only from PHP CLI. No package installation, INI edits, credentials or external uploads.
// --isolated confirms this WordPress copy and integrations have already been isolated.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$guide=str_replace('\\','/',dirname(__DIR__));
$opt=[];
foreach(array_slice($argv,1) as $part){
 if(in_array($part,['--isolated','--editor-only'],true))$opt[substr($part,2)]=true;
 elseif(preg_match('~^--(xampp-root|web-root|host|port|debug-port|report-dir|expect-db|expect-prefix|site-tz|db-port)=(.+)$~D',$part,$m))$opt[$m[1]]=$m[2];
 else {echo "Unknown option. See chapter 15.\n";exit(2);}
}
$x=$opt['xampp-root']??'E:/xampp';
$root=$opt['web-root']??$x.'/htdocs';
$reports=$opt['report-dir']??'D:/dev-reports/V1.5.3/Finish';
$host=strtolower($opt['host']??'localhost');
$port=$opt['port']??80;
$dbPort=$opt['db-port']??3306;
$debugPort=$opt['debug-port']??9003;
$isolated=isset($opt['isolated']);
$rows=[];
function record($s,$n,$d){
 global $rows;
 $rows[]=['Name'=>$n,'Status'=>$s,'Detail'=>$d,'Advice'=>''];
 echo "[$s] $n - $d\n";
}
function ensure($ok,$message){if(!$ok)throw new RuntimeException($message);}
function sameFilePath($a,$b){return $a&&$b&&realpath($a)&&realpath($b)&&strcasecmp(realpath($a),realpath($b))===0;}
function callTool($args){
 $p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['redirect',1]],$io,null,null,['bypass_shell'=>true]);
 ensure(is_resource($p),'Could not start child process');
 fclose($io[0]);$out=stream_get_contents($io[1]);fclose($io[1]);
 return [proc_close($p),$out];
}
function localRequest($path){
 global $port,$host;
 $h=curl_init("http://{$host}:$port/".$path);
 curl_setopt_array($h,[CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>["{$host}:$port:127.0.0.1"],CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>18,CURLOPT_CONNECTTIMEOUT=>3]);
 return $h;
}
function receivePacket($sock){
 $num=stream_get_line($sock,16,chr(0));
 ensure(is_string($num)&&preg_match('/^[0-9]{1,7}$/D',$num)&&(int)$num<1000000,'Invalid or timed out debugger packet');
 $data='';
 while(strlen($data)<(int)$num){$part=fread($sock,(int)$num-strlen($data));ensure($part!==false&&$part!=='','Debugger disconnected');$data.=$part;}
 ensure(fread($sock,1)===chr(0),'Incomplete debugger packet');
 return $data;
}
function attrVal($data,$name){
 return preg_match('~\\s'.preg_quote($name,'~').'="([^"]*)"~',$data,$m)?html_entity_decode($m[1],ENT_QUOTES|ENT_XML1):'';
}
function commandPacket($conn,$cmd){
 ensure(fwrite($conn,$cmd.chr(0))===strlen($cmd)+1,'Could not send debugger command');
 $r=receivePacket($conn);ensure(!str_contains($r,'<error '),'Debugger rejected '.explode(' ',$cmd)[0]);return $r;
}
function breakpointTest($file,$name){
 global $debugPort;
 $server=@stream_socket_server("tcp://127.0.0.1:$debugPort",$errno,$err);
 if(!$server){record('WARN','Xdebug','Local debugger port unavailable. Stop VS Code listener for an automated rerun.');return;}
 $ch=localRequest($name.'?XDEBUG_TRIGGER=1');
 $multi=curl_multi_init();curl_multi_add_handle($multi,$ch);$conn=null;
 try{
  $end=microtime(true)+7;
  do{
   curl_multi_exec($multi,$running);
   $conn=@stream_socket_accept($server,0);
   if($conn||!$running)break;
   usleep(15000);
  }while(microtime(true)<$end);
  ensure($conn,'No Xdebug trigger connection');
  stream_set_timeout($conn,3);
  $init=receivePacket($conn);$uri=attrVal($init,'fileuri');
  ensure(str_contains($init,'<init ')&&str_starts_with($uri,'file:///')&&!preg_match('/[\\s\\x00]/',$uri),'Unexpected debugger handshake');
  $path=rawurldecode(substr($uri,7));if(preg_match('~^/[A-Za-z]:/~',$path))$path=substr($path,1);
  ensure(sameFilePath($path,$file),'Different debug request. Test cancelled');
  $bp=commandPacket($conn,'breakpoint_set -i 1 -t line -f '.$uri.' -n 7');
  ensure(attrVal($bp,'id')!=='','Breakpoint was not registered');
  $r=commandPacket($conn,'run -i 2');
  ensure(attrVal($r,'status')==='break'&&attrVal($r,'lineno')==='7','Did not stop at line 7');
  $r=commandPacket($conn,'step_over -i 3');
  ensure(attrVal($r,'status')==='break'&&attrVal($r,'lineno')==='9','Did not advance to line 9');
  $v=commandPacket($conn,'property_get -i 4 -n $total');
  ensure(attrVal($v,'type')==='int'&&trim(strip_tags(str_replace(['<![CDATA[',']]>'],'',$v)))==='240','Unexpected total after step');
  commandPacket($conn,'detach -i 5');
  record('PASS','Xdebug','Loopback debugger protocol: line 7 -> 9, total=240');
 }finally{
  if(is_resource($conn))fclose($conn);fclose($server);
  $end=microtime(true)+4;do{curl_multi_exec($multi,$running);if($running)usleep(20000);}while($running&&microtime(true)<$end);
  curl_multi_remove_handle($multi,$ch);curl_multi_close($multi);
 }
}
try{
 if(!isset($opt['editor-only'])){
 foreach([$port,$dbPort,$debugPort] as $num)ensure(filter_var($num,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]),'Invalid port');
 ensure(preg_match('/^(?:localhost|127\.0\.0\.1|(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+test)$/D',$host),'Expected a local host');
 foreach([$x,$root,$reports] as $path)ensure(preg_match('~^(?:[A-Za-z]:/|/(?!/))~',str_replace('\\','/',$path))&&!in_array('..',explode('/',str_replace('\\','/',$path)),true),'Use absolute paths without traversal');
 $root=str_replace('\\','/',realpath($root)?:'');
 $x=str_replace('\\','/',realpath($x)?:'');
 ensure($root&&$x&&dirname($root)!==$root&&dirname($x)!==$x,'Check roots');
 foreach([$x.'/php',$x.'/tmp',$guide] as $inside)ensure(!str_starts_with(strtolower($inside.'/'),strtolower($root.'/')),'Select a dedicated document root');
 ensure(!str_starts_with(strtolower($root.'/'),strtolower($guide.'/')),'Keep sites outside the guide');
 $reports=str_replace('\\','/',$reports);
 foreach([$root,$x.'/htdocs',$guide] as $ban)ensure(!str_starts_with(strtolower($reports.'/'),strtolower($ban.'/')),'Use private reports outside the guide and websites');
 ensure(PHP_VERSION_ID>=80200&&extension_loaded('curl'),'PHP 8.2+ with curl required');
 ensure(sameFilePath(PHP_BINARY,$x.'/php/php.exe')&&sameFilePath(php_ini_loaded_file(),$x.'/php/php.ini'),'Check PHP executable and INI path');
 ensure(is_dir($root)&&!str_starts_with(strtolower(str_replace('\\','/',__FILE__)),strtolower($root.'/')),'Check local paths');
 $tool=$guide.'/scripts/php-local-check.php';$sample=$guide.'/examples/php-test/debug.php';
 ensure(@hash_file('sha256',$tool)==='2f6aa29e3f0bf1fbb2b6418c70f989d7563932d7af86e4b1dc5870496d28f997','Expected V1.5.3 PHP checker missing or changed');
 ensure(@hash_file('sha256',$sample)==='7606c7bce2d4b2e05c4c5934db0eb8dfdbbfc4305ac5896da73fc4601f289780','Debug sample missing or changed');
 $dir=$reports.'/'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
 ensure(@mkdir($dir,0700,true),'Cannot create private report folder');
 $target=$dir.'/php.json';
 $args=[PHP_BINARY,$tool,"--xampp-root=$x","--web-root=$root","--host=$host","--port=$port","--debug-port=$debugPort",'--profile=dev','--full','--baseline','--json='.$target];
 $wp=false;
 if($isolated&&is_file($root.'/wp-config.php')&&is_file($root.'/wp-load.php')){
  $cfg=file_get_contents($root.'/wp-config.php');
  $cfg=preg_replace('~/\\*.*?\\*/~s','',$cfg);
  foreach(['DB_HOST','DB_NAME'] as $k){
    $pattern="~^\\h*define\\s*\\(\\s*['\"]".$k."['\"]\\s*,\\s*['\"]([a-zA-Z0-9_.:-]+)['\"]\\s*\\)~mi";
    if(preg_match_all($pattern,$cfg,$m)===1)$values[$k]=$m[1][0];
  }
  if(preg_match('~^(localhost|127\\.0\\.0\\.1)(:'.$dbPort.')?$~iD',$values['DB_HOST']??'')&&isset($values['DB_NAME'])&&preg_match_all("~^\\h*\\\$table_prefix\\s*=\\s*['\"]([a-zA-Z0-9_]+)['\"]\\s*;~m",$cfg,$pre)===1){
    foreach(['expect-db'=>'DB_NAME','expect-prefix'=>'table prefix'] as $k=>$label){
      if(isset($opt[$k]))ensure(hash_equals($opt[$k],$k==='expect-db'?$values['DB_NAME']:$pre[1][0]),"Independent $label mismatch. Site checks stopped.");
    }
    $args[]='--wp';
    foreach(['expect-db','expect-prefix','site-tz'] as $k)if(isset($opt[$k]))$args[]="--$k=".$opt[$k];
    $wp=true;
  }
  unset($cfg,$values,$pre,$m);
 }
 if(!$wp)record($isolated?'WARN':'SKIP','WordPress','Isolation not confirmed or local root config not recognized. No site page checks.');
 $exact=hash_file('sha256',$x.'/php/php.ini')==='d0d521c900785df3e0e0cf2f9947e3b510d75997c188730dd2254a157fb217dd';
 record($exact?'PASS':'WARN','PHP config',$exact?'Matches saved original':'INI differs from saved original');
 try{
  [$rc,$output]=callTool($args);
  ensure(is_file($target),'No PHP JSON. Check PHP startup or paths');
  $doc=json_decode(file_get_contents($target),true,512,JSON_THROW_ON_ERROR);
  $s=['PASS'=>0,'WARN'=>0,'FAIL'=>0,'SKIP'=>0];
  foreach($doc['Results'] as $item){$s[$item['Status']]++;$rows[]=$item;}
  ensure($s==$doc['Summary']&&$rc===($s['FAIL']?2:($s['WARN']?1:0)),'PHP summary mismatch');
  record('PASS','PHP report','Validated counters and exit code. See individual results.');
  if($wp){
   $wpok=false;foreach($rows as $item)if($item['Detail']==='WordPress overall' && $item['Status']!=='FAIL')$wpok=true;
   ensure($wpok,'WordPress check failed or unavailable');
   foreach(['version','siteTZ','phpTZ','memory','limit','max','debug','debugLog','display','errors'] as $k)
    if(preg_match('/^'.preg_quote($k,'/').' = ([a-zA-Z0-9_.:+\\/-]{1,32})\\s*$/m',$output,$a))$info[]=$k.'='.$a[1];
   if(!empty($info))record('PASS','WordPress snapshot',implode(' ',$info));
  }
 }catch(Throwable $e){record('FAIL','PHP suite',$e->getMessage());$wp=false;}
 if($wp){
  foreach([''=>'Home','wp-login.php'=>'Login page'] as $path=>$label){
   $h=localRequest($path);$html=curl_exec($h);$http=curl_getinfo($h,CURLINFO_RESPONSE_CODE);
   $ok=$http===200&&is_string($html)&&($path?str_contains($html,'loginform'):preg_match('~<body\\b~i',$html));
   record($ok?'PASS':'WARN','WordPress '.$label,"HTTP $http / anonymous response only, redirects disabled");
  }
 }
 $name='lc-'.bin2hex(random_bytes(12)).'.php';$file=$root.'/'.$name;
 $h=@fopen($file,'xb');ensure($h!==false,'Cannot create debug sample');
 try{
  $code=file_get_contents($sample);$written=fwrite($h,$code);fclose($h);ensure($written===strlen($code),'Short write');
  $h=localRequest($name);$body=curl_exec($h);
  ensure(curl_getinfo($h,CURLINFO_RESPONSE_CODE)===200&&str_contains((string)$body,'Final Price: 220')&&str_contains($body,'PHP Debug Test OK'),'Wrong web debug sample response');
  record('PASS','PHP web sample','Final price 220');
  breakpointTest($file,$name);
 }catch(Throwable $e){record('FAIL','Web debugger',$e->getMessage());}
 finally{record(@unlink($file)?'PASS':'FAIL','Debug sample cleanup',$name);}
 }
 try{
  $ps=getenv('SystemRoot').'/System32/WindowsPowerShell/v1.0/powershell.exe';
  ensure(is_file($ps),'Windows PowerShell unavailable');
  $query=<<<'PWS'
$ErrorActionPreference='Stop'
$c=Get-Command code.cmd -CommandType Application -ErrorAction SilentlyContinue | Select-Object -First 1
$path=if($c){$c.Source}else{@('D:\Program Files\Microsoft VS Code\bin\code.cmd',"$env:LOCALAPPDATA\Programs\Microsoft VS Code\bin\code.cmd","$env:ProgramFiles\Microsoft VS Code\bin\code.cmd")|Where-Object {Test-Path -LiteralPath $_ -PathType Leaf}|Select-Object -First 1}
if(!$path){exit 41}
Write-Output ("CLI_PATH="+$path)
& $path --list-extensions --show-versions
exit $LASTEXITCODE
PWS;
  [$rc,$list]=callTool([$ps,'-NoLogo','-NoProfile','-NonInteractive','-Command',$query]);
  if(preg_match('/^CLI_PATH=(.+)$/m',$list,$loc))record('PASS','VS Code','CLI path '.trim($loc[1]));
  ensure($rc===0,$rc===41?'code.cmd not found':'VS Code CLI exit '.$rc.'; verify with T04');
  ensure(preg_match('/^[a-z0-9-]+[.][a-z0-9-]+@\d/im',$list)===1,'VS Code CLI returned an empty inventory');
  foreach(['xdebug.php-debug','editorconfig.editorconfig','dbaeumer.vscode-eslint','charliermarsh.ruff'] as $id){
   $ok=preg_match('/^'.preg_quote($id,'/').'@([0-9.a-z-]+)/im',$list,$m);
   record($ok?'PASS':'WARN','VS Code',$id.' '.($m[1]??'not listed'));
  }
 }catch(Throwable $e){record('WARN','VS Code',$e->getMessage());}
}catch(Throwable $e){record('FAIL','Preflight',$e->getMessage());}
if(!isset($opt['editor-only']))record('SKIP','Manual','VS Code UI, signed-in admin, article layout, media upload and real forms not automated.');
$totals=['PASS'=>0,'WARN'=>0,'FAIL'=>0,'SKIP'=>0];foreach($rows as $r){$totals[$r['Status']]++;if(in_array($r['Status'],['WARN','FAIL']))echo $r['Status'].' '.$r['Name'].' '.$r['Detail'].PHP_EOL;}
echo 'SUMMARY '.json_encode($totals).PHP_EOL;
if(isset($dir)&&is_dir($dir)){
 $out=$dir.'/finish.json';
 if(file_put_contents($out,json_encode(['Version'=>'T05-T06 1.2','GeneratedAt'=>date(DATE_ATOM),'Summary'=>$totals,'Results'=>$rows],JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_UNESCAPED_SLASHES)))echo 'REPORT: '.$out.PHP_EOL;
 else exit(2);
}
exit($totals['FAIL']?2:($totals['WARN']?1:0));
