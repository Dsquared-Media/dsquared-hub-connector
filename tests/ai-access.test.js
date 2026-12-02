'use strict';
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const os = require('node:os');
const path = require('node:path');
const { spawnSync } = require('node:child_process');

test('real PHP ownership, publish, retry, revision, restore and emergency boundary', () => {
  const root = fs.mkdtempSync(path.join(os.tmpdir(), 'd2-ai-access-fixture-'));
  try {
    const result = spawnSync('php', [path.join(__dirname,'ai-access.php'),root], { encoding:'utf8' });
    assert.equal(result.status,0,result.stderr+'\n'+result.stdout);
    assert.equal(result.stdout.split('\n').filter(line=>line.startsWith('PASS ')).length,26);
  } finally {
    // Only this completed synchronous fixture's generated directory is removed.
    fs.rmSync(root,{recursive:true,force:true});
  }
});

test('unknown file, symlink and Elementor virtual provider remain outside D2 ownership', () => {
  const root = fs.mkdtempSync(path.join(os.tmpdir(), 'd2-ai-access-fixture-'));
  try {
    fs.writeFileSync(path.join(root,'external.txt'),'# External public fixture content');
    fs.symlinkSync(path.join(root,'external.txt'),path.join(root,'llms.txt'));
    const php = `define('ABSPATH',${JSON.stringify(root+'/')}); define('ELEMENTOR_VERSION','4.4.0');
      function get_option($name,$default=false){return $default;} function wp_json_encode($v){return json_encode($v);}
      function is_wp_error($v){return $v instanceof WP_Error;} class WP_Error { public $code; function __construct($c,$m,$d=array()){$this->code=$c;} }
      require ${JSON.stringify(path.join(__dirname,'../includes/class-dhc-ai-access.php'))};
      echo json_encode(array(DHC_AI_Access::report(),DHC_AI_Access::can_write(),DHC_AI_Access::can_serve('llms.txt')));`;
    const result=spawnSync('php',['-r',php],{encoding:'utf8'});
    assert.equal(result.status,0,result.stderr);
    const [report,error,serve]=JSON.parse(result.stdout);
    assert.equal(report.elementor_detected,true);
    assert.equal(report.capabilities[0].provider,'unknown');
    assert.equal(report.capabilities[2].configured,null);
    assert.equal(error.code,'ai_access_owner_conflict');
    assert.equal(serve,false);
    assert.equal(fs.readFileSync(path.join(root,'external.txt'),'utf8'),'# External public fixture content');
  } finally { fs.rmSync(root,{recursive:true,force:true}); }
});
