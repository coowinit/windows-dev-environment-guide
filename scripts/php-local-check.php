<?php
// Local XAMPP acceptance, PHP 8.2+. Run from PowerShell outside htdocs.
// php php-local-check.php [--baseline] [--json=PATH] [--expect-prefix=wp_] [--full] [--wp]  | exit 0 pass, 1 warnings, 2 failures
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

function stopUsage($msg) {fwrite(STDERR,"[FAIL] ".$msg.PHP_EOL);exit(2);}
$opts=[];
foreach(array_slice($argv,1) as $arg){
    if(preg_match('/^--(wp|full|help|baseline)$/D',$arg,$m)) $opts[$m[1]]=true;
    elseif(preg_match('/^--(xampp-root|web-root|debug-port|port|host|profile|expect-db|site-tz|expect-prefix|json)=(.+)$/D',$arg,$m)) $opts[$m[1]]=$m[2];
    else stopUsage('Unknown option. Use --help');
}
if(isset($opts['help'])){
 echo "PHP local check 1.2.1 / Windows XAMPP / local HTTP only\n",
 "php php-local-check.php [--profile=base|dev] [--baseline] [--json=PATH] [--expect-prefix=wp_] [--full] [--wp] [--xampp-root=E:/xampp] [--web-root=E:/xampp/htdocs] [--host=localhost] [--port=80] [--debug-port=9003] [--expect-db=NAME] [--site-tz=Asia/Shanghai]\n",
 "Default base checks PHP, MySQL, logs and sessions. dev also requires Xdebug and OPcache. --wp loads local plugins. Exit 0 clean / 1 warning / 2 failed.\n";exit;
}
function lcDir($raw){
    if(!preg_match('~^(?:[a-zA-Z]:/|/(?!/))~',str_replace('\\','/',$raw)) || str_contains($raw,"'")) stopUsage('Use an absolute local directory without apostrophes');
    $r=realpath($raw);
    if(!$r || !is_dir($r) || dirname($r)===$r) stopUsage('Missing or invalid directory: '.$raw);
    return str_replace('\\','/',$r);
}
$x=lcDir($opts['xampp-root']??'E:/xampp');
define('ROOT_DIR',lcDir($opts['web-root']??$x.'/htdocs'));
define('CONFIG',$x.'/php/php.ini');
define('LOG_PATH',$x.'/php/logs/php_error_log');
define('TMP_PATH',$x.'/tmp');
define('WEB_PORT',filter_var($opts['port']??80,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]));
define('DEBUG_TARGET',filter_var($opts['debug-port']??9003,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>65535]]));
if(!DEBUG_TARGET)stopUsage('Invalid debug port');
define('LC_HOST',strtolower($opts['host']??'localhost'));
if(!WEB_PORT || !preg_match('/^(?:localhost|127\.0\.0\.1|(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+test)$/D',LC_HOST)) stopUsage('Use localhost, 127.0.0.1 or a .test host and port 1-65535');
if(!in_array($opts['profile']??'base',['base','dev'],true)) stopUsage('Invalid profile');
define('DEV_MODE',($opts['profile']??'base')==='dev');
$full=isset($opts['full']);$wp=isset($opts['wp']);
if(!$wp && (isset($opts['expect-db']) || isset($opts['site-tz']) || isset($opts['expect-prefix']))) stopUsage('Add --wp for site checks');
if($wp && (!is_file(ROOT_DIR.'/wp-load.php') || !is_file(ROOT_DIR.'/wp-config.php'))) stopUsage('Need wp-load.php and wp-config.php at selected site root');
if(str_starts_with(lcPath(CONFIG),lcPath(ROOT_DIR).'/') || str_starts_with(lcPath(TMP_PATH),lcPath(ROOT_DIR).'/')) stopUsage('Choose the site document root only');
define('BASELINE',isset($opts['baseline']));
if(isset($opts['json'])){
 $dest=$opts['json'];
 $folder=lcDir(dirname($dest));
 if(!preg_match('/^[a-zA-Z0-9_.-]+\.json$/D',basename($dest)) || str_starts_with(lcPath($folder).'/',lcPath(ROOT_DIR).'/') || file_exists($dest)) stopUsage('Use a new JSON file in an absolute private directory outside the web root');
}
// BEGIN SHARED
function lcPath($p) { return strtolower(rtrim(str_replace('\\','/',(string)$p),'/')); }
function lcSnapshot() {
    $keys = explode(' ', 'date.timezone memory_limit upload_max_filesize post_max_size max_input_vars extension_dir error_reporting log_errors xdebug.mode xdebug.start_with_request xdebug.client_host xdebug.client_port xdebug.discover_client_host max_execution_time max_input_time display_errors display_startup_errors max_file_uploads file_uploads default_socket_timeout default_charset allow_url_fopen allow_url_include short_open_tag output_buffering expose_php error_log html_errors report_memleaks ignore_repeated_errors session.save_handler session.save_path session.gc_maxlifetime session.cookie_lifetime session.cookie_secure session.cookie_httponly session.cookie_samesite session.use_strict_mode session.use_only_cookies session.auto_start opcache.enable opcache.enable_cli opcache.validate_timestamps opcache.revalidate_freq opcache.jit opcache.jit_buffer_size upload_tmp_dir');
    $all = ini_get_all(null,true);
    $local=$diff=$ext=[];
    foreach ($keys as $k) {
        $val = $all[$k]['local_value'] ?? null;
        $local[$k] = $val === null ? null : (string)$val;
        if (isset($all[$k]) && $val !== $all[$k]['global_value']) $diff[]=$k;
    }
    foreach(explode(' ','mysqli pdo_mysql pdo_sqlite sqlite3 curl mbstring openssl gd intl zip fileinfo dom SimpleXML exif Phar xdebug Zend_OPcache') as $name) {
        $n = ($name === 'Zend_OPcache') ? 'Zend OPcache' : $name;
        $ext[$name]=extension_loaded($n) ? (phpversion($n) ?: 'loaded') : null;
    }
    $status = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
    return ['api'=>PHP_SAPI,'v'=>PHP_VERSION,'ini'=>php_ini_loaded_file(),'extra'=>(bool)php_ini_scanned_files(),
        'tz'=>date_default_timezone_get(),'time'=>date('Y-m-d H:i:s P'),'epoch'=>time(),'local'=>$local,
        'diff'=>$diff,'ext'=>$ext,'cache'=>!empty($status['opcache_enabled']),'delay'=>(int)ini_get('opcache.file_update_protection')];
}
function lcTemp($dir) {
    if (!$dir || !is_dir($dir)) return false;
    $name=$dir.'/lc-'.bin2hex(random_bytes(12)).'.tmp';
    $h=@fopen($name,'xb');
    if (!$h) return false;
    $s=bin2hex(random_bytes(16));
    try { $ok=fwrite($h,$s)===strlen($s); } finally { fclose($h); }
    try { $ok=$ok && file_get_contents($name)===$s; } finally { $gone=@unlink($name); }
    return $ok && $gone;
}
function lcSession($action,$marker) {
    if (session_status()!==PHP_SESSION_NONE || session_module_name()!=='files' ||
        lcPath(session_save_path())!==lcPath(TMP_PATH)) throw new Exception('Session settings');
    ini_set('session.gc_probability','0');
    if ((int)ini_get('session.gc_probability')!==0) throw new Exception('GC');
    $cli=PHP_SAPI==='cli';
    if ($cli) { ini_set('session.use_cookies','0'); session_cache_limiter(''); }
    session_name('LC'.substr($marker,0,16));
    if ($action==='start' && isset($_COOKIE[session_name()])) throw new Exception('Cookie collision');
    if ($action==='read' && !isset($_COOKIE[session_name()])) throw new Exception('Cookie missing');
    if (!session_start()) throw new Exception('Start');
    $sid=session_id();
    $file=TMP_PATH.'/sess_'.$sid;
    if ($action!=='read') {
        register_shutdown_function(static function() use($file,$cli) {
            if (!$cli && !empty($GLOBALS['lcSent'])) return;
            if(session_status()===PHP_SESSION_ACTIVE) @session_write_close();
            clearstatcache(true,$file);
            if(is_file($file)) @unlink($file);
        });
        $_SESSION['lc']=$marker;
        if (!session_write_close()) throw new Exception('Write');
        clearstatcache(true,$file);
        if (!is_file($file) || !filesize($file)) throw new Exception('Empty');
        if (!$cli) return $sid;
        $_SESSION=[];
        session_id($sid);
        if (!session_start()) throw new Exception('Reopen');
    }
    $ok=($_SESSION['lc']??'')===$marker;
    if(!$ok){session_abort();return false;}
    $gone=session_destroy();
    clearstatcache(true,$file);
    return $ok && $gone && !file_exists($file);
}
// END SHARED

