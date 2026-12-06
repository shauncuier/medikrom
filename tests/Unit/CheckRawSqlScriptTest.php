<?php

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function runRawSqlCheck(?string $dir = null, array $env = []): Process
{
    $process = new Process(array_filter(['bash', dirname(__DIR__, 2).'/scripts/check-raw-sql.sh', $dir]), env: $env);
    $process->run();

    return $process;
}

beforeEach(function () {
    $this->dir = sys_get_temp_dir().'/raw-sql-'.Str::random(8);
    mkdir($this->dir.'/Support/Database', recursive: true);
    mkdir($this->dir.'/Domain/Tenancy', recursive: true);
    file_put_contents($this->dir.'/Clean.php', '<?php $users = User::query()->where("a", 1)->get();');
});

afterEach(fn () => (new Filesystem)->deleteDirectory($this->dir));

it('passes on the application tree', function () {
    $process = runRawSqlCheck();

    expect($process->getExitCode())->toBe(0, $process->getOutput());
});

it('flags raw sql and tenant bypasses outside the allow-list', function (string $code) {
    file_put_contents($this->dir.'/Leaky.php', "<?php {$code}");

    $process = runRawSqlCheck($this->dir);

    expect($process->getExitCode())->toBe(1)
        ->and($process->getOutput())->toContain('Leaky.php');
})->with([
    'DB::table(\'patients\')->get();',
    'DB::insert(\'insert into x values (1)\');',
    'DB::update(\'update x set a = 1\');',
    'DB::delete(\'delete from x\');',
    'DB::scalar(\'select 1\');',
    'DB::affectingStatement(\'update x set a = 1\');',
    'DB::select(\'select 1\');',
    'DB::raw(\'1\');',
    '$q->havingRaw(\'count(*) > 1\');',
    '$q->groupByRaw(\'a\');',
    '$q->whereRaw(\'1 = 1\');',
    'Patient::query()->toBase()->get();',
    'Patient::query()->getQuery()->delete();',
    'DB::query()->from(\'x\')->get();',
    'Patient::query()->fromRaw(\'(select 1) as x\')->get();',
    'DB::connection(\'sqlite\')->table(\'x\')->get();',
    'DB::connection(config(\'database.default\'))->select(\'select 1\');',
    'DB::connection()->statement(\'select 1\');',
    'DB::connection()->insert(\'x\');',
    'DB::connection()->update(\'x\');',
    'DB::connection()->delete(\'x\');',
    'DB::connection()->unprepared(\'x\');',
    'DB::connection()->selectOne(\'x\');',
    'DB::connection()->scalar(\'x\');',
    "DB::connection('x')\n    ->table('patients')\n    ->get();",
]);

it('allows connection handles used for non-query purposes and fromSub', function () {
    file_put_contents($this->dir.'/Fine.php', "<?php DB::connection('x')->getDriverName();\n\$q->fromSub(\$sub, 'a');\nDB::connection('x')\n    ->transaction(fn () => 1);");

    expect(runRawSqlCheck($this->dir)->getExitCode())->toBe(0);
});

it('reports the line of a multi-line connection chain', function () {
    file_put_contents($this->dir.'/Chain.php', "<?php\n\nDB::connection('x')\n    ->table('t');");

    expect(runRawSqlCheck($this->dir)->getOutput())->toContain('Chain.php:3:');
});

it('allows the engine helper and the tenant builder only', function () {
    file_put_contents($this->dir.'/Support/Database/Guards.php', '<?php DB::statement("select 1");');
    file_put_contents($this->dir.'/Domain/Tenancy/TenantBuilder.php', '<?php $this->toBase()->insert([]);');

    expect(runRawSqlCheck($this->dir)->getExitCode())->toBe(0);

    file_put_contents($this->dir.'/Domain/Tenancy/Other.php', '<?php $this->toBase()->insert([]);');

    expect(runRawSqlCheck($this->dir)->getExitCode())->toBe(1);
});

it('fails instead of passing when grep itself fails', function () {
    $process = runRawSqlCheck($this->dir.'/missing');

    expect($process->getExitCode())->toBeGreaterThan(1);
});

it('passes on a tree without php files', function () {
    unlink($this->dir.'/Clean.php');
    file_put_contents($this->dir.'/notes.txt', 'nothing here');

    expect(runRawSqlCheck($this->dir)->getExitCode())->toBe(0);
});

it('does not count perl warnings as findings', function () {
    file_put_contents($this->dir.'/Noisy.pm', 'package Noisy; warn "noise from perl\\n"; 1;');

    $process = runRawSqlCheck($this->dir, ['PERL5OPT' => '-I'.$this->dir.' -MNoisy']);

    expect($process->getExitCode())->toBe(0, $process->getOutput())
        ->and($process->getOutput())->not->toContain('noise from perl')
        ->and($process->getErrorOutput())->toContain('noise from perl');
});

it('fails when perl itself fails', function () {
    $process = runRawSqlCheck($this->dir, ['PERL5OPT' => '-MNo::Such::Module']);

    expect($process->getExitCode())->toBe(2)
        ->and($process->getErrorOutput())->toContain('perl failed');
});
