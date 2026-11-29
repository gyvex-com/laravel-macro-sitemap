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

it('keeps dynamic routes working when routes are cached', function () {
    $slugs = ['first', 'second'];

    // Static, like a closure in a routes file: it is not bound to the test case.
    Route::get('/blog/{slug}', static fn (string $slug) => $slug)
        ->name('blog')
        ->dynamic(static fn () => array_map(static fn (string $slug) => ['slug' => $slug], $slugs))
        ->priority('0.5');

    $before = sitemapArrays();

    reloadRoutesFromCache();

    $this->get('/blog/first')->assertOk()->assertSee('first');
    expect($before)->toHaveCount(2)
        ->and(sitemapArrays())->toBe($before);
});

it('still accepts a dynamic callback that cannot be serialized', function () {
    // PDO instances refuse to be serialized.
    $connection = new PDO('sqlite::memory:');

    Route::get('/tags/{tag}', static fn (string $tag) => $tag)
        ->name('tags')
        ->dynamic(static fn () => $connection ? [['tag' => 'a']] : []);

    expect(sitemapArrays())->toHaveCount(1);
});