$rows=[];$scope='CLI';
$counts=['PASS'=>0,'WARN'=>0,'FAIL'=>0,'SKIP'=>0];
function report($ok,$label,$bad='FAIL'){
    global $counts,$rows,$scope;
    $state=$ok?'PASS':$bad; ++$counts[$state];
    $rows[]=['Name'=>'PHP '.$scope,'Status'=>$state,'Detail'=>$label,'Advice'=>in_array($state,['WARN','FAIL'])?'See chapters 15 and 16':''];
    echo "[$state] $label\n";
}
function attempt($label,$fn) {
    try { return $fn(); } catch(Throwable $e) { report(false,$label.' - '.$e->getMessage()); return null; }
}
function lcLog($tag,$timestamp) {
    $h=@fopen(LOG_PATH,'rb');
    if (!$h) return false;
    fseek($h,max(0,fstat($h)['size']-65536));
    $tail=stream_get_contents($h);
    fclose($h);
    if (!preg_match('/^\\[([^\\]]+)\\] '.preg_quote($tag,'/').'\\r?$/m',$tail,$m)) return false;
    $t=strtotime($m[1]);
    return str_ends_with($m[1],' Asia/Shanghai') && $t!==false && abs($timestamp-$t)<=5;
}
function scanConfig(){
    $lines=@file(CONFIG, FILE_IGNORE_NEW_LINES);
    if (!$lines) { report(false,'Cannot read '.CONFIG); return; }
    $seen=$legacy=[];
    foreach($lines as $i=>$line){
        if(preg_match('/^\s*\[(PATH|HOST)\s*=/i',$line)) { report(false,'Scoped INI section at line '.($i+1).' - check manually','WARN'); break; }
        if(!preg_match('/^\s*([\w.]+)\s*=\s*(.*)$/',$line,$m)) continue;
        $k=strtolower($m[1]);
        if(in_array($k,['extension','zend_extension'],true)) $k.=':'.md5(strtolower(trim(explode(';',$m[2])[0])));
        $seen[$k][]=$i+1;
        if(preg_match('/^(mysql\.|mssql\.|sybct\.|define_syslog_variables$|asp_tags$|track_errors$|y2k_compliance$|allow_call_time_pass_reference$|safe_mode|register_globals$|register_long_arrays$|magic_quotes)/',$k)) $legacy[]=$k;
    }
    $dups=[];
    foreach($seen as $k=>$nums) if(count($nums)>1) $dups[]=explode(':',$k)[0].'@'.implode(',',$nums);
    report(!$dups,'INI simple duplicate scan: '.(implode(' ',$dups)?:'none'),'WARN');
    report(count($seen['date.timezone']??[])===1,'Single active date.timezone');
    report(!$legacy,'Legacy INI candidates: '.(implode(', ',array_unique($legacy))?:'none'),'WARN');
    $ht=ROOT_DIR.'/.htaccess'; $hits=[];
    if(is_file($ht)){
        $rows=@file($ht);
        if($rows===false){report(false,'Cannot read root .htaccess','WARN');return;}
        foreach($rows as $i=>$l) if(preg_match('/^\s*php_(?:admin_)?(?:value|flag)\s+(\S+)/i',$l,$m)) $hits[]=$m[1].'@'.($i+1);
    }
    report(!$hits,'Root .htaccess PHP override hints: '.(implode(', ',$hits)?:'none'),'WARN');
}
function showEnv($label,$s) {
    global $full;
    $cli=$label==='CLI'; $v=$s['local'];
    foreach(['log_errors','html_errors','opcache.enable','opcache.enable_cli','opcache.validate_timestamps'] as $b) {
        if(isset($v[$b])) $v[$b]=filter_var($v[$b],FILTER_VALIDATE_BOOLEAN)?'1':'0';
    }
    echo "\n--- $label PHP {$s['v']} / {$s['api']} / {$s['time']} ---\n";
    report($s['api']===($cli?'cli':'apache2handler'),'SAPI: '.$s['api']);
    report(lcPath($s['ini'])===lcPath(CONFIG),'Loaded INI: '.$s['ini']);
    report(!$s['extra'] && !$s['diff'],'Extra INI: '.($s['extra']?'yes':'no').' | local/master differences: '.(implode(', ',$s['diff'])?:'none'),'WARN');
    report($s['tz']==='Asia/Shanghai' && $v['date.timezone']===$s['tz'] && str_ends_with($s['time'],'+08:00') && abs(time()-$s['epoch'])<=10,'Timezone and local clock: '.$s['tz']);
    $required=DEV_MODE?$s['ext']:array_intersect_key($s['ext'],array_flip(['mysqli','pdo_mysql','curl','mbstring','openssl','fileinfo','dom','SimpleXML']));
    $missing=array_keys(array_filter($required,fn($x)=>$x===null));
    report(!$missing,'Extensions '.(count($required)-count($missing)).'/'.count($required).' | missing: '.(implode(', ',$missing)?:'none'));
    $paths=['session.save_path'=>TMP_PATH,'upload_tmp_dir'=>TMP_PATH,'extension_dir'=>dirname(CONFIG).'/ext','error_log'=>LOG_PATH];
    $bad=[];
    foreach($paths as $k=>$p) if(lcPath($v[$k])!==lcPath($p)) $bad[]=$k;
    report(!$bad && $v['session.save_handler']==='files' && $v['log_errors']==='1','Session/files, logging and paths'.($bad?' - check '.implode(',',$bad):''));
    $targets=['memory_limit'=>'512M','upload_max_filesize'=>'256M','post_max_size'=>'300M','max_input_vars'=>'5000','max_execution_time'=>$cli?'0':'300','max_input_time'=>$cli?'-1':'300','output_buffering'=>$cli?'0':'4096','html_errors'=>$cli?'0':'1'];
    if(BASELINE){
        report($s['v']==='8.5.13','PHP reference 8.5.13 / actual '.$s['v'],'WARN');
        $targets+=['error_reporting'=>(string)E_ALL,'display_errors'=>'1','display_startup_errors'=>'1','max_file_uploads'=>'20','file_uploads'=>'1','default_socket_timeout'=>'60','default_charset'=>'UTF-8','allow_url_fopen'=>'1','allow_url_include'=>'0','short_open_tag'=>'0','expose_php'=>'1','report_memleaks'=>'1','ignore_repeated_errors'=>'0','session.gc_maxlifetime'=>'1440','session.cookie_lifetime'=>'0','session.cookie_secure'=>'0','session.cookie_httponly'=>'0','session.cookie_samesite'=>'','session.use_strict_mode'=>'0','session.use_only_cookies'=>'1','session.auto_start'=>'0'];
        if(DEV_MODE)$targets+=['opcache.jit'=>'disable','opcache.jit_buffer_size'=>'64M'];
        foreach($targets as $k=>$t){
            $a=$v[$k]??'n/a';
            if($t==='0' && $a==='')$a='0';
            report($a===$t,"$k expected=$t actual=$a",'WARN');
        }
    } elseif(DEV_MODE){
    $d=[];
    foreach($targets as $k=>$t) if(($v[$k] === ''?'0':$v[$k])!==$t) $d[]=$k.'='.$v[$k];
    report(!$d,'Resource limits and SAPI defaults: '.(implode(', ',$d)?:'matched'),'WARN');
    } else report(false,'Reference limits (add --baseline)','SKIP');
    if(!DEV_MODE) report(false,'Xdebug and OPcache requirements (dev only)','SKIP');
    else {
    report($v['xdebug.mode']==='debug' && $v['xdebug.start_with_request']==='trigger' && $v['xdebug.client_host']==='127.0.0.1' && $v['xdebug.client_port']===(string)DEBUG_TARGET && in_array(strtolower((string)$v['xdebug.discover_client_host']),['','0','off'],true) && $v['xdebug.discover_client_host']!==null,'Xdebug '.($s['ext']['xdebug']??'missing').' | debug / trigger / 127.0.0.1:'.DEBUG_TARGET);
    report($v['opcache.enable']==='1' && in_array($v['opcache.enable_cli'],['','0'],true) && $v['opcache.validate_timestamps']==='1' && $v['opcache.revalidate_freq']==='0' && $s['cache']===!$cli,'OPcache runtime '.($s['cache']?'ON':'OFF').' | validate='.$v['opcache.validate_timestamps'].' freq='.$v['opcache.revalidate_freq']);
    }
}

