<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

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
