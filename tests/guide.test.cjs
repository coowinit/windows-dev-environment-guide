'use strict';
// Offline structural checks and minimal DOM simulation, without browser or installation.
const fs=require('node:fs'),path=require('node:path'),assert=require('node:assert/strict'),vm=require('node:vm');
const root=path.join(__dirname,'..'), read=p=>fs.readFileSync(path.join(root,p),'utf8');
const html=read('index.html');
for(const file of ['index.html','report.html']){
 const source=read(file);
 const ids=[...source.matchAll(/\sid="([^"]+)"/g)].map(m=>m[1]);
 assert.equal(new Set(ids).size,ids.length);
 for(const [,p] of source.matchAll(/(?:src|href)="([^"]+)"/g)){
  if(p.startsWith('#')) assert(ids.includes(p.slice(1)),p);
  else if(!/^https?:/.test(p)) assert(fs.existsSync(path.join(root,p)),p);
  else assert(!p.includes('%EF%BC')&&!p.includes('%E3%80'),p);
 }
}
assert.equal(html.match(/class="chapter"/g).length,18);
assert.equal(html.match(/class="copy"/g).length,html.match(/<pre><code>/g).length);
assert.equal(html.match(/class="lang"/g).length,html.match(/<pre><code>/g).length);
const ids=read('configs/vscode/extensions.txt').trim().split(/\s+/);
assert.equal(new Set(ids).size,16);
assert(!ids.includes('ms-vscode.live-server'));
assert.equal(read('configs/vscode/extensions-optional.txt').trim(),'ms-vscode.live-server\nopenai.chatgpt\nwordpresstoolbox.wordpress-toolbox');
for(const p of ['settings.json','launch.json.example'])JSON.parse(read('configs/vscode/'+p));

assert.equal((html.match(/data-module value=/g)||[]).length,11);
assert.equal((html.match(/data-task="/g)||[]).length,24);
assert.equal((html.match(/class="steps"/g)||[]).length,18);
assert.equal((html.match(/class="end"/g)||[]).length,18);
JSON.parse(read('configs/vscode/settings-base.json'));
assert(!read('configs/vscode/settings-base.json').includes('php.validate'));
assert(read('scripts/check-environment.ps1').includes("$scriptVersion='1.5.3'"));
assert(read('scripts/php-local-check.php').includes('PHP LOCAL CHECK 1.2.1'));
assert.equal(require('node:crypto').createHash('sha256').update(fs.readFileSync(path.join(root,'configs/php/php-final.ini'))).digest('hex'),'d0d521c900785df3e0e0cf2f9947e3b510d75997c188730dd2254a157fb217dd');
new vm.Script(read('assets/js/main.js'));
console.log('OK: 18 chapters, 11 modules, 24 checks, local assets, versions, PHP snapshot, templates and JS syntax.');

assert(!read('scripts/check-environment.ps1').includes('$modules = Invoke-Probe'));
assert(read('scripts/check-environment.ps1').includes('$phpModuleProbe = Invoke-Probe'));
assert(fs.existsSync(path.join(root,'scripts/finish-check.php')));
