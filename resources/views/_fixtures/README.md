# Dev fixtures (FE)

`data.php` = static data per scenario (shape: docs/contract.md section 5). `render.php` renders every scenario to static HTML without Laravel, routes, or controllers.

```
mkdir /tmp/h && cd /tmp/h && composer init -n --name=x/h && composer require illuminate/view illuminate/pagination illuminate/events illuminate/filesystem illuminate/container nesbot/carbon
php resources/views/_fixtures/render.php /tmp/h /tmp/out     # then open /tmp/out/home.html etc.
```
CSS/JS/images are loaded from `public/` by file path. Not used in production; safe to delete once BE controllers exist.
