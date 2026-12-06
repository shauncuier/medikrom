<?php

test('config default name is Medikrom', function () {
    expect(file_get_contents(config_path('app.php')))->toContain("env('APP_NAME', 'Medikrom')");
});

test('the suite renders without SSR', function () {
    // phpunit.xml turns SSR off so assertions never depend on a local Vite or SSR server.
    expect(config('inertia.ssr.enabled'))->toBeFalse();
});

test('rendered app name is Medikrom', function () {
    $response = $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->where('name', 'Medikrom'));

    expect($response->getContent())->toContain('Medikrom');
    expect($response->getContent())->toMatch('/<title[^>]*>[^<]*Medikrom[^<]*<\/title>/');
});

test('no Laravel or DocFlow in user-facing strings', function () {
    // Scans user-visible text only: lang values, quoted strings and JSX text in
    // pages/components/views. Imports, comments and identifiers (df_* cookies,
    // namespaces, paths) are ignored on purpose.
    $pattern = '/\b(Laravel|DocFlow)\b/i';
    $hits = [];

    $collect = function (array $values, string $prefix) use (&$collect, &$hits, $pattern) {
        foreach ($values as $key => $value) {
            is_array($value) ? $collect($value, "$prefix.$key") : (preg_match($pattern, (string) $value) && $hits[] = "$prefix.$key");
        }
    };

    foreach (glob(lang_path('*/*.php')) as $file) {
        $collect(require $file, basename($file));
    }
    foreach (glob(lang_path('*.json')) as $file) {
        $collect(json_decode(file_get_contents($file), true), basename($file));
    }

    $files = [];
    foreach (['pages', 'components'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(resource_path("js/$dir"))) as $f) {
            if ($f->isFile() && $f->getExtension() === 'tsx' && ! str_contains($f->getPathname(), '/components/ui/')) {
                $files[] = $f->getPathname();
            }
        }
    }
    $files[] = resource_path('js/app.tsx');
    $files = array_merge($files, glob(resource_path('views/*.blade.php')), glob(resource_path('views/*/*.blade.php')));

    foreach (array_unique($files) as $file) {
        $source = preg_replace(['#/\*.*?\*/#s', '#^\s*//.*$#m', '#\{/\*.*?\*/\}#s', '#\{\{--.*?--\}\}#s', '#\bfrom\s+[\'"][^\'"]*[\'"]#', '#^\s*import\s+[\'"][^\'"]*[\'"]#m'], '', file_get_contents($file));
        preg_match_all('/([\'"`])((?:\\\\.|(?!\1).)*)\1|>([^<>{}]+)</s', $source, $matches, PREG_SET_ORDER);
        foreach ($matches as $m) {
            $text = ($m[2] ?? '') !== '' ? $m[2] : ($m[3] ?? '');
            if (preg_match($pattern, $text)) {
                $hits[] = str_replace(base_path().'/', '', $file).': '.trim($text);
            }
        }
    }

    expect($hits)->toBe([]);
});

test('.env.example sets APP_NAME=Medikrom and has no APP_LOCALE lines', function () {
    $env = file_get_contents(base_path('.env.example'));

    expect($env)->toContain("APP_NAME=Medikrom\n")
        ->and($env)->not->toMatch('/^APP_(FALLBACK_)?LOCALE=/m');
});

test('brand name translation exists in both locales', function () {
    expect(trans('app.brand.name', [], 'en'))->toBe('Medikrom')
        ->and(trans('app.brand.name', [], 'bn'))->toBe('মেডিক্রম');
});

test('user-visible config fallbacks use Medikrom, not Laravel', function () {
    // Mail sender and Slack log username are shown to people; cache/session/db
    // prefixes and the database name are internal and may keep their defaults.
    foreach (['mail.php', 'logging.php'] as $file) {
        expect(file_get_contents(config_path($file)))->not->toContain("env('APP_NAME', 'Laravel')");
    }
});
