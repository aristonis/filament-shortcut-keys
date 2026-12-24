<?php

use Illuminate\Support\Arr;

$langPath = __DIR__ . '/../../resources/lang';

/** @return string[] every dot-path that maps to a string, so nested groups compare like flat lists */
function translationKeys(string $file): array
{
    $keys = array_keys(Arr::dot(require $file));
    sort($keys);

    return $keys;
}

it('ships the locales the package promises', function () use ($langPath) {
    // Every language is a promise to keep it in step with each copy change, and one that no native
    // speaker has read is worse than none. Add one here only with a native reviewer.
    expect(array_map('basename', glob($langPath . '/*', GLOB_ONLYDIR)))
        ->toEqualCanonicalizing(['en', 'ar']);
});

it('translates every english key in each other locale', function () use ($langPath) {
    $english = translationKeys($langPath . '/en/shortcut-keys.php');

    foreach (glob($langPath . '/*/shortcut-keys.php') as $file) {
        expect(translationKeys($file))->toBe($english, basename(dirname($file)) . ' is out of sync with en');
    }
});

it('leaves no translation empty', function () use ($langPath) {
    foreach (glob($langPath . '/*/shortcut-keys.php') as $file) {
        foreach (Arr::dot(require $file) as $key => $value) {
            expect(trim((string) $value))->not->toBe('', "$key is empty in " . basename(dirname($file)));
        }
    }
});

it('keeps the placeholders of every english string', function () use ($langPath) {
    $placeholders = function (string $value): array {
        preg_match_all('/:[a-z]+/', $value, $matches);

        return $matches[0];
    };
    $english = Arr::dot(require $langPath . '/en/shortcut-keys.php');

    foreach (glob($langPath . '/*/shortcut-keys.php') as $file) {
        foreach (Arr::dot(require $file) as $key => $value) {
            expect($placeholders($value))->toEqualCanonicalizing($placeholders($english[$key] ?? ''), "$key in " . basename(dirname($file)));
        }
    }
});
