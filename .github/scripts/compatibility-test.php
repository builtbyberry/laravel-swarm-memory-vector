<?php

declare(strict_types=1);

namespace VectorCompatibility;

require __DIR__.'/compatibility.php';
require __DIR__.'/../../vendor/autoload.php';

function package(string $name, string $version, string $ref): array
{
    $repository = $name;

    return [
        'name' => $name, 'version' => $version,
        'source' => ['type' => 'git', 'url' => "https://github.com/{$repository}.git", 'reference' => $ref],
        'dist' => ['type' => 'zip', 'url' => "https://api.github.com/repos/{$repository}/zipball/{$ref}", 'reference' => $ref],
    ];
}

function rejects(callable $callback, string $label): void
{
    try {
        $callback();
    } catch (\RuntimeException) {
        return;
    }
    throw new \RuntimeException("Guard accepted negative control: {$label}");
}

$root = readJson($argv[1] ?? __DIR__.'/../../composer.json');
// Expected per-lane candidates, kept independent of coreCandidate() so a
// mapping mistake in the guard fails a positive lane instead of passing.
$expected = [
    'adoption-minimum' => ['0.27.0', CANDIDATE_REF],
    'adoption-current' => ['0.27.0', CANDIDATE_REF],
    'adoption-028-minimum' => ['0.28.0', CANDIDATE_028_REF],
    'adoption-028-current' => ['0.28.0', CANDIDATE_028_REF],
    'adoption-029-minimum' => ['0.29.0', CANDIDATE_029_REF],
    'adoption-029-current' => ['0.29.0', CANDIDATE_029_REF],
    'published-0.30-minimum' => ['0.30.0', PUBLISHED_030_REF],
    'published-0.30-current' => ['0.30.0', PUBLISHED_030_REF],
];
check(array_keys($expected) === LANES, 'Self-test lanes must match the guard lanes.');
check(count(array_unique([CANDIDATE_REF, CANDIDATE_028_REF, CANDIDATE_029_REF])) === 3, 'Each core generation must pin a distinct candidate.');
// The workflow fetches each candidate manifest by its own core_ref, kept
// separately from these constants: both jobs must name exactly these pins.
$workflow = file_get_contents(__DIR__.'/../workflows/tests.yml');
check(preg_match_all('/core_ref=([a-f0-9]{40})\b/', $workflow, $refs) === 6, 'Expected three core_ref pins in each workflow job.');
foreach ([CANDIDATE_REF, CANDIDATE_028_REF, CANDIDATE_029_REF] as $ref) {
    check(count(array_keys($refs[1], $ref, true)) === 2, "Workflow core_ref pins must match the guard candidate {$ref}.");
}
$controls = 0;
foreach (LANES as $lane) {
    [$coreVersion, $coreRef] = $expected[$lane];
    $core029 = str_contains($lane, '-029');
    $core030 = str_starts_with($lane, 'published-0.30-');
    $aiConstraint = $core030 ? '^1.3.0' : AI_RANGE;
    $aiMinimum = '1.3.0';
    $candidate = ['name' => CORE, 'require' => ['laravel/ai' => AI_RANGE] + ($core029 ? ['illuminate/concurrency' => CORE_029_CONCURRENCY] : [])];
    $set = packages([
        package(CORE, $coreVersion, $coreRef),
        package('laravel/ai', 'v'.$aiMinimum, $core030 ? PUBLISHED_030_AI_MINIMUM_REF : AI_MINIMUM_REF),
        package('laravel/framework', $core029 || $core030 ? 'v13.46.0' : 'v13.16.0', str_repeat('b', 40)),
    ]);
    $set[CORE]['require']['laravel/ai'] = $aiConstraint;
    verify($set, $set, $lane);
    $prepared = prepare($root, $lane, $candidate);
    check($core030 ? ! isset($prepared['repositories']) : $prepared['repositories'][0]['package']['source']['reference'] === $coreRef, 'Candidate must be immutable.');
    check($prepared['require']['laravel/ai'] === (str_ends_with($lane, '-minimum') ? $aiMinimum : $aiConstraint), 'Wrong AI lane pin.');
    check($prepared['require'][CORE] === $coreVersion, 'Candidate must stay pinned.');

    // Mutate the Composer evidence shape, both independently and in agreement.
    foreach (array_keys($set) as $name) {
        foreach (['version', 'source', 'dist'] as $field) {
            $bad = $set;
            unset($bad[$name][$field]);
            rejects(fn () => verify($set, $bad, $lane), "missing installed {$field}");
            rejects(fn () => verify($bad, $set, $lane), "missing locked {$field}");
            $controls += 2;
        }
        foreach (['dev-main', 'v99.0.0'] as $version) {
            $bad = $set;
            $bad[$name]['version'] = $version;
            rejects(fn () => verify($bad, $bad, $lane), "incorrect {$name} version");
            $controls++;
        }
        $bad = $set;
        $bad[$name]['source']['url'] = 'https://github.com/example/fork.git';
        rejects(fn () => verify($bad, $bad, $lane), 'fork source');
        $bad = $set;
        $bad[$name]['dist']['url'] = 'https://example.com/patched.zip';
        rejects(fn () => verify($bad, $bad, $lane), 'replaced archive');
        $bad = $set;
        $bad[$name]['dist']['reference'] = str_repeat('d', 40);
        rejects(fn () => verify($bad, $bad, $lane), 'archive ref mismatch');
        $bad = $set;
        $bad[$name]['source']['reference'] = 'main';
        $bad[$name]['dist']['reference'] = 'main';
        $bad[$name]['dist']['url'] = 'https://api.github.com/repos/'.$name.'/zipball/main';
        rejects(fn () => verify($bad, $bad, $lane), 'moving source ref');
        $bad = $set;
        $bad[$name]['source']['type'] = 'svn';
        rejects(fn () => verify($bad, $bad, $lane), 'wrong source type');
        $bad = $set;
        $bad[$name]['dist'] = ['type' => 'path', 'url' => '/tmp/local-package', 'reference' => str_repeat('a', 40)];
        rejects(fn () => verify($bad, $bad, $lane), 'path distribution');
        foreach (['version', 'source', 'dist'] as $field) {
            $bad = $set;
            $replacement = package($name, 'v5.1.0', str_repeat('9', 40));
            $bad[$name][$field] = $replacement[$field];
            rejects(fn () => verify($set, $bad, $lane), 'installed field mismatch');
            rejects(fn () => verify($bad, $set, $lane), 'locked field mismatch');
            $controls += 2;
        }
        $controls += 6;
    }
    foreach (['0.11.2', '2.0.0'] as $unsupportedAi) {
        $bad = $set;
        $bad['laravel/ai']['version'] = $unsupportedAi;
        rejects(fn () => verify($bad, $bad, $lane), 'unsupported AI');
        $controls++;
    }
    if (str_ends_with($lane, '-minimum')) {
        $bad = $set;
        $bad['laravel/ai']['version'] = 'v1.0.0';
        rejects(fn () => verify($bad, $bad, $lane), 'AI minimum blocked by a security advisory');
        $controls++;
    }
    if (str_ends_with($lane, '-current')) {
        $bad = $set;
        $bad['laravel/ai']['version'] = '2.0.0';
        $bad[CORE]['require']['laravel/ai'] = '^1.0 || ^2.0';
        rejects(fn () => verify($bad, $bad, $lane), 'AI outside companion range even with a broader core contract');
        $controls++;
    }
    $bad = $set;
    $bad[CORE]['version'] = '0.26.3';
    rejects(fn () => verify($bad, $bad, $lane), 'unsupported core');
    $controls++;
    if (str_contains($lane, '-028')) {
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.27.0', CANDIDATE_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'previous native core generation');
        $controls++;
    }
    if ($core029) {
        $bad = $set;
        $bad['laravel/framework'] = package('laravel/framework', 'v13.45.0', str_repeat('b', 40));
        rejects(fn () => verify($bad, $bad, $lane), 'Laravel below the core 0.29 floor');
        $staleCandidate = $candidate;
        $staleCandidate['require']['illuminate/concurrency'] = '^13.0';
        rejects(fn () => prepare($root, $lane, $staleCandidate), 'core 0.29 candidate without its Laravel floor');
        $controls += 2;
        foreach ([['0.28.0', CANDIDATE_028_REF], ['0.27.0', CANDIDATE_REF]] as [$previousVersion, $previousRef]) {
            $bad = $set;
            $bad[CORE] = array_replace($set[CORE], package(CORE, $previousVersion, $previousRef));
            rejects(fn () => verify($bad, $bad, $lane), 'previous native core generation');
            $controls++;
        }
    }
    if ($core030) {
        $bad = $set;
        $bad[CORE] = array_replace($set[CORE], package(CORE, '0.29.0', CANDIDATE_029_REF));
        rejects(fn () => verify($bad, $bad, $lane), 'previous core generation');
        $bad = $set;
        $bad['laravel/ai']['version'] = 'v1.2.3';
        rejects(fn () => verify($bad, $bad, $lane), 'AI below the core 0.30 minimum');
        $bad = $set;
        $bad[CORE]['require']['laravel/ai'] = '^1.0';
        rejects(fn () => verify($bad, $bad, $lane), 'stale core AI contract');
        $bad = $set;
        $bad['laravel/framework'] = package('laravel/framework', 'v13.45.0', str_repeat('b', 40));
        rejects(fn () => verify($bad, $bad, $lane), 'Laravel below the core 0.30 floor');
        $controls += 4;
    }
    $bad = $set;
    $bad[CORE]['require']['laravel/ai'] = '^0.99';
    rejects(fn () => verify($bad, $bad, $lane), 'unsatisfied actual core AI contract');
    rejects(fn () => verify($set, $bad, $lane), 'lock/install contract mismatch');
    $controls += 2;
    $differentInstalled = $set;
    $differentInstalled['laravel/framework'] = package('laravel/framework', $core029 || $core030 ? 'v13.46.1' : 'v13.17.0', str_repeat('e', 40));
    rejects(fn () => verify($set, $differentInstalled, $lane), 'valid installed package differs from lock');
    $controls++;
    foreach ([CORE, 'laravel/ai'] as $name) {
        if ($name === 'laravel/ai' && ! str_ends_with($lane, '-minimum')) {
            continue;
        }
        $bad = $set;
        $bad[$name] = array_replace($set[$name], package($name, $set[$name]['version'], str_repeat('d', 40)));
        rejects(fn () => verify($bad, $bad, $lane), 'wrong pinned commit in otherwise consistent evidence');
        $controls++;
    }
}
rejects(fn () => prepare($root, 'adoption-current', ['name' => 'example/fork', 'require' => ['laravel/ai' => AI_RANGE]]), 'wrong manifest identity');
rejects(fn () => prepare($root, 'adoption-current', ['name' => CORE, 'require' => ['laravel/ai' => '^0.10']]), 'wrong manifest contract');
$badRoot = $root;
$badRoot['require'][CORE] = '^0.26';
$candidate = ['name' => CORE, 'require' => ['laravel/ai' => AI_RANGE]];
rejects(fn () => prepare($badRoot, 'adoption-current', $candidate), 'wrong production core range');
rejects(fn () => verify([], [], 'unknown'), 'unknown lane');
$badRoot = $root;
$badRoot['require']['laravel/ai'] = '^0.11.2';
rejects(fn () => prepare($badRoot, 'adoption-current', $candidate), 'wrong production AI range');
foreach (['repositories', 'replace'] as $override) {
    $badRoot = $root;
    $badRoot[$override] = [];
    rejects(fn () => prepare($badRoot, 'adoption-current', $candidate), 'production provenance override');
    $controls++;
}
$badRoot = $root;
$badRoot['require']['example/aliased'] = 'dev-main as 1.0.0';
rejects(fn () => prepare($badRoot, 'adoption-current', $candidate), 'production version alias');
echo count(LANES).' positive lanes and '.($controls + 6)." negative dependency controls passed.\n";
