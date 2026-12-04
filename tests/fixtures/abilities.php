<?php
define('ABSPATH',__DIR__);define('DHC_VERSION','1.21.4');
$GLOBALS['hooks']=[];
function add_action($hook,$callback){$GLOBALS['hooks'][$hook]=$callback;}
function wp_register_ability_category($name,$config){$GLOBALS['category']=$name;}
function wp_register_ability($name,$config){$GLOBALS['abilities'][$name]=$config;}
function current_user_can($cap){if($cap!=='manage_options')throw new Exception('Wrong capability');return $GLOBALS['allow']??false;}
function sanitize_text_field($value){return strip_tags($value);}
function wp_next_scheduled($hook){return false;}
class DHC_Crawler {const CRON_HOOK='poll';static function get_diagnostics(){return ['last_result'=>'poll_http_error','http_status'=>401,'api_key'=>'secret','claim_token'=>'secret','url'=>'private','body'=>'private'];}}
require $argv[1];
DHC_Abilities::init();foreach($GLOBALS['hooks'] as $callback)call_user_func($callback);
$a=$GLOBALS['abilities']['dsquared-hub/connector-status'];
if(!$a['meta']['show_in_rest']||!$a['meta']['annotations']['readonly']||$a['meta']['annotations']['destructive'])throw new Exception('Unsafe metadata');
if(call_user_func($a['permission_callback']))throw new Exception('Unauthorized access');$GLOBALS['allow']=true;if(!call_user_func($a['permission_callback']))throw new Exception('Admin denied');
$r=call_user_func($a['execute_callback']);if($r['plugin_version']!=='1.21.4'||$r['crawler_next_run']!==null)throw new Exception('Status changed');
$d=(array)$r['crawler_diagnostics'];if(array_keys($d)!==['last_result','http_status']||$d['http_status']!==401)throw new Exception('Secrets leaked');
echo "PASS discoverable admin-only read-only diagnostics exclude all secret and URL fields\n";
