<?php
declare(strict_types=1);
/** Agent unit tests (no database, no web server): RouterOS protocol client, Hotspot provisioning, collector. php tests/agent_unit.php */
$procs = [];
$devNull = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' ? 'NUL' : '/dev/null';
foreach ([18801 => '', 18802 => '--old-login', 18803 => '', 18804 => '--no-hotspot'] as $port => $flag) {
    $cmd = [PHP_BINARY, __DIR__ . '/tools/fake_routeros.php', (string) $port];
    if ($flag !== '') { $cmd[] = $flag; }
    $procs[] = proc_open($cmd, [0 => ['file', $devNull, 'r'], 1 => ['file', $devNull, 'w'], 2 => ['file', $devNull, 'w']], $pipes);
}
register_shutdown_function(function () use (&$procs) {
    foreach ($procs as $p) {
        if (!is_resource($p)) { continue; }
        $s = @proc_get_status($p);
        if (function_exists('posix_kill') && !empty($s['pid'])) {
            @posix_kill((int) $s['pid'], 15);
        }
        @proc_terminate($p, 9);
        @proc_close($p);
    }
});
for ($i = 0; $i < 50; $i++) { $all = true; foreach ([18801, 18802, 18803, 18804] as $pt) { $f = @fsockopen('127.0.0.1', $pt, $e, $s, 0.2); if ($f) { fclose($f); } else { $all = false; } } if ($all) { break; } usleep(100000); }
$AGENT = __DIR__ . '/../agent/src';

require_once $AGENT . '/RouterOs.php';
$ok=0;$bad=0; function t($n,$c){global $ok,$bad; $c?$ok++:$bad++; echo ($c?"  ok   ":"  FAIL ").$n."\n";}
foreach ([18801=>'modern', 18802=>'old-login'] as $port=>$mode) {
  echo "== $mode ==\n";
  $ro = new RouterOs(['host'=>'127.0.0.1','port'=>$port,'username'=>'bol-agent','password'=>'secret','timeout'=>3]);
  $ro->connect(); t("login ($mode)", $ro->isConnected());
  $r = $ro->command('/system/resource/print'); t('resource print', ($r[0]['cpu-load']??'')==='7' && str_starts_with($r[0]['version'],'7.14'));
  $id = $ro->add('/ppp/secret',['name'=>'u1','password'=>'p@ss','service'=>'pppoe','profile'=>'default','comment'=>str_repeat('x',130)]); t('add returns id', preg_match('/^\*[0-9a-f]+$/',$id)===1);
  $rows = $ro->find('/ppp/secret',['name'=>'u1']); t('find by name', count($rows)===1 && strlen($rows[0]['comment'])===130 && $rows[0]['disabled']==='false');
  $big = str_repeat('y', 20000); $ro->set('/ppp/secret',$id,['comment'=>$big]); t('16KB+ word (3-byte length)', strlen($ro->find('/ppp/secret',['name'=>'u1'])[0]['comment'])===20000);
  $huge = str_repeat('z', 2*1024*1024+5); $ro->set('/ppp/secret',$id,['comment'=>$huge]); t('2MB word (4-byte length)', strlen($ro->find('/ppp/secret',['name'=>'u1'])[0]['comment'])===strlen($huge));
  try { $ro->add('/ppp/secret',['name'=>'u1']); t('duplicate trap',false);} catch (RouterOsException $e) { t('duplicate -> trap', $e->trap && !$e->connection && str_contains($e->getMessage(),'already exists')); }
  t('connection survives a trap', count($ro->find('/ppp/secret'))===1);
  $ro->set('/ppp/secret',$id,['disabled'=>'yes']); t('disabled yes -> true', $ro->find('/ppp/secret',['name'=>'u1'])[0]['disabled']==='true');
  $ro->unset('/ppp/secret',$id,'comment'); t('unset removes property', !isset($ro->find('/ppp/secret',['name'=>'u1'])[0]['comment']));
  $ro->remove('/ppp/secret',$id); t('remove', count($ro->find('/ppp/secret'))===0);
  try { $ro->command('/nonsense/print'); t('unknown cmd',false);} catch (RouterOsException $e) { t('unknown command -> trap', $e->trap); }
  $ro->close();
  $bad1 = new RouterOs(['host'=>'127.0.0.1','port'=>$port,'username'=>'bol-agent','password'=>'WRONG','timeout'=>3]);
  try { $bad1->connect(); t('bad password',false);} catch (RouterOsException $e) { t('bad password -> auth error', $e->auth && $e->trap); }
}
$dead = new RouterOs(['host'=>'127.0.0.1','port'=>18899,'username'=>'x','password'=>'y','timeout'=>2]);
try { $dead->connect(); t('refused',false);} catch (RouterOsException $e) { t('refused -> connection error', $e->connection); }
// length encoding unit checks
foreach ([0=>"\x00",127=>"\x7f",128=>"\x80\x80",16383=>"\xbf\xff",16384=>"\xc0\x40\x00",2097151=>"\xdf\xff\xff",2097152=>"\xe0\x20\x00\x00"] as $n=>$exp) t("encodeLength($n)", RouterOs::encodeLength($n)===$exp);


