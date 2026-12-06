<?php

use App\Domain\Doctors\PracticeRole;
use App\Domain\Organizations\OrganizationRole;
use App\Models\User;
use App\Support\Http\ApiException;
use App\Support\Http\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;

beforeEach(function () {
    Route::middleware('api')->prefix('api/v1/_test')->group(function () {
        Route::get('validation', fn () => Validator::make(['name' => ''], ['name' => 'required'])->validate());
        Route::get('unauthenticated', fn () => throw new AuthenticationException);
        Route::get('authorization', fn () => throw new AuthorizationException);
        Route::get('abort-403', fn () => abort(403));
        Route::get('model-missing', fn () => throw (new ModelNotFoundException)->setModel(User::class, [1]));
        Route::get('abort-404', fn () => abort(404));
        Route::get('api-exception', fn () => throw new ApiException(ErrorCode::PlanLimit, 402, 'Limit reached.', ['limit' => 5]));
        Route::get('api-exception-bare', fn () => throw new ApiException(ErrorCode::SlotTaken, 409));
        Route::get('boom', fn () => throw new RuntimeException('secret internals'));
        Route::get('auth-only', fn () => 'ok')->middleware('auth:web');
    });
});

test('ping returns the success envelope', function () {
    $this->getJson('/api/v1/ping')->assertOk()->assertExactJson(['data' => ['pong' => true]]);
});

test('validation failures map to 422 VALIDATION_FAILED with field details', function () {
    $this->getJson('/api/v1/_test/validation')
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'VALIDATION_FAILED')
        ->assertJsonStructure(['error' => ['code', 'message', 'details' => ['name']]]);
});

test('authentication failures map to 401 UNAUTHENTICATED', function () {
    $this->getJson('/api/v1/_test/unauthenticated')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
    $this->getJson('/api/v1/_test/auth-only')->assertUnauthorized()->assertJsonPath('error.code', 'UNAUTHENTICATED');
});

test('authorization failures and 403 aborts map to FORBIDDEN', function (string $path) {
    $this->getJson("/api/v1/_test/{$path}")->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');
})->with(['authorization', 'abort-403']);

test('missing models and 404 aborts map to NOT_FOUND', function (string $path) {
    $this->getJson("/api/v1/_test/{$path}")->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
})->with(['model-missing', 'abort-404']);

test('unknown api urls return the NOT_FOUND envelope', function () {
    $this->getJson('/api/v1/nope')->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');
});

test('an api exception renders its own code, status, message and details', function () {
    $this->getJson('/api/v1/_test/api-exception')
        ->assertStatus(402)
        ->assertExactJson(['error' => ['code' => 'PLAN_LIMIT', 'message' => 'Limit reached.', 'details' => ['limit' => 5]]]);
});

test('details is omitted when there are none', function () {
    $response = $this->getJson('/api/v1/_test/api-exception-bare')->assertStatus(409);

    expect($response->json('error.code'))->toBe('SLOT_TAKEN')
        ->and($response->json('error'))->not->toHaveKey('details')
        ->and($response->json('error.message'))->toBeString()->not->toBeEmpty();
});

test('unexpected exceptions become a generic 500 without leaking internals', function () {
    config(['app.debug' => false]);

    $response = $this->getJson('/api/v1/_test/boom')->assertStatus(500);

    expect($response->json('error.code'))->toBe('SERVER_ERROR')
        ->and($response->json('error.message'))->toBe('Server error.')
        ->and($response->getContent())->not->toContain('secret internals');
});

test('every spec error code exists', function () {
    expect(collect(ErrorCode::cases())->map->value->all())->toEqualCanonicalizing([
        'VALIDATION_FAILED', 'UNAUTHENTICATED', 'FORBIDDEN', 'NOT_FOUND', 'PLAN_LIMIT', 'SLOT_TAKEN',
        'ALREADY_BOOKED', 'SESSION_FULL', 'BOOKING_CLOSED', 'NOT_EDITABLE', 'INCOMPLETE_PRESCRIPTION',
        'DUPLICATE_REFERENCE', 'PAYMENT_AWAITING_REVIEW', 'METHOD_UNAVAILABLE', 'GATEWAY_UNAVAILABLE',
        'NOT_PENDING', 'SERVER_ERROR',
    ]);
});

test('tenant and permission middleware use the envelope on api routes', function () {
    Route::middleware(['api', 'auth:web', 'tenant', 'perm:prescription:write'])->get('/api/v1/_test/tenant', fn () => 'ok');

    $stranger = User::factory()->create();
    $this->actingAs($stranger)->getJson('/api/v1/_test/tenant')
        ->assertNotFound()->assertJsonPath('error.code', 'NOT_FOUND');

    $receptionist = User::factory()->create();
    joinOrganization($receptionist, OrganizationRole::Receptionist);
    $this->actingAs($receptionist)->getJson('/api/v1/_test/tenant')
        ->assertForbidden()->assertJsonPath('error.code', 'FORBIDDEN');

    $owner = User::factory()->create();
    joinPractice($owner, PracticeRole::Owner);
    $this->actingAs($owner)->getJson('/api/v1/_test/tenant')->assertOk();
});