function workerSource($key,$base,$wp){
    global $opts;
    $self=file_get_contents(__FILE__);
    $shared=explode('// END SHARED',explode('// BEGIN SHARED',$self,2)[1],2)[0];
    $head=<<<'WEB'
<?php
if (($_SERVER['REMOTE_ADDR']??'')!=='127.0.0.1' || time()>__EXPIRES__ ||
    !hash_equals('__KEYHASH__',hash('sha256',$_SERVER['HTTP_X_LOCAL_CHECK']??''))) {
    http_response_code(404);exit;
}
header('Cache-Control: no-store');
header('Content-Type: application/json');
ob_start();
WEB;
    $head=strtr($head,['__EXPIRES__'=>time()+180,'__KEYHASH__'=>hash('sha256',$key)]);
    $head.="\nconst TMP_PATH = ".var_export(TMP_PATH,true).";\nconst LC_BASE = ".var_export($base,true).";\n";
    $body=<<<'WEB'
$lcAction=$_GET['task']??'';
$lcReply=null;
try {
    switch($lcAction){
        case 'env': $lcReply=lcSnapshot()+['root'=>realpath($_SERVER['DOCUMENT_ROOT']??'')?:'', 'host'=>strtolower(explode(':',$_SERVER['HTTP_HOST']??'')[0])]; break;
        case 'log':
            $lcReply=time();
            if(lcPath(ini_get('error_log'))!==lcPath('__LOG__')) throw new Exception();
            error_log('PHP_WEB_CHECK_'.LC_BASE); break;
        case 'tmp': $lcReply=[lcTemp(ini_get('upload_tmp_dir')),lcTemp(sys_get_temp_dir())]; break;
        case 'start': case 'read':
            $lcReply=lcSession($lcAction,hash('sha256',$_SERVER['HTTP_X_LOCAL_CHECK'])); break;
        case 'cache':
            $lcFile=__DIR__.'/'.LC_BASE.'-code.php';
            $lcValue=include $lcFile;
            $lcReply=[$lcValue,function_exists('opcache_is_script_cached') && @opcache_is_script_cached($lcFile)];
            break;
        case 'wp':
            if(!__WP__ || !is_file(__DIR__.'/wp-load.php') || !is_file(__DIR__.'/wp-config.php')) throw new Exception();
            global $wpdb;
            $before=error_get_last();
            require __DIR__.'/wp-load.php';
            $actualDb=$wpdb->get_var('SELECT DATABASE()');
            $after=error_get_last();
            $site=parse_url(site_url('/'));
            $extra=['dbLive'=>is_string($actualDb) && $actualDb!=='' && $actualDb===DB_NAME,
                'prefix'=>('__PREFIX__'===''?'unchecked':(hash('sha256',(string)$wpdb->prefix)==='__PREFIX__'?'yes':'no')),
                'siteHost'=>strtolower($site['host']??''),'sitePort'=>$site['port']??80,'siteScheme'=>$site['scheme']??'','sitePath'=>$site['path']??'/',
                'notice'=>$after!==null && $after!==$before,'cronDisabled'=>defined('DISABLE_WP_CRON') && DISABLE_WP_CRON];
            $lcHome=parse_url(home_url('/'));
            $lcReply=$extra+['homeHost'=>strtolower($lcHome['host']??''),'homePort'=>$lcHome['port']??(($lcHome['scheme']??'')==='https'?443:80),'scheme'=>$lcHome['scheme']??'','homePath'=>$lcHome['path']??'/','dbMatch'=>('__DBHASH__'===''?'unchecked':(hash('sha256',(string)DB_NAME)==='__DBHASH__'?'yes':'no')),'version'=>get_bloginfo('version'),'siteTZ'=>wp_timezone_string(),'phpTZ'=>date_default_timezone_get(),
                'siteTime'=>wp_date('Y-m-d H:i:s P'),'memory'=>ini_get('memory_limit'),'limit'=>WP_MEMORY_LIMIT,
                'max'=>WP_MAX_MEMORY_LIMIT,'debug'=>(bool)WP_DEBUG,'debugLog'=>(bool)WP_DEBUG_LOG,
                'display'=>(bool)ini_get('display_errors'),'errors'=>error_reporting()];
            break;
        default: throw new Exception();
    }
    ob_end_clean();
    echo json_encode(['check'=>LC_BASE,'data'=>$lcReply],JSON_THROW_ON_ERROR);
    $lcSent=true;
} catch(Throwable $e) { if(ob_get_level()) ob_end_clean(); http_response_code(500); }
WEB;
    return $head.$shared.strtr($body,['__PREFIX__'=>isset($opts['expect-prefix'])?hash('sha256',$opts['expect-prefix']):'','__DBHASH__'=>isset($opts['expect-db'])?hash('sha256',$opts['expect-db']):'','__WP__'=>$wp?'true':'false','__LOG__'=>addslashes(LOG_PATH)]);
}
function putNew($file,$data) {
    global $owned;
    $h=@fopen($file,'xb');
    if(!$h) throw new Exception('Cannot create '.basename($file));
    $owned[$file]=true;
    try { if(fwrite($h,$data)!==strlen($data)) throw new Exception('Short write'); }
    finally { fclose($h); }
}
function web($task) {
    global $ch,$base;
    curl_setopt($ch,CURLOPT_URL,'http://'.LC_HOST.':'.WEB_PORT.'/'.$base.'.php?task='.$task);
    $body=curl_exec($ch); $code=curl_getinfo($ch,CURLINFO_RESPONSE_CODE);
    $r=is_string($body)?json_decode($body,true):null;
    if($code!==200 || ($r['check']??null)!==$base || !isset($r['data']))
        throw new Exception("$task HTTP $code, curl ".curl_errno($ch).' (expected local PHP JSON)');
    return $r['data'];
}
function cleanLocal(){
    global $owned;
    foreach(array_keys($owned) as $p) {
        clearstatcache(true,$p);
        if(!file_exists($p) || @unlink($p)) unset($owned[$p]);
    }
}
$owned=[];
register_shutdown_function('cleanLocal');
$base='lc-'.bin2hex(random_bytes(12)); $key=bin2hex(random_bytes(32));
$worker=ROOT_DIR.'/'.$base.'.php'; $codeFile=ROOT_DIR.'/'.$base.'-code.php';
ob_start();
echo "PHP LOCAL CHECK 1.2.1 | XAMPP | ".(DEV_MODE?'dev':'base').' | '.($wp?'with WP':'PHP').' | '.LC_HOST.':'.WEB_PORT.' | '.ROOT_DIR."\n";
if(!is_dir(ROOT_DIR) || lcPath(php_ini_loaded_file())!==lcPath(CONFIG) || str_starts_with(lcPath(__FILE__),lcPath(ROOT_DIR).'/')){
    echo "[FAIL] Use the PHP executable for ".CONFIG." and keep this tool outside ".ROOT_DIR."\n";exit(2);
}
$cli=lcSnapshot();
showEnv('CLI',$cli);
scanConfig();
attempt('CLI session',function(){report(lcSession('cli',bin2hex(random_bytes(32))),'CLI session create / persist / read / destroy');});
ob_end_flush();
attempt('CLI temp',function(){
    report(lcTemp(ini_get('upload_tmp_dir')),'CLI upload temp write/read/delete');
    report(lcTemp(sys_get_temp_dir()),'CLI system temp write/read/delete');
});
$tag='PHP_CLI_CHECK_'.$base; $t=time();
if(lcPath(ini_get('error_log'))===lcPath(LOG_PATH)) error_log($tag);
report(lcLog($tag,$t),'CLI log marker + Shanghai timestamp');
try {
    if(!extension_loaded('curl')) throw new Exception('CLI curl missing');
    putNew($worker,workerSource($key,$base,$wp));
    $ch=curl_init();
    curl_setopt_array($ch,[CURLOPT_PROXY=>'',CURLOPT_RESOLVE=>[LC_HOST.':'.WEB_PORT.':127.0.0.1'],
        CURLOPT_IPRESOLVE=>CURL_IPRESOLVE_V4,CURLOPT_COOKIEFILE=>'',CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>20,CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>['X-Local-Check: '.$key,'Cache-Control: no-cache']]);
    $scope='WEB';
    $s=web('env');
    if (lcPath($s['root'])!==lcPath(ROOT_DIR) || $s['host']!==LC_HOST) throw new Exception('Wrong DocumentRoot or Host. Check httpd -S.');
    echo "[INFO] Verified Host + DocumentRoot via loopback\n";
    showEnv('WEB',$s);
    report($s['v']===$cli['v'] && $s['ext']===$cli['ext'],'CLI/Web version lists match (availability checked separately)');
    $delta=[];
    foreach($cli['local'] as $k=>$v) {
        $w=$s['local'][$k];
        if($full) printf("%-31s CLI=%-17s WEB=%s\n",$k,$v??'n/a',$w??'n/a');
        if($v!==$w && !in_array($k,['max_execution_time','max_input_time','output_buffering','html_errors'],true)) $delta[]=$k;
    }
    if($full) foreach($cli['ext'] as $k=>$v) printf("%-31s CLI=%-17s WEB=%s\n",$k,$v??'missing',$s['ext'][$k]??'missing');
    report(!$delta,count($cli['local']).' settings | unexpected differences: '.(implode(', ',$delta)?:'none'),'WARN');
    attempt('Web log',function()use($base){$t=web('log');report(lcLog('PHP_WEB_CHECK_'.$base,$t),'Web log marker + Shanghai timestamp');});
    attempt('Web temp',function(){[$a,$b]=web('tmp');report($a,'Web upload temp write/read/delete');report($b,'Web system temp write/read/delete');});
    attempt('Web session',function(){
        global $owned;
        $sid=web('start');
        if(!is_string($sid) || !preg_match('/^[a-zA-Z0-9,-]{16,256}$/D',$sid)) throw new Exception('Unexpected session id');
        $f=TMP_PATH.'/sess_'.$sid;
        if(is_file($f) && str_contains((string)@file_get_contents($f),hash('sha256',$GLOBALS['key']))) $owned[$f]=true;
        $exists=is_file($f);
        $ok=web('read');
        clearstatcache(true,$f);
        report($exists && $ok && !file_exists($f),'Web session cookie / second request read / destroy');
    });
    if(DEV_MODE) attempt('OPcache',function()use($s,$codeFile){
        if(!$s['cache']) throw new Exception('Web cache inactive or status unavailable');
        if($s['delay']>15){report(false,'OPcache protection >15s, refresh test skipped','WARN');return;}
        $a="<?php return 'A';\n";$b="<?php return 'B';\n";
        putNew($codeFile,$a);
        echo "Checking OPcache, please wait...\n";
        sleep(max(1,$s['delay']+1));
        [$first,$cached]=web('cache');
        [$second,$hot]=web('cache');
        report($first==='A' && $second==='A' && $hot,'Web test script present in OPcache');
        if(file_get_contents($codeFile)!==$a || file_put_contents($codeFile,$b,LOCK_EX)!==strlen($b)) throw new Exception('Test script update failed');
        [$updated]=web('cache');
        report($updated==='B' && $hot,'Cached script updated A -> B without restart');
    });
    if($wp) {
        $scope='WordPress';$prior=$counts;
        attempt('WordPress',function(){
        global $opts;
        $r=web('wp');
        echo "\n--- WordPress runtime (site timezone and PHP timezone may differ) ---\n";
        foreach($r as $k=>$v) echo $k.' = '.(is_bool($v)?($v?'On':'Off'):$v)."\n";
        report(!empty($r['version']) && !empty($r['siteTZ']),'Bootstrap');
        report($r['dbLive'],'SELECT DATABASE() matches DB_NAME');
        foreach(['home','site'] as $u) report($r[$u.'Host']===LC_HOST && $r[$u.'Port']===WEB_PORT && $r[$u.'Path']==='/' && $r[$u==='home'?'scheme':'siteScheme']==='http',$u.' URL matches target');
        foreach(['dbMatch'=>'Configured DB_NAME','prefix'=>'Table prefix'] as $k=>$title) report($r[$k]==='yes',$title,$r[$k]==='unchecked'?'SKIP':'FAIL');
        report(isset($opts['site-tz']) && $r['siteTZ']===$opts['site-tz'],'Site timezone target',isset($opts['site-tz'])?'WARN':'SKIP');
        report(!$r['notice'],'No new last PHP error during bootstrap','WARN');
        report($r['cronDisabled'],'DISABLE_WP_CRON enabled','WARN');
        });
        $status='PASS';
        foreach(['FAIL','WARN','SKIP'] as $kind)if($counts[$kind]>$prior[$kind]){$status=$kind;break;}
        report($status==='PASS','WordPress overall',$status);
    }
    else report(false,'WordPress bootstrap (optional --wp)','SKIP');
} catch(Throwable $e) {report(false,'Web suite incomplete: '.$e->getMessage());}
finally {
    $scope='Cleanup';cleanLocal();
    report(!$owned,'Tracked temporary files removed');
    foreach($owned as $p=>$_) echo 'Check residual: '.(str_contains($p,'sess_')?'test session under tmp':$p)."\n";
}
if(isset($dest)){
    $data=json_encode(['Version'=>'PHP 1.2.1 / '.(DEV_MODE?'dev':'base'),'GeneratedAt'=>date(DATE_ATOM),'Summary'=>$counts,'Results'=>$rows],JSON_PRETTY_PRINT|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    $h=@fopen($dest,'xb');
    if(!$h || fwrite($h,$data)!==strlen($data) || !fclose($h))stopUsage('Report write failed');
}
echo "\nSUMMARY  PASS=".$counts['PASS']."  WARN=".$counts['WARN']."  FAIL=".$counts['FAIL']."  SKIP=".$counts['SKIP']."\n";
exit($counts['FAIL']?2:($counts['WARN']?1:0));
