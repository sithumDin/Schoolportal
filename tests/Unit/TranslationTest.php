<?php

use Illuminate\Support\Arr;

it('has the same keys and placeholders in Sinhala and English', function () {
    foreach (glob(lang_path('en/*.php')) as $file) {
        $en = Arr::dot(require $file);
        $si = Arr::dot(require lang_path('si/'.basename($file)));

        expect(array_keys($si))->toBe(array_keys($en));

        foreach ($en as $key => $text) {
            preg_match_all('/:[a-z_]+/', $text, $expected);
            preg_match_all('/:[a-z_]+/', $si[$key], $actual);
            sort($expected[0]);
            sort($actual[0]);

            expect(array_unique($actual[0]))->toEqual(array_unique($expected[0]), basename($file).": $key");
        }
    }
});

it('uses translation keys that exist', function () {
    $files = collect([app_path(), resource_path('views')])
        ->flatMap(fn ($dir) => iterator_to_array(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS))));
    $missing = [];

    foreach ($files as $file) {
        // Only complete literal keys; keys built with variables are covered by the page tests.
        preg_match_all("/__\('([a-z_]+\.[a-z0-9_.]+)'[),]/", file_get_contents($file), $found);

        foreach ($found[1] as $key) {
            if (! trans()->has($key, 'en')) {
                $missing[] = $key.' in '.$file->getFilename();
            }
        }
    }

    expect($missing)->toBe([]);
});
