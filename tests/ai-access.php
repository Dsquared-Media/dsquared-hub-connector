<?php
// Disposable WordPress API fixture. No network, DB, credentials, or customer data.
define( 'ABSPATH', rtrim( $argv[1], '/' ) . '/' );
define( 'DHC_VERSION', '1.21.3' );
$options = array( 'dhc_business_profile' => array( 'business_name' => 'Fixture Studio', 'description' => 'Public fixture services only.' ) );
function get_option( $name, $default = false ) { return $GLOBALS['options'][$name] ?? $default; }
function update_option( $name, $value, $autoload = null ) { $GLOBALS['options'][$name] = $value; return true; }
function delete_option( $name ) { unset( $GLOBALS['options'][$name] ); }
function add_action() {} function add_filter() {}
function get_posts() { return array(); }
function get_post_types() { return array( 'page' => 'page' ); }
function get_bloginfo( $key ) { return 'Fixture'; }
function home_url( $path = '/' ) { return 'https://fixture.example' . $path; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_check_invalid_utf8( $value ) { return $value; }
function current_time() { return '2026-12-01 12:00:00'; }
function sanitize_key( $value ) { return $value; }
function sanitize_text_field( $value ) { return $value; }
function esc_url_raw( $value ) { return $value; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
class WP_Error {
    public $code; public $message; public $data;
    function __construct( $code, $message, $data = array() ) { $this->code=$code; $this->message=$message; $this->data=$data; }
}
class WP_REST_Response { public $data; function __construct( $data, $status=200 ) { $this->data=$data; } }
class Fixture_Request { private $data; function __construct($data) { $this->data=$data; } function get_json_params() { return $this->data; } }
function check( $ok, $message ) { if ( ! $ok ) { fwrite( STDERR, $message . "\n" ); exit(1); } echo 'PASS ' . $message . "\n"; }
require __DIR__ . '/../includes/modules/class-dhc-ai-discovery.php';
$d = DHC_AI_Discovery::init();
$r = DHC_AI_Access::report();
check( count($r['capabilities']) === 6 && $r['capabilities'][0]['provider'] === 'none', 'inventory does not invent ownership' );
check( !file_exists(ABSPATH.'llms.txt'), 'reading report does not publish' );
$initial = $d->regenerate_static_files();
check( !is_wp_error($initial), 'initial owned generation succeeds' );
$before = file_get_contents(ABSPATH.'llms.txt');
check( DHC_AI_Access::inventory()['llms.txt']['provider'] === 'd2', 'owned hash identifies D2' );
$revision = DHC_AI_Access::revision();
$original_profile = get_option('dhc_business_profile');
update_option('dhc_business_profile', array('business_name'=>'Changed fixture profile'), false);
check( DHC_AI_Access::revision() !== $revision, 'profile changes invalidate review even when public files are unchanged' );
update_option('dhc_business_profile',$original_profile,false);
$original_settings = get_option(DHC_AI_Discovery::SETTINGS_OPTION,array());
update_option(DHC_AI_Discovery::SETTINGS_OPTION,array('mode'=>'manual','custom_content'=>'# Another local draft'),false);
check( DHC_AI_Access::revision() !== $revision, 'local settings changes invalidate review without a file rewrite' );
update_option(DHC_AI_Discovery::SETTINGS_OPTION,$original_settings,false);
$revision = DHC_AI_Access::revision();
$content = "# Reviewed fixture\n\nOnly explicitly reviewed public facts.\n";
$request = new Fixture_Request(array('operation_id'=>'fixture-operation-0001','expected_revision'=>$revision,'content'=>$content));
$accepted = $d->rest_publish_reviewed_llms($request);
check( $accepted instanceof WP_REST_Response && $accepted->data['acceptedByWordPress'], 'reviewed publish accepted' );
check( file_get_contents(ABSPATH.'llms.txt') === $content, 'reviewed text is written exactly' );
$after = DHC_AI_Access::revision();
$retry = $d->rest_publish_reviewed_llms($request);
check( $retry instanceof WP_REST_Response && $retry->data['replayed'] && DHC_AI_Access::revision()===$after, 'retry is idempotent' );
$bad = $d->rest_publish_reviewed_llms(new Fixture_Request(array('operation_id'=>'fixture-operation-0002','expected_revision'=>$revision,'content'=>'# Changed text with enough public detail.')));
check( is_wp_error($bad) && $bad->code==='ai_access_revision_conflict', 'stale review rejected' );
$reused = $d->rest_publish_reviewed_llms(new Fixture_Request(array('operation_id'=>'fixture-operation-0001','expected_revision'=>$revision,'content'=>'# Another operation with different content.')));
check( is_wp_error($reused) && $reused->code==='ai_access_operation_conflict', 'operation ID cannot be reused for other content' );
$restored = $d->rest_publish_reviewed_llms(new Fixture_Request(array('operation_id'=>'fixture-operation-0003','expected_revision'=>$after,'restore_previous'=>true)));
check( $restored instanceof WP_REST_Response && file_get_contents(ABSPATH.'llms.txt')===$before, 'previous D2 version restored' );
update_option('dhc_business_profile',array('business_name'=>'New profile after restore','description'=>'A newer public description.'),false);
$dynamic = $d->render_files();
check( $dynamic['llms']===file_get_contents(ABSPATH.'llms.txt') && $dynamic['full']===file_get_contents(ABSPATH.'llms-full.txt'), 'restored dynamic output remains identical after a profile change' );
check( !is_wp_error($d->regenerate_static_files()) && file_get_contents(ABSPATH.'llms.txt')===$before, 'automatic regeneration preserves restored snapshots' );

file_put_contents(ABSPATH.'llms.txt', "# External provider\n\nDo not replace my public file.\n");
$changed = DHC_AI_Access::revision();
check( DHC_AI_Access::inventory()['llms.txt']['provider']==='unknown', 'external edit removes D2 ownership' );
check( is_wp_error($d->regenerate_static_files()), 'automatic regeneration cannot overwrite external file' );
check( !DHC_AI_Access::can_serve('llms.txt'), 'dynamic response cannot shadow an external file' );
$old_settings = get_option(DHC_AI_Discovery::SETTINGS_OPTION);
$saved = $d->save_editor_settings(array('mode'=>'manual','custom_content'=>'# Unauthorized overwrite'));
check( is_wp_error($saved['files']) && get_option(DHC_AI_Discovery::SETTINGS_OPTION)===$old_settings, 'blocked edit preserves configuration' );
$external = file_get_contents(ABSPATH.'llms.txt');
check( DHC_AI_Access::disable()===true, 'local emergency stop succeeds' );
check( file_get_contents(ABSPATH.'llms.txt')===$external && !file_exists(ABSPATH.'llms-full.txt'), 'disable preserves external file and removes owned output only' );
check( !DHC_AI_Access::can_serve('llms-full.txt') && is_wp_error($d->regenerate_static_files()), 'disabled output cannot regenerate or serve' );
// Different process is used by JS wrapper for Elementor-present and symlink cases.

check( is_wp_error(DHC_AI_Access::resume()), 'resume cannot overwrite an external owner' );
// Remove only this fixture's named external example, then use retained versions.
unlink(ABSPATH.'llms.txt');
$state = DHC_AI_Access::state();
$state['disabled_files']['llms.txt'] = $before;
update_option(DHC_AI_Access::STATE,$state,false);
check( DHC_AI_Access::resume()===true && file_get_contents(ABSPATH.'llms.txt')===$before, 'resume restores retained D2 files on free endpoints' );

check( DHC_AI_Access::disable()===true, 'both owned files can be stopped after resume' );
file_put_contents(ABSPATH.'llms.txt', "# New external provider\n\nIndependent replacement after disable.\n");
$replacement = file_get_contents(ABSPATH.'llms.txt');
check( DHC_AI_Access::inventory()['llms.txt']['provider']==='unknown', 'disabled archive cannot claim a new external file' );
check( DHC_AI_Access::disable()===true && file_get_contents(ABSPATH.'llms.txt')===$replacement, 'repeated disable preserves a new external provider' );
