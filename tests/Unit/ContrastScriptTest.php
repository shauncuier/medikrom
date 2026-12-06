<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function runContrastCheck(?string $css = null): Process
{
    $process = new Process(array_filter(['node', dirname(__DIR__, 2).'/scripts/check-contrast.mjs', $css]));
    $process->run();

    return $process;
}

function contrastFixture(string $destructiveForeground, string $destructiveText = 'oklch(0.5 0.2 27)', string $input = 'oklch(0.6 0 0)'): string
{
    $light = "--background: oklch(1 0 0); --foreground: oklch(0.2 0 0); --card: oklch(1 0 0); --card-foreground: oklch(0.2 0 0);
        --muted: oklch(0.96 0 0); --muted-foreground: oklch(0.45 0 0); --primary: oklch(0.45 0.09 180); --primary-foreground: oklch(0.985 0 0);
        --secondary: oklch(0.96 0 0); --secondary-foreground: oklch(0.2 0 0); --accent: oklch(0.96 0 0); --accent-foreground: oklch(0.2 0 0);
        --destructive: oklch(0.55 0.2 27); --success: oklch(0.45 0.12 150); --success-foreground: oklch(0.985 0 0);
        --warning: oklch(0.8 0.15 80); --warning-foreground: oklch(0.2 0.04 70); --info: oklch(0.45 0.12 250); --info-foreground: oklch(0.985 0 0);
        --sidebar: oklch(0.98 0 0); --sidebar-foreground: oklch(0.2 0 0); --destructive-text: {$destructiveText}; --warning-text: oklch(0.5 0.1 70); --ring: oklch(0.55 0.1 180); --input: {$input};
        --popover: oklch(1 0 0); --sidebar-primary: oklch(0.45 0.09 180); --sidebar-primary-foreground: oklch(0.985 0 0);
        --sidebar-accent: oklch(0.94 0 0); --sidebar-accent-foreground: oklch(0.2 0 0);";

    return ":root { {$light} --destructive-foreground: {$destructiveForeground}; }\n.dark { {$light} --destructive-foreground: {$destructiveForeground}; }\n";
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/contrast-'.Str::random(8);
    mkdir($this->dir);
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->dir));

it('passes on the application stylesheet', function () {
    $process = runContrastCheck();

    expect($process->getExitCode())->toBe(0, $process->getOutput().$process->getErrorOutput());
});

it('passes on a fixture where every pair is readable', function () {
    file_put_contents($this->dir.'/ok.css', contrastFixture('oklch(0.985 0 0)'));

    expect(runContrastCheck($this->dir.'/ok.css')->getExitCode())->toBe(0);
});

it('fails when a foreground matches its background', function () {
    file_put_contents($this->dir.'/bad.css', contrastFixture('oklch(0.55 0.2 27)'));

    $process = runContrastCheck($this->dir.'/bad.css');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('FAIL  destructive');
});

it('fails when a text colour is unreadable on the page background', function () {
    file_put_contents($this->dir.'/text.css', contrastFixture('oklch(0.985 0 0)', 'oklch(0.8 0.1 27)'));

    $process = runContrastCheck($this->dir.'/text.css');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('FAIL  background  / destructive-text');
});

it('fails when input borders are too faint to see', function () {
    file_put_contents($this->dir.'/input.css', contrastFixture('oklch(0.985 0 0)', input: 'oklch(0.9 0 0)'));

    $process = runContrastCheck($this->dir.'/input.css');

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('FAIL  background  / input')
        ->and($process->getOutput())->toContain('FAIL  card        / input');
});

it('is not fooled by a glob in a quoted path before a comment', function () {
    file_put_contents($this->dir.'/glob.css', "@source '../views/*.blade.php';\n/* a note */\n".contrastFixture('oklch(0.985 0 0)'));

    expect(runContrastCheck($this->dir.'/glob.css')->getExitCode())->toBe(0);
});
