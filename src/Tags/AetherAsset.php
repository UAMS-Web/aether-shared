<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tags;

use Statamic\Tags\Tags;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Statamic\View\Antlers\Language\Runtime\StackReplacementManager;
use UAMSWeb\Aether\Shared\Assets\LinkedAssets;

/**
 * Links a published file of an add-on once per response, however many templates
 * ask for it.
 *
 * A file is linked where the tag is called, or in the page head when the host's
 * layout file holds `{{ stack:aether_assets }}`.
 */
final class AetherAsset extends Tags
{
    /**
     * The stack a host layout places in its head to collect the links.
     */
    public const string STACK = 'aether_assets';

    /**
     * The tag's handle.
     *
     * @var string
     */
    protected static $handle = 'aether_asset';

    /**
     * Link a stylesheet: `{{ aether_asset:css href="/vendor/example/block.css" }}`.
     *
     * @return string The link element, or an empty string when it is not needed here
     */
    public function css(): string
    {
        $href = TagParam::get($this->params, 'href');

        // Link nothing without an address
        if (! is_string($href) || trim($href) === '') {
            return '';
        }

        $href = trim($href);
        $link = '<link rel="stylesheet" href="'.e($href).'">';
        $isFirst = resolve(LinkedAssets::class)->add($href);

        // Keep the link inside a cached fragment, because a later page may print the
        // fragment without the call that linked the file on this one
        if (GlobalRuntimeState::$isCacheEnabled) {
            return $link;
        }

        if (! $isFirst) {
            return '';
        }

        // Link in place unless the layout is known to print the stack
        if (! $this->layoutPrintsStack()) {
            return $link;
        }

        StackReplacementManager::pushStack(self::STACK, $link);

        return '';
    }

    /**
     * Whether the layout of the page being rendered prints the stack.
     *
     * A push to a stack nobody prints is dropped without an error, so anything
     * uncertain counts as no: a render with no layout, a layout that cannot be
     * found, and a stack the layout reaches only through a partial.
     */
    private function layoutPrintsStack(): bool
    {
        // A view can name a layout it does not use, so ask whether one is being rendered
        if (! GlobalRuntimeState::$containsLayout && ! GlobalRuntimeState::$renderingLayout) {
            return false;
        }

        $layout = $this->context->get('current_layout');

        if (! is_string($layout)) {
            // Without the return, a missing name finds no view below and still answers no
            // owner: @joshdaugherty, review: 2027-06-28
            // @pest-mutate-ignore: RemoveEarlyReturn
            return false;
        }

        // Look where Statamic looks: in `layouts/` first
        $view = view()->exists('layouts.'.$layout) ? 'layouts.'.$layout : $layout;

        if (! view()->exists($view)) {
            return false;
        }

        // The view was just found, so its file is read and the cast only narrows the type
        // owner: @joshdaugherty, review: 2027-06-28
        // @pest-mutate-ignore: RemoveStringCast
        $source = (string) file_get_contents(view($view)->getPath());

        // Leave commented-out markup out of the search. The cast only narrows the type, and
        // what replaces a comment cannot complete a tag
        // owner: @joshdaugherty, review: 2027-06-28
        // @pest-mutate-ignore: RemoveStringCast,EmptyStringToNotEmpty
        $source = (string) preg_replace('/\{\{#.*?#\}\}/s', '', $source);

        return preg_match('/\{\{\s*stack:'.self::STACK.'\s*\/?\}\}/', $source) === 1;
    }
}
