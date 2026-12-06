<?php

use Illuminate\Support\Arr;

function langBase(string $path = ''): string
{
    return dirname(__DIR__, 2).'/'.ltrim($path, '/');
}

function langStrings(string $path): array
{
    return array_filter(Arr::dot(require $path), 'is_string');
}

function langKeys(string $path): array
{
    return array_keys(Arr::dot(require $path));
}

function langFiles(string $locale): array
{
    return array_map('basename', glob(langBase("lang/{$locale}/*.php")));
}

test('bangla has every language file english has and nothing extra', function () {
    expect(langFiles('en'))->not->toBeEmpty()->toEqualCanonicalizing(langFiles('bn'));
});

test('every language file has identical keys in both locales', function (string $file) {
    $en = langKeys(langBase("lang/en/{$file}"));
    $bn = langKeys(langBase("lang/bn/{$file}"));

    expect(array_values(array_diff($en, $bn)))->toBe([], "missing in bn/{$file}")
        ->and(array_values(array_diff($bn, $en)))->toBe([], "extra in bn/{$file}");
})->with(fn () => langFiles('en'));

test('bangla strings keep every placeholder', function (string $file) {
    $en = langStrings(langBase("lang/en/{$file}"));
    $bn = langStrings(langBase("lang/bn/{$file}"));

    expect($en)->not->toBeEmpty();

    foreach ($en as $key => $value) {
        preg_match_all('/:[a-zA-Z_]+/', (string) $value, $matches);

        foreach ($matches[0] as $placeholder) {
            expect(str_contains($bn[$key] ?? '', $placeholder))->toBeTrue("{$file}.{$key} lost {$placeholder}");
        }
    }
})->with(fn () => langFiles('en'));

test('app and dev strings are not blank in either locale', function (string $file) {
    foreach (['en', 'bn'] as $locale) {
        foreach (Arr::dot(require langBase("lang/{$locale}/{$file}.php")) as $key => $value) {
            expect(trim((string) $value))->not->toBe('', "{$locale}.{$file}.{$key}");
        }
    }
})->with(['app', 'dev']);

test('json translations cover every literal key used by the application', function () {
    $bn = json_decode(file_get_contents(langBase('lang/bn.json')), true, flags: JSON_THROW_ON_ERROR);
    $used = [];

    foreach (['app', 'bootstrap'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(langBase($dir))) as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            preg_match_all('/\b(?:__|trans)\(\s*([\'"])((?:(?!\1).)+)\1/', file_get_contents($file->getPathname()), $matches);
            $used = [...$used, ...$matches[2]];
        }
    }

    $literals = array_unique(array_filter($used, fn (string $key) => ! preg_match('/^[a-z0-9_.*-]+$/i', $key) || str_contains($key, ' ')));

    expect($literals)->not->toBeEmpty()
        ->and(array_values(array_diff($literals, array_keys($bn))))->toBe([]);
    foreach ($bn as $key => $value) {
        expect(trim($value))->not->toBe('', $key);
    }
});
