'use strict';
const test=require('node:test'),assert=require('node:assert/strict'),path=require('node:path'),{execFileSync}=require('node:child_process');
test('crawler seeds sitemap-only pages without crossing site or resurrecting cancelled jobs',()=>{
 const result=execFileSync('php',[path.join(__dirname,'fixtures/sitemap-discovery.php'),path.join(__dirname,'../includes/class-dhc-crawler.php')],{encoding:'utf8'});
 assert.match(result,/PASS 23-page sitemap/);
});
