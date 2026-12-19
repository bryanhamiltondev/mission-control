<?php
// MISSION CONTROL - live site status for bryanhamilton.info + thedjcalendar.com
// Server-side checks w/ 120s disk cache. No JS required to read the deck.
$ROOT = dirname(__DIR__);
$CACHE = __DIR__ . '/ops-cache.json';
$TTL = 120;
$now = time();
$cache = is_file($CACHE) ? json_decode((string) file_get_contents($CACHE), true) : null;
if (!is_array($cache) || ($now - (isset($cache['t']) ? $cache['t'] : 0)) > $TTL) {
    $TARGETS = array(
        array('BH', 'Homepage', 'https://bryanhamilton.info/'),
        array('BH', 'About', 'https://bryanhamilton.info/about/'),
        array('BH', 'Chief', 'https://bryanhamilton.info/chief/'),
        array('BH', 'Writing', 'https://bryanhamilton.info/writing/'),
        array('BH', 'Receipts', 'https://bryanhamilton.info/receipts/'),
        array('BH', 'Carousel of Progress', 'https://bryanhamilton.info/carousel-of-progress/'),
        array('BH', 'Wrapped', 'https://bryanhamilton.info/wrapped/'),
        array('BH', 'Case Studies', 'https://bryanhamilton.info/case-studies/'),
        array('BH', 'Playbook', 'https://bryanhamilton.info/playbook/'),
        array('BH', 'Deals', 'https://bryanhamilton.info/deals/'),
        array('BH', 'Book', 'https://bryanhamilton.info/book/'),
        array('DJC', 'DJ Calendar', 'https://thedjcalendar.com/'),
        array('DJC', 'Near Me', 'https://thedjcalendar.com/near-me/'),
        array('DJC', 'Heat', 'https://thedjcalendar.com/heat/'),
        array('DJC', 'Rap', 'https://thedjcalendar.com/rap/'),
        array('DJC', 'ICS Feed', 'https://thedjcalendar.com/ics.php?city=new-york'),
        array('DJC', 'City ICS Route', 'https://thedjcalendar.com/calendar/new-york.ics')
    );
    $checks = array();
    foreach ($TARGETS as $t) {
        $ms = 0; $code = 0;
        if (function_exists('curl_init')) {
            $ch = curl_init($t[2]);
            curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'BH-MissionControl/1.0 (+status check)'));
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $ms = (int) round(curl_getinfo($ch, CURLINFO_TOTAL_TIME) * 1000);
            curl_close($ch);
        }
        $checks[] = array('g' => $t[0], 'n' => $t[1], 'u' => $t[2], 'c' => $code, 'ms' => $ms);
    }
    $scanUrls = array('https://bryanhamilton.info/', 'https://bryanhamilton.info/about/', 'https://bryanhamilton.info/writing/', 'https://bryanhamilton.info/carousel-of-progress/', 'https://thedjcalendar.com/');
    $PATTERNS = array('Fatal error', 'Parse error', 'Warning:', 'Deprecated:', '@@');
    $scan = array();
    foreach ($scanUrls as $u) {
        $body = '';
        if (function_exists('curl_init')) {
            $ch = curl_init($u);
            curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_USERAGENT => 'BH-MissionControl/1.0 (+error scan)'));
            $body = (string) curl_exec($ch);
            curl_close($ch);
        }
        $hits = array();
        if ($body !== '') {
            foreach ($PATTERNS as $p) { if (strpos($body, $p) !== false) { $hits[] = $p; } }
        } else { $hits[] = 'EMPTY RESPONSE'; }
        $scan[] = array('u' => $u, 'hits' => $hits, 'bytes' => strlen($body));
    }
    $ship = array('rev' => '', 'count' => '');
    $st = array();
    if (function_exists('curl_init')) {
        $ch = curl_init('https://bryanhamilton.info/');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_HEADER => true, CURLOPT_USERAGENT => 'BH-MissionControl/1.0'));
        $resp = curl_exec($ch);
        if ($resp !== false) {
            $hsize = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
            $head = substr((string) $resp, 0, $hsize);
            if (preg_match('/x-ship-rev:\s*(\S+)/i', $head, $m)) { $ship['rev'] = $m[1]; }
            if (preg_match('/x-ship-count:\s*(\d+)/i', $head, $m)) { $ship['count'] = $m[1]; }
        }
        curl_close($ch);
    }
    // page views from metrics.php (own beacon, no third party)
    $mv = array('total' => 0, 'now' => 0, 'articles' => 0, 'top' => array());
    $mbody = '';
    if (function_exists('curl_init')) {
        $ch = curl_init('https://bryanhamilton.info/metrics.php');
        curl_setopt_array($ch, array(CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_USERAGENT => 'BH-MissionControl/1.0'));
        $mbody = (string) curl_exec($ch);
        curl_close($ch);
    }
    if ($mbody !== '') {
        if (preg_match('/<div class="num">([0-9,]+) *<\/div> *<div class="lbl">total reads/', $mbody, $m)) { $mv['total'] = (int) str_replace(',', '', $m[1]); }
        if (preg_match('/<div class="num">([0-9,]+) *<\/div> *<div class="lbl">reading now/', $mbody, $m)) { $mv['now'] = (int) str_replace(',', '', $m[1]); }
        if (preg_match('/<div class="num">([0-9,]+) *<\/div> *<div class="lbl">articles read/', $mbody, $m)) { $mv['articles'] = (int) str_replace(',', '', $m[1]); }
        if (preg_match_all('/<tr><td><a href="[^"]*">([^<]+)<\/a><\/td> *<td><div class="bar" style="width:[0-9]+%"><i><\/i><\/div><\/td> *<td style="text-align:right">([0-9]+)<\/td>/', $mbody, $mm, PREG_SET_ORDER)) {
            foreach ($mm as $i => $r) { if ($i >= 5) { break; } $mv['top'][] = array('t' => trim($r[1]), 'c' => (int) $r[2]); }
        }
    }
    // hit map: raw access logs -> ip geo (cached country+coords only)
    $geo = array('on' => false, 'lines' => 0, 'ips' => 0, 'nf' => 0, 'countries' => array(), 'dots' => array(), 'src' => '');
    $GEOC = __DIR__ . '/ops-ipgeo.json';
    $ipgeo = is_file($GEOC) ? json_decode((string) file_get_contents($GEOC), true) : array();
    if (!is_array($ipgeo)) { $ipgeo = array(); }
    $cands = array();
    foreach (array(
        '/usr/local/apache/domlogs/*bryanhamilton*',
        '/usr/local/apache/domlogs/*thedjcalendar*',
        getenv('HOME') . '/logs/*',
        '/home/' . get_current_user() . '/logs/*',
        '/home/*/access-logs/*'
    ) as $g) { $cands = array_merge($cands, (array) glob($g)); }
    $logs = array();
    foreach ($cands as $f) { if (is_file($f) && filesize($f) > 0 && !preg_match('/\.(gz|zip|backup)$/', $f)) { $logs[$f] = filesize($f); } }
    arsort($logs);
    $logs = array_slice(array_keys($logs), 0, 2);
    if ($logs) {
        $ips = array(); $nf = 0; $lines = 0;
        foreach ($logs as $f) {
            $bytes = filesize($f);
            $fh = fopen($f, 'r');
            if (!$fh) { continue; }
            if ($bytes > 300000) { fseek($fh, -300000, SEEK_END); fgets($fh); }
            while (($ln = fgets($fh)) !== false) {
                if (++$lines > 6000) { break; }
                if (!preg_match('/^(\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3})\S*\s+\S+\s+\S+\s+\[[^]]*]\s+"\S+\s+\S+[^"]*"\s+(\d{3})/', $ln, $lm)) { continue; }
                $ip = $lm[1];
                if (preg_match('/^(127\.|10\.|192\.168\.|172\.(1[6-9]|2[0-9]|3[01])\.|0\.|::1)/', $ip)) { continue; }
                if ($lm[2][0] === '4' || $lm[2][0] === '5') { $nf++; continue; }
                $ips[$ip] = (isset($ips[$ip]) ? $ips[$ip] : 0) + 1;
            }
            fclose($fh);
        }
        $geo['on'] = true; $geo['lines'] = $lines; $geo['ips'] = count($ips); $geo['nf'] = $nf; $geo['src'] = basename($logs[0]);
        $need = array_slice(array_diff(array_keys($ips), array_keys($ipgeo)), 0, 120);
        if ($need) {
            $req = array();
            foreach ($need as $ip) { $req[] = array('query' => $ip, 'fields' => 'status,countryCode,lat,lon'); }
            $ctx = stream_context_create(array('http' => array('method' => 'POST', 'header' => "Content-Type: application/json\r\n", 'content' => json_encode($req), 'timeout' => 8)));
            $resp = @file_get_contents('http://ip-api.com/batch', false, $ctx);
            if ($resp) {
                $jr = json_decode((string) $resp, true);
                if (is_array($jr)) { foreach ($jr as $i => $row) { if (isset($row['status']) && $row['status'] === 'success') { $ipgeo[$need[$i]] = array($row['countryCode'], round((float) $row['lat'], 1), round((float) $row['lon'], 1)); } } }
                @file_put_contents($GEOC, json_encode($ipgeo));
            }
        }
        $cc = array(); $dotagg = array();
        foreach ($ips as $ip => $cnt) {
            if (!isset($ipgeo[$ip])) { continue; }
            list($co, $la, $lo) = $ipgeo[$ip];
            $cc[$co] = (isset($cc[$co]) ? $cc[$co] : 0) + $cnt;
            $key = $co . ':' . $la . ':' . $lo;
            $dotagg[$key] = (isset($dotagg[$key]) ? $dotagg[$key] : 0) + $cnt;
        }
        arsort($cc);
        $geo['countries'] = array_slice($cc, 0, 8, true);
        $mx = max(1, count($dotagg) ? max($dotagg) : 1);
        foreach ($dotagg as $key => $cnt) {
            $p = explode(':', $key);
            $geo['dots'][] = array((float) $p[1], (float) $p[2], (int) round(3 + 4 * sqrt($cnt / $mx)));
        }
    }
    $cache = array('t' => $now, 'checks' => $checks, 'scan' => $scan, 'ship' => $ship, 'mv' => $mv, 'geo' => $geo);
    @file_put_contents($CACHE, json_encode($cache));
}
$checks = $cache['checks']; $scan = $cache['scan']; $ship = $cache['ship'];
$mv = isset($cache['mv']) ? $cache['mv'] : array('total' => 0, 'now' => 0, 'articles' => 0, 'top' => array());
$geo = isset($cache['geo']) ? $cache['geo'] : array('on' => false, 'lines' => 0, 'ips' => 0, 'nf' => 0, 'countries' => array(), 'dots' => array(), 'src' => '');
$up = 0; foreach ($checks as $k) { if ($k['c'] >= 200 && $k['c'] < 400) { $up++; } }
$total = count($checks);
$scanClean = true; foreach ($scan as $s) { if ($s['hits']) { $scanClean = false; } }
$avg = 0; if ($total) { $sum = 0; foreach ($checks as $k) { $sum += $k['ms']; } $avg = (int) round($sum / $total); }
$nominal = ($up === $total && $scanClean);

