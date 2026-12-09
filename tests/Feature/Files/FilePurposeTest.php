<?php

use App\Domain\Files\FilePurpose;

it('accepts only the sniffed types each purpose allows', function (FilePurpose $purpose, string $mime, bool $allowed) {
    expect($purpose->allows($mime))->toBe($allowed);
})->with([
    [FilePurpose::DoctorVerification, 'image/jpeg', true],
    [FilePurpose::DoctorVerification, 'application/pdf', true],
    [FilePurpose::DoctorVerification, 'image/webp', false],
    [FilePurpose::DoctorSignature, 'image/png', true],
    [FilePurpose::DoctorSignature, 'application/pdf', false],
    [FilePurpose::DoctorPhoto, 'image/webp', true],
    [FilePurpose::DoctorPhoto, 'application/x-dosexec', false],
]);

it('lowers the size limit per purpose and never exceeds the global limit', function () {
    expect(FilePurpose::DoctorVerification->maxKilobytes())->toBe(5120)
        ->and(FilePurpose::DoctorSignature->maxKilobytes())->toBe(1024)
        ->and(FilePurpose::DoctorPhoto->maxKilobytes())->toBe(2048);

    config(['files.max_kilobytes' => 1500]);

    expect(FilePurpose::DoctorVerification->maxKilobytes())->toBe(1500)
        ->and(FilePurpose::DoctorSignature->maxKilobytes())->toBe(1024);
});

it('audits views of verification files only', function () {
    expect(FilePurpose::DoctorVerification->auditsViews())->toBeTrue()
        ->and(FilePurpose::DoctorSignature->auditsViews())->toBeFalse()
        ->and(FilePurpose::DoctorPhoto->auditsViews())->toBeFalse();
});

it('maps stored types to a download extension', function () {
    expect(FilePurpose::DoctorPhoto->extensionFor('image/jpeg'))->toBe('jpg')
        ->and(FilePurpose::DoctorVerification->extensionFor('application/pdf'))->toBe('pdf');
});
