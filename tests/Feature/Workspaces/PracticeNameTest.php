<?php

use App\Domain\Doctors\Models\DoctorProfile;
use App\Domain\Workspaces\SafeName;
use App\Models\User;

dataset('unsafe practice names', [
    'scheme' => ['Visit https://evil.example now'],
    'www' => ['www.evil'],
    'bare domain' => ['Karim clinic bit.ly'],
    'dot com' => ['evil.com practice'],
    'dot bd' => ['Chamber medikrom.com.bd'],
    'five digits' => ['Call 12345'],
    'bangla digits' => ['কল ০১৭১২৩'],
    'control character' => ["Dr. Karim\u{0007}"],
    'bidi override' => ["Dr. \u{202E}Karim"],
    'spaced phone number' => ['Call 0171 234 5678'],
    'dashed phone number' => ['Call 017-1234-56'],
    'spaced bangla phone' => ['কল ০১৭ ১২৩ ৪৫৬৭'],
    'any tld' => ['evil.click'],
    'fullwidth dot' => ["evil\u{FF0E}com"],
    'ideographic dot' => ["evil\u{3002}com"],
    'zero width space in domain' => ["evil.\u{200B}com"],
    'word joiner' => ["Dr\u{2060}Karim"],
    'byte order mark' => ["Kar\u{FEFF}im"],
    'left-to-right mark' => ["Kar\u{200E}im"],
    'fullwidth letters domain' => ['ｅｖｉｌ.ｃｏｍ'],
    'dr dot me' => ['Dr.Me'],
]);

it('refuses links, long numbers and control characters in a practice rename', function (string $name) {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner, 'Old');

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => $name])
        ->assertSessionHasErrors('practice_name');

    expect($practice->fresh()->practice_name)->toBe('Old');
})->with('unsafe practice names');

it('refuses the same in the doctor names used for the default practice name', function (string $name) {
    $user = User::factory()->withPhone()->create();

    $this->actingAs($user)->post(route('onboarding.doctor.store'), [
        'name_en' => $name, 'name_bn' => null, 'bmdc_number' => 'A-1', 'specialty' => 'Medicine',
    ])->assertSessionHasErrors('name_en');

    $this->actingAs($user)->post(route('onboarding.doctor.store'), [
        'name_en' => 'Karim', 'name_bn' => $name, 'bmdc_number' => 'A-1', 'specialty' => 'Medicine',
    ])->assertSessionHasErrors('name_bn');

    expect(DoctorProfile::query()->count())->toBe(0);
})->with('unsafe practice names');

it('explains the refusal in English and Bangla', function () {
    $owner = User::factory()->withPhone()->create();
    ownPractice($owner, 'Old');

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => 'evil.com'])
        ->assertSessionHasErrors(['practice_name' => 'Names cannot contain web addresses, phone numbers or long numbers.']);

    $owner->forceFill(['locale' => 'bn'])->save();
    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => 'evil.com'])
        ->assertSessionHasErrors(['practice_name' => 'নামে ওয়েব ঠিকানা, ফোন নম্বর বা লম্বা সংখ্যা রাখা যাবে না।']);
});

it('accepts ordinary names in both scripts', function (string $name) {
    $owner = User::factory()->withPhone()->create();
    $practice = ownPractice($owner, 'Old');

    $this->actingAs($owner)->patch(route('practice.update'), ['practice_name' => $name])->assertSessionHasNoErrors();

    expect($practice->fresh()->practice_name)->toBe($name);
})->with([
    "Dr. Karim's practice",
    'ডা. করিম-এর চেম্বার',
    'Gulshan Chamber 2',
    'Room 1204',
    'ক্ষ্‍ত্র চেম্বার',
    "কর\u{200C}িম",
    "র\u{200D}্য",
    'ডা. করিম চেম্বার',
    'House 12, Road 5',
    'Dr. Karim Chamber',
]);

it('refuses format characters at the edges too, where request trimming usually removes them', function (string $name) {
    expect(SafeName::isSafe($name))->toBeFalse();
})->with(["Karim\u{FEFF}", "\u{200E}Karim", "Karim\u{2060}", "\u{200B}Karim"]);