foreach (['Logger','RouterOs','Collector','Executor'] as $c) require_once "$AGENT/$c.php";
echo "\n== Hotspot, collector, parsing ==\n";
$ex = new Executor(['1'=>['host'=>'127.0.0.1','port'=>18803,'username'=>'bol-agent','password'=>'secret']], new Logger(null,false));
$ex->setServerRouters([['id'=>1,'name'=>'HS','host'=>'127.0.0.1','port'=>18803,'ssl'=>0,'supports_hotspot'=>1]]);
$spec = fn($d)=>['router_id'=>1,'auth_type'=>'hotspot','desired'=>$d,'username'=>'hs-user','password'=>'pw1','comment'=>'BOL T','profile'=>['name'=>'hs-5m','rate_limit'=>'5120k/5120k','pool'=>null,'shared_users'=>1],'static_ip'=>null,'hash'=>'x'];
$r = $ex->run(['id'=>1,'type'=>'provision','router_id'=>1,'spec'=>$spec('enabled')]); t('hotspot provision', $r['success'], json_encode($r));
$ro=new RouterOs(['host'=>'127.0.0.1','port'=>18803,'username'=>'bol-agent','password'=>'secret']); $ro->connect();
$u=$ro->find('/ip/hotspot/user',['name'=>'hs-user'])[0]??[]; $p=$ro->find('/ip/hotspot/user/profile',['name'=>'hs-5m'])[0]??[];
t('user created with profile + enabled', ($u['profile']??'')==='hs-5m' && ($u['disabled']??'')==='false', json_encode($u));
t('hotspot profile has rate-limit and shared-users', ($p['rate-limit']??'')==='5120k/5120k' && ($p['shared-users']??'')==='1', json_encode($p));
$ro->command('/_sim/add-active',['name'=>'x']); // ppp active noise
$r = $ex->run(['id'=>2,'type'=>'suspend','router_id'=>1,'spec'=>$spec('disabled')]); $u=$ro->find('/ip/hotspot/user',['name'=>'hs-user'])[0];
t('suspend disables hotspot user', $r['success'] && $u['disabled']==='true', json_encode($r));
$r = $ex->run(['id'=>3,'type'=>'remove','router_id'=>1,'spec'=>$spec('absent')]);
t('remove deletes hotspot user', $r['success'] && count($ro->find('/ip/hotspot/user',['name'=>'hs-user']))===0, json_encode($r));
$h=(new Collector())->collect($ex->router(1), ['id'=>1,'supports_hotspot'=>true]);
t('collector tolerates router with empty hotspot active list', $h['active_hotspot']===0 && $h['reachable']);
$ex->closeAll(); $ro->close();
// router WITHOUT hotspot package: collector must not fail
$ex2 = new Executor(['2'=>['host'=>'127.0.0.1','port'=>18804,'username'=>'bol-agent','password'=>'secret']], new Logger(null,false));
$ex2->setServerRouters([['id'=>2,'name'=>'NOHS','host'=>'127.0.0.1','port'=>18804,'ssl'=>0,'supports_hotspot'=>1]]);
$h=(new Collector())->collect($ex2->router(2), ['id'=>2,'supports_hotspot'=>true]); t('hotspot package missing (trap) is tolerated', $h['reachable'] && $h['active_hotspot']===0);
t('uptime parser', Collector::parseUptime('1w2d3h4m5s')===(604800+2*86400+3*3600+4*60+5) && Collector::parseUptime('12:30:05')===45005 && Collector::parseUptime('45s')===45 && Collector::parseUptime('')===0);
echo "$ok passed, $bad failed\n";

exit($bad ? 1 : 0);
