<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

beforeEach(function () {
    Route::middleware('web')->post('_test/locale-validation', fn () => Validator::make(request()->all(), ['name' => 'required'])->validate());
    Route::middleware('api')->prefix('api/v1/_test')->group(function () {
        Route::get('locale-validation', fn () => Validator::make(['name' => ''], ['name' => 'required'])->validate());
        Route::get('locale-missing', fn () => abort(404));
    });
});

test('unsupported locale falls back to english', function (string $cookie) {
    $this->withUnencryptedCookie('df_locale', $cookie)->get(route('home'))->assertOk();
    expect(app()->getLocale())->toBe('en');

    $this->withCookie('df_locale', $cookie)->get(route('home'))->assertOk();
    expect(app()->getLocale())->toBe('en');
})->with(['fr', 'bn-BD', '<script>']);

test('guests keep their language in a cookie', function () {
    $this->put(route('locale.update'), ['locale' => 'bn'])
        ->assertRedirect()
        ->assertCookie('df_locale', 'bn');

    $this->withCookie('df_locale', 'bn')->get(route('home'))->assertOk()->assertInertia(fn ($page) => $page
        ->where('locale', 'bn')
        ->where('translations.common.language.bn', 'বাংলা'));
    expect(app()->getLocale())->toBe('bn');
});

test('signed-in users keep their chosen language', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->put(route('locale.update'), ['locale' => 'bn'])->assertRedirect();

    expect($user->fresh()->locale)->toBe('bn');

    $this->flushSession();
    $this->actingAs($user->fresh())->get(route('dashboard'))->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

test('the saved user language beats the cookie', function () {
    $user = User::factory()->create(['locale' => 'bn']);

    $this->actingAs($user)->withCookie('df_locale', 'en')->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));
});

test('a user who never chose a language follows the cookie, then english', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->withCookie('df_locale', 'bn')->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'bn'));

    $this->defaultCookies = [];
    $this->actingAs($user)->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

test('the language chosen as a guest survives logging in', function () {
    $user = User::factory()->create();

    $this->put(route('locale.update'), ['locale' => 'bn'])->assertCookie('df_locale', 'bn');

    $this->withCookie('df_locale', 'bn')
        ->post(route('login.store'), ['login' => $user->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    expect($user->fresh()->locale)->toBe('bn');

    $this->defaultCookies = [];
    $this->get(route('dashboard'))->assertInertia(fn ($page) => $page
        ->where('locale', 'bn')
        ->where('auth.user.locale', 'bn'));
});

test('logging in never overrides a saved language with the cookie', function () {
    $user = User::factory()->create(['locale' => 'en']);

    $this->withCookie('df_locale', 'bn')
        ->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    expect($user->fresh()->locale)->toBe('en');

    $this->withCookie('df_locale', 'bn')->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('locale', 'en'));
});

test('logging in ignores an unsupported cookie value', function (string $cookie) {
    $user = User::factory()->create();

    $this->withCookie('df_locale', $cookie)
        ->post(route('login.store'), ['login' => $user->email, 'password' => 'password']);

    expect($user->fresh()->locale)->toBeNull();
})->with(['fr', 'bn-BD', 'BN', '<script>']);

test('registering keeps the language chosen as a guest', function () {
    $this->withCookie('df_locale', 'bn')->post(route('register.store'), [
        'name' => 'Guest Bangla',
        'login' => 'guest-bn@example.com',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertRedirect(route('dashboard', absolute: false));

    expect(User::where('email', 'guest-bn@example.com')->value('locale'))->toBe('bn');
});

test('only supported locales can be chosen', function () {
    $this->putJson(route('locale.update'), ['locale' => 'fr'])->assertUnprocessable()->assertJsonValidationErrors('locale');
    $this->putJson(route('locale.update'), [])->assertUnprocessable();
});

test('validation messages come back in bangla', function () {
    $response = $this->withCredentials()->withCookie('df_locale', 'bn')->postJson('/_test/locale-validation', []);

    $response->assertUnprocessable();
    expect($response->json('errors.name.0'))
        ->toBe(trans('validation.required', ['attribute' => 'name'], 'bn'))
        ->not->toBe(trans('validation.required', ['attribute' => 'name'], 'en'));
});

test('the api reads the accept-language header', function (string $header, string $expected) {
    $response = $this->getJson('/api/v1/_test/locale-validation', ['Accept-Language' => $header])->assertUnprocessable();

    expect($response->json('error.code'))->toBe('VALIDATION_FAILED')
        ->and($response->json('error.message'))->toBe(trans('validation.required', ['attribute' => 'name'], $expected))
        ->and(app()->getLocale())->toBe($expected);
})->with([
    ['bn', 'bn'],
    ['bn-BD,bn;q=0.9,en;q=0.8', 'bn'],
    ['fr', 'en'],
    ['', 'en'],
]);

test('the api error envelope default message is bangla when asked', function () {
    $this->getJson('/api/v1/_test/locale-missing', ['Accept-Language' => 'bn'])
        ->assertNotFound()
        ->assertJsonPath('error.message', 'পাওয়া যায়নি।');
});

function inertiaVisit(TestCase $test, ?string $loaded, string $locale = 'en'): TestResponse
{
    $headers = ['X-Inertia' => 'true', 'X-Inertia-Version' => (string) app(HandleInertiaRequests::class)->version(request())];

    if ($loaded !== null) {
        $headers['X-Inertia-Except-Once-Props'] = $loaded;
    }

    return $test->withCookie('df_locale', $locale)->get(route('home'), $headers)->assertOk();
}

test('translations are sent once per locale', function () {
    $first = inertiaVisit($this, null);
    expect($first->json('props.translations.common.language.bn'))->toBe('বাংলা')
        ->and($first->json('onceProps'))->toHaveKey('translations.en');

    $again = inertiaVisit($this, 'translations.en');
    expect($again->json('props'))->not->toHaveKey('translations')
        ->and($again->json('onceProps')['translations.en']['prop'])->toBe('translations');
});

test('a language change resends the translations', function () {
    $bangla = inertiaVisit($this, 'translations.en', 'bn');
    expect($bangla->json('props.locale'))->toBe('bn')
        ->and($bangla->json('props.translations.common.language.en'))->toBe(trans('app.common.language.en', locale: 'bn'));

    // Back to English: the client has seen both keys but only holds the Bangla strings.
    $english = inertiaVisit($this, 'translations.en,translations.bn', 'en');
    expect($english->json('props.translations.auth.login.title'))->toBe(trans('app.auth.login.title', locale: 'en'));
});
