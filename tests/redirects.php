<?php
declare(strict_types=1);
define('TIPI_LIBRARY_ONLY',true);
require dirname(__DIR__).'/tipi-install.php';
function checkRedirect(bool $ok,string $label): void { if(!$ok)throw new RuntimeException($label); }
function rejectRedirect(callable $fn,string $label): void {
    try{$fn();}catch(RuntimeException $e){return;}
    throw new RuntimeException('Unexpected acceptance: '.$label);
}
$base="Options -Indexes\nDirectoryIndex index.php\nRewriteEngine On\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]\nRewriteRule ^index\\.php$ - [L]\nRewriteRule ^tipi-install[^/]*\\.php$ - [F,L]\n# retain custom configuration\nRewriteRule ^ index.php [L,QSA]\n";
$live=['home'=>[],'blog/new'=>[],'blog/current'=>[]];
$rules=[['source'=>'/blog/old/','target'=>'/blog/new'],['source'=>'/2018/old','target'=>'/']];
$plan=tipiRedirectPlan($base,$rules,$live);
checkRedirect(count($plan['rules'])===2,'two rules');
checkRedirect(str_contains($plan['content'],'RewriteRule ^blog/old/?$ /blog/new [R=301,L]'),'canonical rule');
checkRedirect(str_contains($plan['content'],'RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$'),'safe methods');
checkRedirect(strpos($plan['content'],'# BEGIN TIPI SEO REDIRECTS')<strpos($plan['content'],'RewriteRule ^ index.php'),'before catch-all');
checkRedirect(tipiRedirectExtract($plan['content'])['base']===$base,'preserve all unrelated directives');
checkRedirect(tipiRedirectPlan($plan['content'],$rules,$live)['content']===$plan['content'],'idempotent');
checkRedirect(tipiRedirectPlan($plan['content'],[],$live)['content']===$base,'remove only managed block');
$crlf=str_replace("\n","\r\n",$base);
checkRedirect(tipiRedirectExtract(tipiRedirectPlan($crlf,$rules,$live)['content'])['base']===$crlf,'preserve CRLF');
foreach([
    [['source'=>'/admin','target'=>'/blog/new']],
    [['source'=>'/api/v1/test','target'=>'/blog/new']],
    [['source'=>'/blog/current','target'=>'/blog/new']],
    [['source'=>'/blog/old','target'=>'/blog/missing']],
    [['source'=>'/blog/old','target'=>'https://example.com']],
    [['source'=>'/blog/old','target'=>'//example.com']],
    [['source'=>'/blog/old','target'=>"/blog/new\nRewriteRule ^ / [R=301,L]"]],
    [['source'=>'/blog/.*','target'=>'/blog/new']],
    [['source'=>'/blog/old','target'=>'/blog/old']],
    [['source'=>'/blog/old','target'=>'/blog/new'],['source'=>'/blog/old/','target'=>'/']],
    [['source'=>'/blog/old','target'=>'/blog/other'],['source'=>'/blog/other','target'=>'/blog/new']],
] as $i=>$bad)rejectRedirect(fn()=>tipiRedirectPlan($base,$bad,$live),'bad rule '.$i);
rejectRedirect(fn()=>tipiRedirectPlan("RewriteEngine On\n",$rules,$live),'unknown config');
rejectRedirect(fn()=>tipiRedirectExtract(str_replace('[R=301,L]','[R=302,L]',$plan['content'])),'edited block');
rejectRedirect(fn()=>tipiRedirectParseText('/old /new extra'),'malformed import');
checkRedirect(tipiRedirectParseText("/old /new\n\n/old2 /new2") === [['source'=>'/old','target'=>'/new'],['source'=>'/old2','target'=>'/new2']],'bulk text parse');
echo "SEO redirect tests passed\n";
