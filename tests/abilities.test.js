'use strict';
const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path'),{execFileSync}=require('node:child_process');
test('Connector ability is discoverable, admin gated, read only and excludes credentials',()=>{
 assert.match(execFileSync('php',[path.join(__dirname,'fixtures/abilities.php'),path.join(__dirname,'../includes/class-dhc-abilities.php')],{encoding:'utf8'}),/PASS discoverable admin-only/);
});
test('older WordPress without Abilities API can load and invoke registration safely',()=>{
 const file=path.join(__dirname,'../includes/class-dhc-abilities.php');
 const code="define('ABSPATH','fixture');function add_action(...$args){}require $argv[1];DHC_Abilities::init();DHC_Abilities::register_category();DHC_Abilities::register_abilities();echo 'PASS';";
 assert.equal(execFileSync('php',['-r',code,file],{encoding:'utf8'}),'PASS');
});
