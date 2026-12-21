<?php
// Dev only. Renders every fixture to static HTML, without Laravel app, routes or controllers.
// Usage: php render.php <dir-with-vendor> <out-dir>
// Needs (in <dir-with-vendor>): composer require illuminate/view illuminate/pagination illuminate/events nesbot/carbon
// The out dir gets site HTML that points at ../public (css/js/images) via file paths.
[$_, $vendorDir, $out] = $argv + [null, null, null];
if (! $vendorDir || ! $out) { fwrite(STDERR, "usage: php render.php <vendor-dir> <out-dir>\n"); exit(1); }
require $vendorDir.'/vendor/autoload.php';

use Illuminate\Container\Container;
use Illuminate\Events\Dispatcher;
use Illuminate\Filesystem\Filesystem;
use Illuminate\View\Compilers\BladeCompiler;
use Illuminate\View\Engines\CompilerEngine;
use Illuminate\View\Engines\EngineResolver;
use Illuminate\View\Factory;
use Illuminate\View\FileViewFinder;

$views = dirname(__DIR__);
$public = realpath($views.'/../../public');
@mkdir($out, 0777, true);
$cache = sys_get_temp_dir().'/gdsr-blade-cache'; @mkdir($cache, 0777, true);

$current = ['view' => ''];
$routes = ['home' => '/', 'announcements.index' => '/pengumuman', 'policies.index' => '/hr-policy', 'directory.index' => '/direktori', 'files.document' => '/berkas/dokumen'];
if (! function_exists('route')) {
    function route($n, $p = []) { global $routes; $p = (array) $p; $id = null;
        if ($n === 'files.document') { return $routes[$n].'/'.reset($p); }
        return $routes[$n].($p ? '?'.http_build_query($p) : ''); }
    function asset($p) { global $public; return 'file:///'.str_replace('\\', '/', $public).'/'.$p; }
    function public_path($p = '') { global $public; return $public.'/'.$p; }
    function request($k = null, $d = null) { static $r; $r ??= new class { function routeIs(...$p) { global $current; foreach ($p as $x) { if (fnmatch($x, $current['route'] ?? '')) return true; } return false; } function __invoke($k) { return $_GET[$k] ?? null; } };
        return $k === null ? $r : ($_GET[$k] ?? $d); }
}

$container = new Container;
$files = new Filesystem;
$resolver = new EngineResolver;
$compiler = new BladeCompiler($files, $cache);
$resolver->register('blade', fn () => new CompilerEngine($compiler, $files));
$factory = new Factory($resolver, new FileViewFinder($files, [$views]), new Dispatcher($container));
$factory->setContainer($container);
Container::setInstance($container);

foreach (require __DIR__.'/data.php' as $name => [$view, $data]) {
    $current['route'] = $view === 'errors.404' ? '' : $view;
    file_put_contents("$out/$name.html", $factory->make($view, $data)->render());
    echo "$name.html\n";
}
