'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');
for (const action of ['disable', 'resume']) {
  test(`successful local ${action} returns to the connection AI Discovery controls`, () => {
    const dir = fs.mkdtempSync(path.join(os.tmpdir(), 'dhc-admin-return-'));
    try {
      const script = `
        define('ABSPATH', ${JSON.stringify(dir + '/')});
        $options = array(); $nonce = null;
        function get_option($key,$default=false){return $GLOBALS['options'][$key]??$default;}
        function update_option($key,$value,$autoload=null){$GLOBALS['options'][$key]=$value;return true;}
        function current_user_can($cap){return $cap==='manage_options';}
        function check_admin_referer($action){$GLOBALS['nonce']=$action;}
        function is_wp_error($value){return false;}
        function admin_url($path){return 'https://fixture.invalid/wp-admin/'.$path;}
        function wp_safe_redirect($url){echo json_encode(array('url'=>$url,'nonce'=>$GLOBALS['nonce']));}
        class DHC_API_Key {static function is_module_available($module){return $module==='ai_discovery';}}
        require ${JSON.stringify(path.join(__dirname, '../includes/class-dhc-admin.php'))};
        DHC_Admin::${action}_ai_access();
      `;
      const result = spawnSync('php', ['-r', script], { encoding: 'utf8' });
      assert.equal(result.status, 0, result.stderr);
      assert.deepEqual(JSON.parse(result.stdout), {
        url: 'https://fixture.invalid/wp-admin/admin.php?page=dsquared-hub-connection&tab=ai-discovery',
        nonce: `dhc_${action}_ai_access`
      });
    } finally {
      fs.rmSync(dir, { recursive: true, force: true });
    }
  });
}