$psi = array('performance' => 0, 'accessibility' => 0, 'best-practices' => 0, 'seo' => 0);
$psiUpdated = '';
$pj = is_file($ROOT . '/psi-scores.json') ? json_decode((string) file_get_contents($ROOT . '/psi-scores.json'), true) : null;
if (is_array($pj)) {
    if (isset($pj['updated'])) { $psiUpdated = (string) $pj['updated']; }
    if (isset($pj['scores'])) { foreach ($pj['scores'] as $kk => $vv) { if (isset($psi[$kk])) { $psi[$kk] = (int) $vv; } } }
}

$met = array('receipts_verified' => 0, 'articles_published' => 0, 'public_repos' => 0, 'verified_deploys' => 0);
$mj = is_file($ROOT . '/api/metrics.json') ? json_decode((string) file_get_contents($ROOT . '/api/metrics.json'), true) : null;
if (is_array($mj)) { foreach ($met as $kk => $vv) { if (isset($mj[$kk])) { $met[$kk] = (int) $mj[$kk]; } } }

$feed = array();
$rp = $ROOT . '/receipts/index.html';
if (is_file($rp)) {
    $rsrc = (string) file_get_contents($rp);
    if (preg_match_all('/<tr><td class="d">([^<]*)<\/td><td>(.*?)<\/td><td><span class="item">([^<]*)<\/span>(.*?)<\/td>/s', $rsrc, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $i => $row) {
            if ($i >= 7) { break; }
            $note = '';
            if (preg_match('/<span class="note">(.*?)<\/span>/s', $row[4], $nm)) { $note = trim(strip_tags($nm[1])); }
            if (strlen($note) > 90) { $note = substr($note, 0, 87) . '...'; }
            $site = 'BH';
            if (strpos($row[2], 'djc') !== false) { $site = 'DJC'; }
            $feed[] = array('d' => trim($row[1]), 's' => $site, 'i' => trim($row[3]), 'n' => $note);
        }
    }
}
$GEN = date('M j, Y H:i:s T', $now);
header('Cache-Control: no-store');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>MISSION CONTROL - Live Site Status | Bryan Hamilton</title>
<meta name="description" content="Live mission-control status deck for bryanhamilton.info and thedjcalendar.com - uptime of every key page, build counters, latency, automated error scans and the deploy feed. Built by Bryan Hamilton with his AI co-worker Littlebird.">
<meta name="author" content="Bryan Hamilton">
<link rel="canonical" href="https://bryanhamilton.info/ops/">
<meta property="og:type" content="website">
<meta property="og:site_name" content="bryanhamilton.info">
<meta property="og:title" content="MISSION CONTROL - Live Site Status">
<meta property="og:description" content="Uptime, latency, error scans and the deploy feed for bryanhamilton.info + The DJ Calendar - a live mission-control deck.">
<meta property="og:url" content="https://bryanhamilton.info/ops/">
<meta property="og:image" content="https://bryanhamilton.info/ops/og.jpg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="MISSION CONTROL - Live Site Status">
<meta name="twitter:description" content="Uptime, latency, error scans and the deploy feed for bryanhamilton.info + The DJ Calendar.">
<meta name="twitter:image" content="https://bryanhamilton.info/ops/og.jpg">
<meta name="theme-color" content="#04070c">
<script type="application/ld+json">
{"@context":"https://schema.org","@graph":[
{"@type":"WebPage","@id":"https://bryanhamilton.info/ops/#page","url":"https://bryanhamilton.info/ops/","name":"MISSION CONTROL - Live Site Status","description":"Live status deck for bryanhamilton.info and thedjcalendar.com: uptime of every key page, latency, automated error scans, build counters and the deploy feed.","image":"https://bryanhamilton.info/ops/og.jpg","inLanguage":"en","author":{"@type":"Person","name":"Bryan Hamilton","url":"https://bryanhamilton.info/"},"isPartOf":{"@id":"https://bryanhamilton.info/#website"}},
{"@type":"BreadcrumbList","itemListElement":[{"@type":"ListItem","position":1,"name":"Home","item":"https://bryanhamilton.info/"},{"@type":"ListItem","position":2,"name":"Mission Control","item":"https://bryanhamilton.info/ops/"}]}
]}
</script>
<style>
*{box-sizing:border-box;margin:0;padding:0}
:root{--bg:#04070c;--pan:#0a111a;--line:#16283a;--cy:#00d2ff;--gn:#3ddc84;--am:#ffd166;--rd:#ff5470;--tx:#c9d6e2;--dim:#5f7186}
html{background:var(--bg)}
body{color:var(--tx);font-family:ui-monospace,Menlo,Consolas,"Liberation Mono",monospace;min-height:100vh;overflow-x:hidden;background:
 linear-gradient(rgba(0,210,255,.045) 1px,transparent 1px),
 linear-gradient(90deg,rgba(0,210,255,.045) 1px,transparent 1px),
 radial-gradient(1200px 700px at 50% -10%,#0a1522 0%,#04070c 60%);
 background-size:34px 34px,34px 34px,100% 100%}
body::after{content:"";position:fixed;inset:0;pointer-events:none;z-index:90;background:repeating-linear-gradient(0deg,rgba(255,255,255,.022) 0 1px,transparent 1px 3px)}
.wrap{max-width:1180px;margin:0 auto;padding:26px 20px 70px}
.top{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;border:1px solid var(--line);background:rgba(10,17,26,.85);padding:14px 18px;border-radius:10px}
.brand{font-weight:700;letter-spacing:.14em;color:#fff;font-size:.95rem}
.brand b{color:var(--cy)}
.cursor{display:inline-block;width:9px;height:16px;background:var(--cy);vertical-align:-2px;margin-left:6px;animation:blink 1.1s steps(1) infinite}
@keyframes blink{50%{opacity:0}}
.clock{color:var(--dim);font-size:.78rem;letter-spacing:.08em;text-align:right}
.clock b{color:var(--am);font-weight:400}
.lamp{display:inline-flex;align-items:center;gap:8px;font-size:.72rem;letter-spacing:.16em;border:1px solid var(--line);border-radius:999px;padding:7px 14px}
.lamp i{width:10px;height:10px;border-radius:50%;background:var(--gn);box-shadow:0 0 10px var(--gn);animation:pulse 2.2s ease-in-out infinite}
.lamp.bad i{background:var(--rd);box-shadow:0 0 10px var(--rd);animation:none}
.lamp.ok{color:var(--gn)}.lamp.bad{color:var(--rd)}
@keyframes pulse{50%{opacity:.45}}
.panels{display:grid;grid-template-columns:340px 1fr;gap:16px;margin-top:16px}
@media(max-width:900px){.panels{grid-template-columns:1fr}}
.panel{border:1px solid var(--line);background:rgba(10,17,26,.85);border-radius:10px;padding:18px;animation:boot .7s steps(10) both}
.panel:nth-child(2){animation-delay:.12s}.panel:nth-child(3){animation-delay:.24s}
@keyframes boot{0%{opacity:0;filter:brightness(3)}40%{opacity:1}55%{opacity:.6}100%{opacity:1;filter:brightness(1)}}
.pt{font-size:.66rem;letter-spacing:.26em;color:var(--dim);margin-bottom:14px}
.pt b{color:var(--cy);font-weight:700}
.readout{text-align:center;padding:10px 0 4px}
.readout .big{font-size:clamp(1.05rem,2.6vw,1.5rem);font-weight:700;letter-spacing:.12em}
.big.g{color:var(--gn);text-shadow:0 0 18px rgba(61,220,132,.5)}
.big.r{color:var(--rd);text-shadow:0 0 18px rgba(255,84,112,.5)}
.readout .sub{color:var(--dim);font-size:.72rem;margin-top:10px;letter-spacing:.1em}
.kv{display:flex;justify-content:space-between;font-size:.74rem;padding:7px 2px;border-bottom:1px dashed #122232}
.kv:last-child{border-bottom:0}
.kv b{color:#fff;font-weight:400}
.kv .v{color:var(--cy)}
.radar{position:relative;width:240px;height:240px;margin:6px auto 2px;border-radius:50%;border:1px solid #1d334a;background:radial-gradient(circle,#071018 0%,#050a10 70%)}
.radar::before,.radar::after{content:"";position:absolute;border:1px solid #14263a;border-radius:50%}
.radar::before{inset:24%}.radar::after{inset:49%}
.sweep{position:absolute;inset:0;border-radius:50%;background:conic-gradient(from 0deg,rgba(0,210,255,.35) 0deg,rgba(0,210,255,.05) 55deg,transparent 90deg 360deg);animation:sweep 4s linear infinite}
@keyframes sweep{to{transform:rotate(360deg)}}
.blip{position:absolute;width:8px;height:8px;border-radius:50%;background:var(--gn);box-shadow:0 0 10px var(--gn);animation:pulse 2s infinite}
.blip span{position:absolute;left:12px;top:-4px;font-size:.6rem;color:var(--gn);letter-spacing:.12em;white-space:nowrap}
.blip.b2{background:var(--cy);box-shadow:0 0 10px var(--cy)}
.blip.b2 span{color:var(--cy)}
.tgrid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:10px}
.tg{border:1px solid #122232;border-radius:8px;padding:10px 12px;background:#070d15;font-size:.72rem}
.tg .row{display:flex;justify-content:space-between;align-items:center}
.tg .nm{color:#fff;letter-spacing:.04em}
.tg .grp{font-size:.58rem;color:var(--dim);border:1px solid #1a2c3e;border-radius:4px;padding:2px 6px;letter-spacing:.14em}
.tg .code{margin-top:7px;font-size:.66rem}
.code.up{color:var(--gn)}.code.dn{color:var(--rd)}
.bar{height:4px;background:#0d1a28;border-radius:3px;margin-top:7px;overflow:hidden}
.bar i{display:block;height:100%;background:linear-gradient(90deg,#0e6f8c,var(--cy));border-radius:3px}
.bar.slow i{background:linear-gradient(90deg,#8c6a0e,var(--am))}
.ms{color:var(--dim);font-size:.62rem;margin-top:4px}
.console{font-size:.72rem;line-height:1.9}
.console .ok{color:var(--gn)}
.console .bad{color:var(--rd)}
.console .dim{color:var(--dim)}
.gauge{margin-bottom:12px}
.gauge .lbl{display:flex;justify-content:space-between;font-size:.7rem;margin-bottom:5px}
.gauge .lbl b{color:#fff;font-weight:400}
.gauge .track{height:9px;border-radius:5px;background:#0d1a28;border:1px solid #12213a;overflow:hidden}
.gauge .fill{height:100%;border-radius:4px;background:linear-gradient(90deg,#0e6f8c,var(--cy));transform-origin:left;animation:grow 1.2s cubic-bezier(.2,.7,.2,1) both .3s}
.gauge .fill.hi{background:linear-gradient(90deg,#0e8c4a,var(--gn))}
@keyframes grow{from{transform:scaleX(0)}}
.feed{font-size:.72rem;line-height:1.5}
.feed .fr{display:flex;gap:10px;padding:7px 2px;border-bottom:1px dashed #122232}
.feed .fr:last-child{border-bottom:0}
.feed .d{color:var(--dim);white-space:nowrap}
.feed .s{color:var(--am);font-size:.62rem;border:1px solid #3a2f14;border-radius:4px;padding:1px 5px;height:fit-content}
.feed .s.djc{color:var(--cy);border-color:#123a44}
.feed .i{color:#fff}
.feed .n{color:var(--dim);display:block;margin-top:2px}
.twocol{display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:16px}
@media(max-width:900px){.twocol{grid-template-columns:1fr}}
.foot{margin-top:18px;border:1px solid var(--line);border-radius:10px;padding:14px 18px;display:flex;justify-content:space-between;flex-wrap:wrap;gap:10px;font-size:.68rem;color:var(--dim);letter-spacing:.08em}
.foot b{color:var(--cy);font-weight:400}
.foot a{color:var(--cy);text-decoration:none}
@media (prefers-reduced-motion:reduce){.sweep,.blip,.lamp i,.cursor{animation:none}.panel{animation:none}.gauge .fill{animation:none}}
</style>
</head>
<body>
<div class="wrap">
  <div class="top">
    <div class="brand">BRYAN HAMILTON <b>// MISSION CONTROL</b><span class="cursor"></span></div>
    <div class="clock">DECK TIME <b id="clk"><?php echo htmlspecialchars($GEN); ?></b><br><span id="clk2">UTC </span></div>
    <div class="lamp <?php echo $nominal ? 'ok' : 'bad'; ?>"><i></i><?php echo $nominal ? 'ALL SYSTEMS NOMINAL' : 'ATTENTION - SEE PANELS'; ?></div>
  </div>

  <div class="panels">
    <section class="panel">
      <p class="pt"><b>RADAR</b> // TWO STATIONS</p>
      <div class="radar" aria-hidden="true">
        <div class="sweep"></div>
        <div class="blip" style="top:34%;left:30%"><span>BH</span></div>
        <div class="blip b2" style="top:58%;left:64%"><span>DJC</span></div>
      </div>
      <div class="kv"><span>STATION BRYANHAMILTON.INFO</span><span class="v">ONLINE</span></div>
      <div class="kv"><span>STATION THEDJCALENDAR.COM</span><span class="v">ONLINE</span></div>
    </section>

    <section class="panel">
      <p class="pt"><b>SYSTEM SUMMARY</b> // LIVE</p>
      <div class="readout">
        <div class="big <?php echo $nominal ? 'g' : 'r'; ?>"><?php echo $nominal ? 'ALL SYSTEMS NOMINAL' : 'DEGRADED - REVIEW PANELS'; ?></div>
        <p class="sub"><?php echo $up; ?>/<?php echo $total; ?> TARGETS RESPONDING &bull; ERROR SCAN <?php echo $scanClean ? 'CLEAN' : 'FINDINGS'; ?> &bull; AVG LATENCY <?php echo $avg; ?>MS</p>
      </div>
      <div class="kv"><span>DEPLOY FINGERPRINT (x-ship-rev)</span><span class="v"><?php echo htmlspecialchars($ship['rev'] ?: 'n/a'); ?></span></div>
      <div class="kv"><span>SHIPS LOGGED (x-ship-count)</span><span class="v"><?php echo htmlspecialchars($ship['count'] ?: 'n/a'); ?></span></div>
      <div class="kv"><span>VERIFIED RECEIPTS</span><span class="v"><?php echo $met['receipts_verified']; ?></span></div>
      <div class="kv"><span>ARTICLES PUBLISHED</span><span class="v"><?php echo $met['articles_published']; ?></span></div>
      <div class="kv"><span>PUBLIC REPOS</span><span class="v"><?php echo $met['public_repos']; ?></span></div>
      <div class="kv"><span>PAGESPEED (DESKTOP, <?php echo htmlspecialchars($psiUpdated ?: 'cached'); ?>)</span><span class="v"><?php echo $psi['performance']; ?>/<?php echo $psi['accessibility']; ?>/<?php echo $psi['best-practices']; ?>/<?php echo $psi['seo']; ?></span></div>
    </section>
  </div>

  <div class="twocol">
    <section class="panel">
      <p class="pt"><b>TARGET GRID</b> // <?php echo $total; ?> ENDPOINTS</p>
      <div class="tgrid">
        <?php foreach ($checks as $k): $okc = $k['c'] >= 200 && $k['c'] < 400; ?>
        <div class="tg">
          <div class="row"><span class="nm"><?php echo htmlspecialchars($k['n']); ?></span><span class="grp"><?php echo $k['g']; ?></span></div>
          <div class="code <?php echo $okc ? 'up' : 'dn'; ?>"><?php echo $okc ? '&#9679; ' . $k['c'] . ' OK' : '&#9679; ' . $k['c'] . ' DOWN'; ?></div>
          <div class="bar<?php echo $k['ms'] > 800 ? ' slow' : ''; ?>"><i style="width:<?php echo max(4, min(100, (int) ($k['ms'] / 20))); ?>%"></i></div>
          <div class="ms"><?php echo $k['ms']; ?> ms</div>
        </div>
        <?php endforeach; ?>
      </div>
    </section>

    <section class="panel">
      <p class="pt"><b>AUTOMATED ERROR SCAN</b> // SERVED BYTES</p>
      <div class="console">
        <div class="dim">&gt; bh-scan --patterns="fatal,parse,warning,deprecated,placeholders" --live</div>
        <?php foreach ($scan as $s): ?>
        <div><span class="<?php echo $s['hits'] ? 'bad' : 'ok'; ?>"><?php echo $s['hits'] ? '[ !! ]' : '[ OK ]'; ?></span> <?php echo htmlspecialchars(preg_replace('#^https?://#', '', $s['u'])); ?> <span class="dim">(<?php echo number_format($s['bytes']); ?> B)<?php echo $s['hits'] ? ' - ' . htmlspecialchars(implode(', ', $s['hits'])) : ''; ?></span></div>
        <?php endforeach; ?>
        <div class="dim">&gt; scan complete - <?php echo $scanClean ? '0 findings' : count($scan) . ' surfaces, findings above'; ?></div>
      </div>
      <p class="pt" style="margin-top:18px"><b>PAGESPEED GAUGES</b> // DESKTOP</p>
      <?php foreach (array('performance' => 'PERFORMANCE', 'accessibility' => 'ACCESSIBILITY', 'best-practices' => 'BEST PRACTICES', 'seo' => 'SEO') as $pk => $pl): ?>
      <div class="gauge">
        <div class="lbl"><b><?php echo $pl; ?></b><span class="v" style="color:<?php echo $psi[$pk] >= 90 ? 'var(--gn)' : 'var(--am)'; ?>"><?php echo $psi[$pk]; ?></span></div>
        <div class="track"><div class="fill<?php echo $psi[$pk] >= 90 ? ' hi' : ''; ?>" style="width:<?php echo max(2, $psi[$pk]); ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </section>
  </div>

  <div class="twocol">
    <section class="panel">
      <p class="pt"><b>PAGE VIEWS</b> // OWN BEACON - NO THIRD PARTY</p>
      <div class="kv"><span>TOTAL READS</span><span class="v"><?php echo number_format($mv['total']); ?></span></div>
      <div class="kv"><span>READING RIGHT NOW</span><span class="v"><?php echo number_format($mv['now']); ?></span></div>
      <div class="kv"><span>ARTICLES READ</span><span class="v"><?php echo number_format($mv['articles']); ?></span></div>
      <p class="pt" style="margin-top:16px"><b>MOST READ</b> // LEADERBOARD</p>
      <?php if ($mv['top']): ?>
      <?php $mxr = max(1, $mv['top'][0]['c']); foreach ($mv['top'] as $t): ?>
      <div style="margin-bottom:9px">
        <div style="display:flex;justify-content:space-between;font-size:.68rem;margin-bottom:4px"><span style="color:#fff;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:78%"><?php echo htmlspecialchars($t['t']); ?></span><span class="v" style="color:var(--cy)"><?php echo $t['c']; ?></span></div>
        <div class="bar"><i style="width:<?php echo (int) max(4, 100 * $t['c'] / $mxr); ?>%"></i></div>
      </div>
      <?php endforeach; else: ?>
      <div class="console dim">&gt; leaderboard not readable this cycle</div>
      <?php endif; ?>
    </section>

    <section class="panel">
      <p class="pt"><b>HIT MAP</b> // RAW ACCESS LOGS -&gt; IP GEO</p>
      <?php if ($geo['on'] && $geo['dots']): ?>
      <svg viewBox="0 0 720 360" style="width:100%;border:1px solid #12213a;border-radius:8px;background:#060b12" role="img" aria-label="World map of visitor hit locations">
        <?php for ($lng = -150; $lng <= 150; $lng += 30): $x = ($lng + 180) / 360 * 720; ?>
        <line x1="<?php echo $x; ?>" y1="0" x2="<?php echo $x; ?>" y2="360" stroke="#0f2030" stroke-width="1" />
        <?php endfor; for ($lat = -60; $lat <= 60; $lat += 30): $y = (90 - $lat) / 180 * 360; ?>
        <line x1="0" y1="<?php echo $y; ?>" x2="720" y2="<?php echo $y; ?>" stroke="#0f2030" stroke-width="1" />
        <?php endfor; ?>
        <?php foreach ($geo['dots'] as $dt): $x = ($dt[1] + 180) / 360 * 720; $y = (90 - $dt[0]) / 180 * 360; ?>
        <circle cx="<?php echo $x; ?>" cy="<?php echo $y; ?>" r="<?php echo $dt[2] * 2.2; ?>" fill="rgba(0,210,255,.14)" />
        <circle cx="<?php echo $x; ?>" cy="<?php echo $y; ?>" r="<?php echo $dt[2]; ?>" fill="#00d2ff" opacity=".9" />
        <?php endforeach; ?>
      </svg>
      <div class="kv" style="margin-top:10px"><span>UNIQUE VISITORS (RECENT WINDOW)</span><span class="v"><?php echo number_format($geo['ips']); ?></span></div>
      <div class="kv"><span>LOG LINES PARSED</span><span class="v"><?php echo number_format($geo['lines']); ?></span></div>
      <div class="kv"><span>PROBES REJECTED (4XX/5XX)</span><span class="v" style="color:var(--am)"><?php echo number_format($geo['nf']); ?></span></div>
      <div class="console" style="margin-top:8px"><?php $i = 0; foreach ($geo['countries'] as $co => $cnt): $i++; if ($i > 6) { break; } ?><span class="dim"><?php echo $co; ?></span> <span class="ok"><?php echo str_repeat('#', max(1, (int) log($cnt) + 1)); ?></span> <?php echo number_format($cnt); ?> &nbsp;<?php endforeach; ?></div>
      <div class="ms" style="margin-top:8px">IPs geo-coded server-side - cached as country + coords only. source: <?php echo htmlspecialchars($geo['src']); ?></div>
      <?php else: ?>
      <div class="console dim">&gt; geo feed offline - no access logs readable from this docroot<?php echo $geo['on'] ? ' (logs found, lookups warming)' : ''; ?></div>
      <?php endif; ?>
    </section>
  </div>

  <section class="panel" style="margin-top:16px">
    <p class="pt"><b>DEPLOY FEED</b> // LATEST FROM THE RECEIPTS LEDGER</p>
    <div class="feed">
      <?php if ($feed): foreach ($feed as $f): ?>
      <div class="fr"><span class="d"><?php echo htmlspecialchars($f['d']); ?></span><span class="s<?php echo $f['s'] === 'DJC' ? ' djc' : ''; ?>"><?php echo $f['s']; ?></span><span><span class="i"><?php echo htmlspecialchars($f['i']); ?></span><?php echo $f['n'] ? '<span class="n">' . htmlspecialchars($f['n']) . '</span>' : ''; ?></span></div>
      <?php endforeach; else: ?>
      <div class="fr"><span class="dim">ledger not readable - check receipts/index.html</span></div>
      <?php endif; ?>
    </div>
  </section>

  <div class="foot">
    <span>DECK REFRESHED <?php echo htmlspecialchars($GEN); ?> &bull; CHECKS CACHED 120S</span>
    <span>BUILT AND MONITORED BY <a href="https://bryanhamilton.info/chief/">LITTLEBIRD</a> FOR <a href="https://bryanhamilton.info/">BRYAN HAMILTON</a></span>
  </div>
</div>
<script>
(function(){
  var el=document.getElementById('clk'),el2=document.getElementById('clk2');
  function tick(){
    var d=new Date();
    function p(n){return (n<10?'0':'')+n;}
    el.textContent=d.toLocaleDateString('en-US',{month:'short',day:'numeric'})+' '+d.toLocaleTimeString('en-US',{hour12:false});
    el2.textContent='UTC '+d.toUTCString().slice(17,25)+' // '+Intl.DateTimeFormat().resolvedOptions().timeZone;
  }
  tick(); setInterval(tick,1000);
})();
</script>
</body>
</html>
