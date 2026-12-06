<?php

test('favicon.svg draws the pulse mark', function () {
    $svg = file_get_contents(public_path('favicon.svg'));

    expect($svg)->toContain('M8 26h8l4-10 5 17 4-12 3 5h8')
        ->and($svg)->toContain('viewBox="0 0 48 48"');
});

test('apple-touch-icon.png is 180x180', function () {
    $size = getimagesize(public_path('apple-touch-icon.png'));

    expect($size[0])->toBe(180)->and($size[1])->toBe(180)->and($size['mime'])->toBe('image/png');
});

test('favicon.ico is a multi-size ico', function () {
    $ico = file_get_contents(public_path('favicon.ico'));

    expect(bin2hex(substr($ico, 0, 4)))->toBe('00000100')
        ->and(unpack('v', substr($ico, 4, 2))[1])->toBe(3);
});

test('the logo component draws the pulse path with token classes', function () {
    $source = file_get_contents(resource_path('js/components/app-logo-icon.tsx'));

    expect($source)->toContain('M8 26h8l4-10 5 17 4-12 3 5h8')
        ->and($source)->toContain('fill-primary')
        ->and($source)->toContain('stroke-primary-foreground');
});

test('the wordmark is real text in both languages', function () {
    foreach (['en' => 'Medikrom', 'bn' => 'মেডিক্রম'] as $locale => $brand) {
        $this->withCookie('df_locale', $locale)->get('/login')->assertOk()->assertInertia(fn ($page) => $page
            ->where('translations.brand.name', $brand));
    }

    expect(file_get_contents(resource_path('js/components/app-logo.tsx')))->toContain("t('brand.name')");
});

test('logo links in the auth layouts are named after the brand', function (string $layout) {
    $source = file_get_contents(resource_path('js/layouts/auth/'.$layout));

    // Each layout names its home link with the brand (visible wordmark or sr-only), never the page title.
    expect($source)->toContain("{t('brand.name')}")
        ->and($source)->not->toContain('sr-only">{title')
        ->and($source)->not->toContain('{name}');
})->with(['auth-card-layout.tsx', 'auth-split-layout.tsx', 'auth-simple-layout.tsx']);

test('the sidebar logo mark is not a direct child of the menu button', function () {
    $source = file_get_contents(resource_path('js/components/app-logo.tsx'));

    expect($source)->toContain('group-data-[collapsible=icon]:hidden')
        ->and($source)->toContain('size="sm"');
});
