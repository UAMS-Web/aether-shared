<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View as ViewFactory;
use Statamic\Entries\Collection;
use Statamic\Entries\Entry;
use Statamic\Events\ResponseCreated;
use Statamic\Tags\FluentTag;
use Statamic\Testing\Concerns\PreventsSavingStacheItemsToDisk;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Statamic\View\State\StateManager;
use Statamic\View\View;
use UAMSWeb\Aether\Shared\Assets\LinkedAssets;
use UAMSWeb\Aether\Shared\ServiceProvider;
use UAMSWeb\Aether\Shared\Tags\AetherAsset;

uses(PreventsSavingStacheItemsToDisk::class);

covers(AetherAsset::class, LinkedAssets::class, ServiceProvider::class);

/**
 * `{{ aether_asset:css }}` links a published file once per response
 * (UAMS-Web/aether-shared#157).
 *
 * @command  vendor/bin/pest tests/Integration/Tags/AetherAssetTest.php
 */
beforeEach(function (): void {
    // Serve the fixture templates and layouts
    ViewFactory::addLocation(dirname(__DIR__, 2).'/Support/views');
});

/**
 * Render a fixture template as Statamic renders a page.
 *
 * @param  string  $template  The template's name
 * @param  ?string  $layout  The layout's name, or null for none
 * @param  array<string, mixed>  $data  Variables for the template
 * @return string The page's HTML
 */
function assetTestPage(string $template, ?string $layout = 'plain', array $data = []): string
{
    $view = new View;
    $view->template('aether_asset.'.$template);
    $view->with($data);

    if ($layout !== null) {
        $view->layout('aether_asset.layout_'.$layout);
    }

    return $view->render();
}

/**
 * Call the tag on its own, outside any page.
 *
 * @param  mixed  $href  The address
 * @param  array<string, mixed>  $context  Variables around the call
 * @return mixed What the tag printed
 */
function assetTestTag(mixed $href, array $context = []): mixed
{
    $tag = FluentTag::make('aether_asset:css');
    $tag->context($context);
    $tag->params(['href' => $href]);

    return $tag->fetch();
}

/**
 * The link the tag prints for an address.
 *
 * @param  string  $href  The address
 * @return string The link element
 */
function assetTestLink(string $href): string
{
    return '<link rel="stylesheet" href="'.$href.'">';
}

/**
 * Publish an entry at `/asset-test` that a visitor can request.
 *
 * @param  string  $template  The entry's template
 * @param  string  $layout  The entry's layout
 */
function assetTestEntry(string $template, string $layout = 'plain'): void
{
    $collection = new Collection;
    $collection->handle('asset_pages');
    $collection->routes('{slug}');
    $collection->template('aether_asset.'.$template);
    $collection->layout('aether_asset.layout_'.$layout);
    $collection->save();

    $entry = new Entry;
    $entry->collection('asset_pages');
    $entry->id('asset-test');
    $entry->slug('asset-test');
    $entry->save();
}

it('links nothing on a page with no call', function (string $layout): void {
    expect(assetTestPage('none', $layout))->toContain('<main>none</main>')->not->toContain('<link');
})->with(['plain', 'stack']);

it('links a file once for several calls in a template, a partial and a loop', function (string $layout): void {
    expect(substr_count(assetTestPage('twice', $layout), assetTestLink('/a.css')))->toBe(1);
})->with(['plain', 'stack']);

it('links two files for two addresses', function (string $layout): void {
    $html = assetTestPage('two', $layout);

    expect(substr_count($html, '<link'))->toBe(2)
        ->and($html)->toContain(assetTestLink('/a.css').assetTestLink('/b.css'));
})->with(['plain', 'stack']);

it('links in place where the layout prints no stack', function (?string $layout): void {
    expect(assetTestPage('two', $layout))->toContain('<main>'.assetTestLink('/a.css'));
})->with([
    'no stack' => 'plain',
    'a stack in a comment' => 'commented',
    'a stack only in a partial' => 'partial',
    'no layout' => null,
]);

