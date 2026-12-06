<?php

use App\Models\User;

dataset('translated pages', [
    'welcome' => ['/', 'welcome.headline', false],
    'login' => ['/login', 'auth.login.title', false],
    'register' => ['/register', 'auth.register.title', false],
    'forgot password' => ['/forgot-password', 'auth.forgot_password.title', false],
    'dashboard' => ['/dashboard', 'dashboard.title', true],
    'profile settings' => ['/settings/profile', 'settings.profile.title', true],
]);

test('pages ship their bangla strings', function (string $url, string $key, bool $signedIn) {
    $en = trans('app.'.$key, [], 'en');
    $bn = trans('app.'.$key, [], 'bn');

    expect($en)->not->toBe('app.'.$key)
        ->and($bn)->not->toBe('app.'.$key)
        ->and($bn)->not->toBe($en);

    $test = $signedIn ? $this->actingAs(User::factory()->create(['locale' => 'bn'])) : $this;

    $test->withCookie('df_locale', 'bn')->get($url)->assertOk()->assertInertia(fn ($page) => $page
        ->where('locale', 'bn')
        ->where('translations.'.$key, $bn));
})->with('translated pages');

test('no hardcoded strings are left in the react pages', function () {
    $output = [];
    exec('bash '.escapeshellarg(base_path('scripts/check-hardcoded-strings.sh')).' 2>&1', $output, $code);

    expect($code)->toBe(0, implode("\n", $output));
});
