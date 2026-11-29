<?php

use Illuminate\Support\Facades\Route;
use GyvexCom\LaravelMacroSitemap\Macros\RouteSitemap;
use GyvexCom\LaravelMacroSitemap\Support\Enums\ChangeFrequency;

/**
 * Compile, export and reload the routes, as `php artisan route:cache` does.
 */
function reloadRoutesFromCache(): void
{
    $routes = app('router')->getRoutes();
    $routes->refreshNameLookups();
    $routes->refreshActionLookups();

    foreach ($routes as $route) {
        $route->prepareForSerialization();
    }

    app('router')->setCompiledRoutes(eval('return '.var_export($routes->compile(), true).';'));
}

function sitemapArrays(): array
{
    return RouteSitemap::urls()->map(fn ($url) => $url->toArray())->all();
}

it('keeps every route macro working when routes are cached', function () {
    Route::get('/contact', fn () => 'Contact')
        ->name('contact')
        ->sitemap()
        ->priority('0.8')
        ->changefreq(ChangeFrequency::WEEKLY)
        ->lastmod('2026-01-01')
        ->image('https://example.com/hero.jpg', 'Hero')
        ->sitemapIndex('pages');

    $before = sitemapArrays();

    reloadRoutesFromCache();

    $this->get('/contact')->assertOk()->assertSee('Contact');
    expect($before)->toHaveCount(1)
        ->and(sitemapArrays())->toBe($before);
});
