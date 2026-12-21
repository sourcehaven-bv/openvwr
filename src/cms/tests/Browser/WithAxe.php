<?php

declare(strict_types=1);

namespace Tests\Browser;

use function base_path;
use function file_get_contents;
use function str_replace;

trait WithAxe
{
    final protected function wcagViolations(): string
    {
        $axe = (string) file_get_contents(base_path('vendor/pestphp/pest-plugin-browser/resources/js/axe.min.js'));

        $script = <<<'JS'
            (async () => {
                if (typeof window.axe === 'undefined') {
                    __AXE_SOURCE__
                }

                const result = await axe.run(document, {
                    iframes: false,
                    runOnly: {
                        type: 'tag',
                        values: ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22a', 'wcag22aa'],
                    },
                })

                return result.violations.map((violation) => violation.id).sort().join(', ')
            })()
            JS;

        return str_replace('__AXE_SOURCE__', $axe, $script);
    }
}