it('links in the head where the layout prints the stack', function (): void {
    $html = assetTestPage('two', 'stack');

    expect($html)->toContain('<head>'.assetTestLink('/a.css').assetTestLink('/b.css').'</head>')
        ->and($html)->toContain('<main></main>');
});

it('links in place when a view names a layout it is not rendered in', function (): void {
    // A Blade template goes without the layout Statamic was given
    expect(assetTestTag('/a.css', ['current_layout' => 'aether_asset.layout_stack']))->toBe(assetTestLink('/a.css'));
});

it('finds the layout as Statamic does before it trusts the stack', function (mixed $layout, string $printed): void {
    // Stand where a layout is being rendered
    $before = GlobalRuntimeState::$renderingLayout;
    GlobalRuntimeState::$renderingLayout = true;

    try {
        expect(assetTestTag('/a.css', ['current_layout' => $layout]))->toBe($printed);
    } finally {
        GlobalRuntimeState::$renderingLayout = $before;
    }
})->with([
    'one found only under layouts/, with the stack' => ['aether_asset_stack', ''],
    'one that cannot be found' => ['aether_asset.no_such_layout', assetTestLink('/a.css')],
    'no name at all' => [null, assetTestLink('/a.css')],
]);

it('prints nothing without an address', function (mixed $href): void {
    expect(assetTestTag($href))->toBe('');
})->with(['missing' => null, 'blank' => ' ', 'not text' => [['/a.css']]]);

it('reads an address without the space around it', function (): void {
    expect(assetTestTag(' /a.css '))->toBe(assetTestLink('/a.css'))
        ->and(assetTestTag('/a.css'))->toBe('');
});

it('escapes the address', function (): void {
    expect(assetTestTag('/a.css?x="><script>'))
        ->toBe('<link rel="stylesheet" href="/a.css?x=&quot;&gt;&lt;script&gt;">');
});

it('links a file again in the next response of the same process', function (): void {
    assetTestEntry('twice');

    // Request the page twice without rebooting the application
    $first = (string) $this->get('/asset-test')->assertOk()->getContent();
    $second = (string) $this->get('/asset-test')->assertOk()->getContent();

    expect(substr_count($first, '<link'))->toBe(1)
        ->and(substr_count($second, '<link'))->toBe(1);
});

it('links a file again in the next queued job of the same worker', function (): void {
    // Link the file, then drop the scoped services as a queue worker does between jobs
    expect(resolve(LinkedAssets::class)->add('/a.css'))->toBeTrue()
        ->and(resolve(LinkedAssets::class)->add('/a.css'))->toBeFalse();
    app()->forgetScopedInstances();

    expect(resolve(LinkedAssets::class)->add('/a.css'))->toBeTrue();
});

it('keeps the link in a cached fragment that a later page prints on its own', function (string $layout): void {
    // Store the fragment on a page that has already linked the file outside it
    expect(assetTestPage('cached', $layout, ['outside' => true]))->toContain('['.assetTestLink('/a.css').']');

    // Start the next response as Statamic does
    StateManager::resetState();

    // Print the stored fragment on a page with no other call
    $html = assetTestPage('cached', $layout, ['outside' => false]);

    expect($html)->toContain('['.assetTestLink('/a.css').']')
        ->and(substr_count($html, '<link'))->toBe(1);
})->with(['plain', 'stack']);

it('keeps the link on a statically cached page', function (string $template, string $layout): void {
    // Cache whole pages in the application cache
    config()->set('statamic.static_caching.strategy', 'half');
    assetTestEntry($template, $layout);

    // Count the pages Statamic builds rather than reads from the cache
    $built = 0;
    Event::listen(ResponseCreated::class, function () use (&$built): void {
        $built++;
    });

    // Fill the cache, then read the page from it
    $first = $this->get('/asset-test')->assertOk();
    $cached = $this->get('/asset-test')->assertOk();

    expect((string) $first->getContent())->toContain(assetTestLink('/a.css'))
        ->and((string) $cached->getContent())->toContain(assetTestLink('/a.css'))
        ->and($built)->toBe(1);
})->with([
    'a page' => ['twice', 'plain'],
    'a page with a stack' => ['twice', 'stack'],
    'a call outside and inside nocache' => ['nocache', 'plain'],
]);
