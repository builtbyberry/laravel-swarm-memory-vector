<?php

declare(strict_types=1);

namespace VectorCompatibility;

use Composer\Semver\Semver;

const CORE = 'builtbyberry/laravel-swarm';
const CANDIDATE_REF = '48ad4ef690363ca40ba7d3bd50e63e7fbe76ba4b';
const CANDIDATE_028_REF = '269f749102f8d4c525c12e5486c3f57893d78d6b';
const CANDIDATE_029_REF = 'd191246eef3793854ec0612190877b4cd1fdab27';
const AI_MINIMUM_REF = '101c7ea33cd8569d82570f753fbf38e48b7d3d95';
const CORE_RANGE = '^0.27 || ^0.28 || ^0.29';
const AI_RANGE = '^1.0';
const CORE_029_CONCURRENCY = '^13.44.1';
const CORE_029_FRAMEWORK_FLOOR = '13.44.1';
const LANES = ['adoption-minimum', 'adoption-current', 'adoption-028-minimum', 'adoption-028-current', 'adoption-029-minimum', 'adoption-029-current'];

function check(bool $condition, string $message): void
{
    if (! $condition) {
        throw new \RuntimeException($message);
    }
}

/**
 * The pinned core candidate a lane installs, as [synthetic version, immutable ref].
 *
 * @return array{0: string, 1: string}
 */
function coreCandidate(string $lane): array
{
    return match (true) {
        str_contains($lane, '-029') => ['0.29.0', CANDIDATE_029_REF],
        str_contains($lane, '-028') => ['0.28.0', CANDIDATE_028_REF],
        default => ['0.27.0', CANDIDATE_REF],
    };
}

function readJson(string $path): array
{
    return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
}

function prepare(array $root, string $lane, ?array $candidate): array
{
    check(in_array($lane, LANES, true), 'Unknown compatibility lane.');
    check(($root['require'][CORE] ?? null) === CORE_RANGE, 'Keep the complete supported core range.');
    check(($root['require']['laravel/ai'] ?? null) === AI_RANGE, 'Keep the complete supported AI range.');
    check(! isset($root['repositories']) && ! isset($root['replace']), 'Production manifest must not override package provenance.');
    foreach ($root['require'] as $constraint) {
        check(! str_contains($constraint, ' as '), 'Production dependencies must not use version aliases.');
    }
    check(($candidate['name'] ?? null) === CORE, 'Expected the official core candidate manifest.');
    check(($candidate['require']['laravel/ai'] ?? null) === AI_RANGE, 'Unexpected candidate AI contract.');
    if (str_contains($lane, '-029')) {
        check(($candidate['require']['illuminate/concurrency'] ?? null) === CORE_029_CONCURRENCY, 'Unexpected core 0.29 candidate Laravel floor.');
    }
    [$candidateVersion, $candidateRef] = coreCandidate($lane);
    // This synthetic version is CI-only: the source and archive are immutable.
    $candidate['version'] = $candidateVersion;
    $candidate['source'] = ['type' => 'git', 'url' => 'https://github.com/builtbyberry/laravel-swarm.git', 'reference' => $candidateRef];
    $candidate['dist'] = ['type' => 'zip', 'url' => 'https://api.github.com/repos/builtbyberry/laravel-swarm/zipball/'.$candidateRef, 'reference' => $candidateRef];
    unset($candidate['require-dev'], $candidate['scripts'], $candidate['repositories']);
    $root['repositories'] = [['type' => 'package', 'package' => $candidate]];
    $root['require'][CORE] = $candidateVersion;
    $root['require']['laravel/ai'] = str_ends_with($lane, '-minimum') ? '1.0.0' : AI_RANGE;

    return $root;
}

function packages(array $packages): array
{
    return array_column($packages, null, 'name');
}

function verify(array $locked, array $installed, string $lane): array
{
    check(in_array($lane, LANES, true), 'Unknown compatibility lane.');
    $evidence = [];
    foreach ([CORE, 'laravel/ai', 'laravel/framework'] as $name) {
        $lock = $locked[$name] ?? [];
        $actual = $installed[$name] ?? [];
        foreach (['version', 'source', 'dist'] as $field) {
            check(isset($lock[$field]) && ($actual[$field] ?? null) === $lock[$field], "{$name}: installed {$field} differs from lock or is absent.");
        }
        $version = ltrim($actual['version'], 'v');
        check((bool) preg_match('/^\d+\.\d+\.\d+$/D', $version), "{$name}: expected a stable version.");
        $repository = $name;
        check(($actual['source']['type'] ?? null) === 'git', "{$name}: expected git source.");
        check(($actual['source']['url'] ?? null) === "https://github.com/{$repository}.git", "{$name}: expected official source.");
        $ref = $actual['source']['reference'] ?? '';
        check((bool) preg_match('/^[a-f0-9]{40}$/D', $ref), "{$name}: expected immutable source reference.");
        check(($actual['dist']['type'] ?? null) === 'zip'
            && ($actual['dist']['reference'] ?? null) === $ref
            && ($actual['dist']['url'] ?? null) === "https://api.github.com/repos/{$repository}/zipball/{$ref}", "{$name}: expected matching official archive.");
        if ($name === CORE) {
            [$laneVersion, $laneRef] = coreCandidate($lane);
            check($version === $laneVersion, 'Wrong core version for lane.');
            check($ref === $laneRef, 'Wrong core source for lane.');
        } elseif ($name === 'laravel/ai') {
            check(Semver::satisfies($version, AI_RANGE), 'Expected official stable AI ^1.0.');
            if (str_ends_with($lane, '-minimum')) {
                check($version === '1.0.0' && $ref === AI_MINIMUM_REF, 'Expected exact official AI minimum.');
            }
        } elseif ($name === 'laravel/framework') {
            check(str_starts_with($version, '13.'), 'Expected Laravel 13.');
            if (str_contains($lane, '-029')) {
                check(version_compare($version, CORE_029_FRAMEWORK_FLOOR, '>='), 'Expected Laravel at or above the core 0.29 floor.');
            }
        }
        $evidence[] = "{$name} {$actual['version']} {$ref}";
    }

    check(Semver::satisfies($installed['laravel/ai']['version'], AI_RANGE), 'AI must satisfy the companion direct constraint.');
    $constraint = $locked[CORE]['require']['laravel/ai'] ?? null;
    check(is_string($constraint) && ($installed[CORE]['require']['laravel/ai'] ?? null) === $constraint, 'Installed core AI contract differs from lock or is absent.');
    check(Semver::satisfies($installed['laravel/ai']['version'], $constraint), 'AI does not satisfy the resolved core contract.');

    return $evidence;
}

if (realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    try {
        $command = $argv[1] ?? '';
        $lane = $argv[2] ?? '';
        if ($command === 'prepare') {
            $root = prepare(readJson('composer.json'), $lane, isset($argv[3]) ? readJson($argv[3]) : null);
            file_put_contents('composer.json', json_encode($root, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        } else {
            check($command === 'verify', 'Usage: compatibility.php prepare|verify LANE [candidate-manifest]');
            require 'vendor/autoload.php';
            $lock = readJson('composer.lock');
            $installed = readJson('vendor/composer/installed.json');
            $evidence = verify(packages(array_merge($lock['packages'], $lock['packages-dev'])), packages($installed['packages']), $lane);
            echo "Pinned candidate lane; NOT published-installability proof\n";
            echo implode("\n", $evidence)."\n";
        }
    } catch (\Throwable $e) {
        fwrite(STDERR, $e->getMessage()."\n");
        exit(1);
    }
}
