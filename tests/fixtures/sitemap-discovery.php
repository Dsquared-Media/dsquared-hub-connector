<?php
define('ABSPATH', __DIR__);
class DHC_Heartbeat { const CRON_HOOK='heartbeat'; }
function add_filter(...$args) {}
function add_action(...$args) {}
function home_url($path='/') { return 'https://fixture.test'.$path; }
function wp_next_scheduled($hook) { return 123; }
function wp_schedule_single_event(...$args) { return true; }
function spawn_cron(...$args) {}
function delete_transient(...$args) {}
function is_wp_error($value) { return false; }
function get_option($key,$fallback=null) { return $key===DHC_Crawler::STATE_KEY?($GLOBALS['state']??$fallback):$fallback; }
function delete_option($key) { unset($GLOBALS['state']); }
function sanitize_text_field($v) { return $v; }
function sanitize_key($v) { return $v; }
function update_option($key,$value,...$rest) { if($key===DHC_Crawler::STATE_KEY)$GLOBALS['state']=$value; }
function wp_remote_retrieve_response_code($response) { return $response['status']; }
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_get($url,$options) {
    $GLOBALS['requests'][]=$url;
    if ($options['redirection']!==0 || isset($options['headers']['X-DHC-API-Key']) || $options['timeout']>4) throw new Exception('Unsafe discovery request');
    if (!empty($GLOBALS['cancel'])) $GLOBALS['state']=['job_id'=>'replacement','claim_token'=>'other'];
    return ['status'=>isset($GLOBALS['documents'][$url])?200:404,'body'=>$GLOBALS['documents'][$url]??''];
}
require $argv[1];
function check($ok,$message) { if (!$ok) throw new Exception($message); }
$base=['job_id'=>'job','claim_token'=>'token','allowed_domain'=>'fixture.test','start_url'=>'https://fixture.test/','phase'=>'discovering','url_queue'=>['https://fixture.test/'],'sitemap_queue'=>['https://fixture.test/robots.txt','https://fixture.test/sitemap_index.xml','https://fixture.test/sitemap.xml','https://fixture.test/wp-sitemap.xml'],'sitemap_visited'=>[]];
$pages='';for($i=1;$i<=22;$i++)$pages.='<url><loc>https://fixture.test/page-'.$i.'/</loc></url>';
$pages.='<url><loc>https://foreign.test/private</loc></url><url><loc>https://key@fixture.test/no</loc></url><url><loc>https://fixture.test:99/no</loc></url><url><loc>http://fixture.test/no</loc></url><url><loc>https://fixture.test/file.pdf</loc></url>';
$GLOBALS['documents']=[
 'https://fixture.test/robots.txt'=>"Sitemap: https://fixture.test/custom.xml\nSitemap: https://foreign.test/no.xml",
 'https://fixture.test/sitemap_index.xml'=>'<sitemapindex><sitemap><loc>https://fixture.test/nested.xml</loc></sitemap></sitemapindex>',
 'https://fixture.test/nested.xml'=>'<sitemapindex><sitemap><loc>https://fixture.test/pages.xml</loc></sitemap><sitemap><loc>https://fixture.test/sitemap_index.xml</loc></sitemap></sitemapindex>',
 'https://fixture.test/pages.xml'=>'<urlset>'.$pages.'</urlset>',
 'https://fixture.test/custom.xml'=>'<html>WAF challenge</html>',
];
$GLOBALS['requests']=[];$GLOBALS['state']=$base;
$crawler=new DHC_Crawler();$method=new ReflectionMethod($crawler,'discover_sitemap_batch');$method->setAccessible(true);
for($i=0;$i<20 && $GLOBALS['state']['phase']==='discovering';$i++)$method->invoke($crawler,$GLOBALS['state']);
check($GLOBALS['state']['phase']==='crawling','Discovery did not finish');
check(count($GLOBALS['state']['url_queue'])===23,'Expected all 23 sitemap pages including orphaned pages');
check(count($GLOBALS['requests'])===count(array_unique($GLOBALS['requests'])),'Cycle refetched documents');
foreach($GLOBALS['requests'] as $url) check(parse_url($url,PHP_URL_HOST)==='fixture.test','Fetched foreign sitemap');
$old=$base;$GLOBALS['state']=$base;$GLOBALS['cancel']=true;$method->invoke($crawler,$old);
check($GLOBALS['state']['job_id']==='replacement','Discovery resurrected cancelled claim');
unset($GLOBALS['cancel']);
$GLOBALS['state']=$base;$GLOBALS['documents']=['https://fixture.test/sitemap.xml'=>'<urlset>'.str_repeat('x',2*1024*1024).'</urlset>'];
for($i=0;$i<5 && $GLOBALS['state']['phase']==='discovering';$i++)$method->invoke($crawler,$GLOBALS['state']);
check($GLOBALS['state']['url_queue']===['https://fixture.test/'],'Oversized or unavailable sitemap fabricated pages');
// A copied/renamed site's old state cannot fetch even its old same-domain map.
$GLOBALS['requests']=[];$stale=$base;$stale['allowed_domain']='previous.test';$stale['start_url']='https://previous.test/';$stale['sitemap_queue']=['https://previous.test/sitemap.xml'];$GLOBALS['state']=$stale;
$method->invoke($crawler,$stale);check(!$GLOBALS['requests'],'Stale site binding fetched another site');check(!isset($GLOBALS['state']),'Stale site state not discarded');
// Slow recovery cron must reach page fetching well before the one-hour server lease.
$GLOBALS['requests']=[];$GLOBALS['documents']=[];$GLOBALS['state']=$base;
$GLOBALS['state']['sitemap_queue']=[];
for($i=0;$i<32;$i++)$GLOBALS['state']['sitemap_queue'][]='https://fixture.test/map-'.$i.'.xml';
for($i=0;$i<4;$i++)$method->invoke($crawler,$GLOBALS['state']);
check($GLOBALS['state']['phase']==='crawling','Discovery consumed the server claim idle lease');check($GLOBALS['state']['sitemap_discovery_truncated']===true,'Discovery cap is not recorded');
echo "PASS 23-page sitemap, nested indexes, cycles, same-origin bounds, missing/oversized/HTML documents and cancelled claim\n";
