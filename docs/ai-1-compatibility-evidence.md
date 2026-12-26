# AI 1.x compatibility evidence

This is candidate evidence for companion v0.2.0, recorded 2026-09-24. It does
not establish publication, Packagist-only installation, AWS SDK transport, or
release readiness. No production runtime, migration, config, or public reader
signature changed. The embedder remains text-only.

## Frozen source and dependency identities

- Companion implementation starts at release scaffold
  `a34c5033c852c6a243f36fe64f9d769441bd0674`, based on main
  `9f33d350e65f05927fca2cf0f2b2141ab026e1ba`.
- Core candidate: `48ad4ef690363ca40ba7d3bd50e63e7fbe76ba4b`.
  CI-only package metadata assigns 0.27.0 to that exact official source/archive.
- Both actual resolutions selected official AI v1.0.0 at
  `101c7ea33cd8569d82570f753fbf38e48b7d3d95`; current equalled minimum on this date.
- Current selected Laravel v13.33.0 at
  `91188a17ceaa3dbace6e8a5f7abd0d042e466359`.
- Minimum selected Laravel v13.16.0 at
  `66d5cdac5afd508dc6519ca59f5cc9b2c93a2b67`.

Each lane resolved separately with its own lock and installed metadata. The
[verification script](../.github/scripts/compatibility.php) checks official git
and archive URLs, immutable references, exact candidate/minimum identity,
lock/installed agreement and compatible native constraints. Production
`composer.json` contains core `^0.27` and AI `^1.0` without repositories,
replacement packages, or dependency version aliases; it was restored after
preparation. The ordinary development branch alias is `0.2.x-dev`.

## Acceptance and executable evidence

| Contract | Tests |
|---|---|
| Native OpenAI/Voyage model, ordered text, requested dimension key and numeric vector response | [LaravelAiEmbedderTest](../tests/Feature/LaravelAiEmbedderTest.php), `native embedding HTTP contracts preserve provider model ordered text and dimension keys` (two datasets) |
| Fixed width rejection; real HTTP failure; empty batch makes no request | Same file, `native wire dimensions are checked before returning an embedding` and `native wire HTTP errors remain failures and empty batches do not call HTTP` |
| Public persistence/query/ranking/update/forget and provider-before-transaction | [NativeEmbeddingCompatibilityTest](../tests/Feature/NativeEmbeddingCompatibilityTest.php), `native HTTP embeddings persist query rank update and forget through the public consumer` |
| Outermost redaction reaches outgoing native input and canonical storage | Same file, `the outer capture policy redacts native outgoing text and persisted memory` |
| Default failure removes stale vector but persists memory; throw preserves both tables; query unavailable | Same file, `native provider failure preserves default storage and removes an old vector`, `native provider failure under throw policy leaves both tables unchanged`, and single-input missing/empty result cases |
| Authorization before ranking, resolved scope id, empty/withheld no-call, defensive result filtering | [SwarmVectorMemoryReaderTest](../tests/Feature/SwarmVectorMemoryReaderTest.php), `the ranker receives only policy authorized entries and their resolved scope id`, `empty or policy withheld scopes never reach the embedder or ranker` |
| Actual database mutations roll back on post-write index failure | [VectorMemoryStoreTest](../tests/Feature/VectorMemoryStoreTest.php), `an index failure rolls back canonical and vector writes on the same connection` (put and forget) |
| Real active index/driver/native vector column and candidate/scope/limit filtering | Retained [VectorIndexTest](../tests/Feature/VectorIndexTest.php); these run in both scan and hosted pgvector jobs |
| Optional SDK absence, missing-SDK guidance and actual native metadata floors | NativeEmbeddingCompatibilityTest's two `optional provider SDKs...` / `native AI metadata...` tests |

Only the HTTP transport is faked in native consumer proofs; native gateway,
embedder, canonical store, index and public reader execute. Requests cannot
escape the exact-route fixtures, cache is disabled, and credentials are fake.
The transaction-level assertion compares to the test's baseline rather than
incorrectly demanding zero inside RefreshDatabase. Existing Run-parent seeding
and foreign keys remain enabled.

## Local gates and hosted boundary

On PHP 8.5.8 with SQLite scan:

| Gate | Current dependencies | Minimum dependencies |
|---|---|---|
| Full `composer test -- --fail-on-skipped --fail-on-incomplete --fail-on-risky` | 46 tests / 127 assertions, pass | 46 tests / 127 assertions, pass |
| Added optional metadata test after approved evidence amendment | 1 test / 11 assertions, pass | 1 test / 11 assertions, pass |
| Dependency guard self-tests | 2 positive lanes / 144 negative controls, pass | Same, pass |
| `composer analyse` | Pass, no errors | Covered by current lane as configured |
| `composer lint` | Pass; amended file formatted and checked separately | Same source |

The final source has 47 tests; the recorded local evidence is the unchanged
46-test suite plus the subsequent isolated metadata test, not a claimed new
47-test full-suite run. Minimum provenance startup reports an upstream
Symfony translation implicit-nullability deprecation on PHP 8.5; the suite
passes with no skips/incomplete/risky tests. No upstream code was patched.

[CI](../.github/workflows/tests.yml) at v0.2.0 had six meaningful lanes: PHP 8.4/8.5
minimum/current scan (four), and PHP 8.4 minimum/current PostgreSQL17 native
pgvector (two). Old-core lanes were removed because those advertised ranges
are intentionally dropped and cannot solve with AI 1. All jobs retain
fail-on-skipped/incomplete/risky. Actual PostgreSQL driver/index/vector-column
assertions prevent SQLite from passing as pgvector. Final-head hosted runs,
independent implementation review and merge evidence are still required; no
local PostgreSQL execution is claimed by this document.

## Optional provider evidence and safety boundary

Installed native AI 1 metadata suggests AWS SDK and MCP but requires neither.
Its declared conflicts are AWS `<3.369.1` and MCP `<1.0`; the test reads the
actual installed native manifest and verifies those floor predicates.

The original exact AWS 3.369.1 dry run and older 3.369.0 dry run exited 2 under
Composer advisory `PKSA-4t1p-xpk2-nsss`. They do **not** prove successful minimum
installation or native-floor solver rejection. The original minimum fixture
also omitted Laravel's aggregate replacement and reported unresolved
`illuminate/concurrency`; adding `laravel/framework:^13.16` corrected that
fixture. Original blocked output is retained in the execution packet.

The [primary AWS advisory](https://github.com/aws/aws-sdk-php/security/advisories/GHSA-27qh-8cxx-2cr5)
affects SDK 3.11.7–3.371.3 and identifies 3.371.4 as patched. Consequently the
approved evidence amendment keeps the native minimum as metadata evidence and
uses current patched SDK resolution, without disabling or ignoring advisories.

The corrected disposable consumer requires frozen core 0.27.0, official AI 1.0.0,
Laravel `^13.16` and AWS `^3.369.1`. Running
`composer update --dry-run --no-scripts --no-plugins --no-interaction --no-progress`
passed and selected AWS **3.397.0**; separately retrieved official package
metadata identifies source/archive `8d2c3adc6ab2d7c6160a9034867cd4bd2b535619`.
This is a successful dependency solve, not an SDK installation/transport test.
Ordinary package tests still have neither SDK nor MCP installed; native Bedrock
selection gives installation guidance and makes no HTTP call.

## Controlled fault detection

All ten faults below failed for the targeted assertion and restored green.
Verifier faults caused `Guard accepted negative control`, not merely expected
rejection of malformed input. The lock-agreement fault retained field-presence
checks so missing-field bootstrap errors were not counted as proof. Native
metadata mutation affected the disposable installed manifest only.

| Fault | Focused command selection | Red exit | Restored exit |
|---|---|---|---|
| dimension-forwarding | `tests/Feature/LaravelAiEmbedderTest.php --filter=native embedding HTTP contracts --compact` | 1 | 0 |
| response-extraction | `tests/Feature/LaravelAiEmbedderTest.php --filter=native embedding HTTP contracts --compact` | 1 | 0 |
| authorized-candidates | `tests/Feature/SwarmVectorMemoryReaderTest.php --filter=the ranker receives only --compact` | 2 | 0 |
| atomic-rollback | `tests/Feature/VectorMemoryStoreTest.php --filter=an index failure rolls back --compact` | 1 | 0 |
| core-pin | `.github/scripts/compatibility-test.php <production-manifest>` | 255 | 0 |
| core-version | `.github/scripts/compatibility-test.php <production-manifest>` | 255 | 0 |
| ai-minimum | `.github/scripts/compatibility-test.php <production-manifest>` | 255 | 0 |
| ai-range | `.github/scripts/compatibility-test.php <production-manifest>` | 255 | 0 |
| lock-installed | `.github/scripts/compatibility-test.php <production-manifest>` | 255 | 0 |
| native-optional-metadata | `tests/Feature/NativeEmbeddingCompatibilityTest.php --filter=native AI metadata --compact` | 1 | 0 |

For each probe the source bytes were saved, mutated, tested, restored exactly,
and the same focused command rerun. The following SHA-256 values are the
identical before/restored identities; the third column records the faulty bytes.

| Fault | Before = restored SHA-256 | Faulty SHA-256 |
|---|---|---|
| dimension-forwarding | `46e10a3535867ff8219bb976deea229b138988231fb8b88ad7578fdecf3bcf7a` | `9ce944f75cdb4d761b51ca60bebd6e2d2e000f6eb9fc2254fa318127842cabf6` |
| response-extraction | `46e10a3535867ff8219bb976deea229b138988231fb8b88ad7578fdecf3bcf7a` | `18e7e0beb5983541b7d2b0878e90e9c594156489136d325886d84a2c9660822c` |
| authorized-candidates | `d4b8950647af0231db7b350a738024055259194c294e5640225f5db129a1f3b7` | `90a58e39e631ca42a3a99ad9d87f17f0d70e7e5d6b1c7b94ca113962a3f746f2` |
| atomic-rollback | `13f79a7d839e67debb27162f9440fa17e963b65ea2babd074f610e9e72b4d4ab` | `e6ad07a8583193438ce32d252af18afcf0921e7f27545edae05ccfbb00064121` |
| core-pin | `a3fe6bde7f1d5e8cbc8e55fc335b00d234e5bccc146aed72922458d2895096d9` | `487793673196e92ef3d3f63abde1940f33ebbc81fb3ceb8abf1279ccd3556086` |
| core-version | `a3fe6bde7f1d5e8cbc8e55fc335b00d234e5bccc146aed72922458d2895096d9` | `ca61260fb504370046f8241f9776aa92a14c04efbdca695b6708fe3ddfdda873` |
| ai-minimum | `a3fe6bde7f1d5e8cbc8e55fc335b00d234e5bccc146aed72922458d2895096d9` | `1bc6a38218bc4542757f67374e25440542ac189d7fa1f3eeeb9f2b09b47f8bfd` |
| ai-range | `a3fe6bde7f1d5e8cbc8e55fc335b00d234e5bccc146aed72922458d2895096d9` | `972edaf7fedbc23df5d6ff91f88efad14ea7d7fea9e718a2d5f0303f3c75bf37` |
| lock-installed | `a3fe6bde7f1d5e8cbc8e55fc335b00d234e5bccc146aed72922458d2895096d9` | `4837b5419b3bb00ff889478ba411d97d452ade56d3e56fc5e4a4c79aabeaca89` |
| native-optional-metadata | `b80b0098fe68b6ea5bcd741ddcc3c508c64516f363738bdf5384b27af4769943` | `3cf31419b0220991688179263ca5f53dcce7019d184330275b8654e2b07435a4` |

## Review and evidence handoff

Independent plan reviewer `c4_pressure_vector` approved plan hash
`f40872bff073218aaa076b05266b6b9db293246584830a900adca02528274cc5` after C4-VP1,
and optional-dependency amendment hash
`0c8135ec181111bc8d9d45cf7982d58ad059d3b299ee69c72ecc7f1b0f4dde86`.
These approvals concern plans, not implementation approval.

The execution packet `ai-1.0-adoption-2026-09-23/evidence/C4-vector` retains
separate locks/installed identities, full gate logs, exact fault logs/hashes,
original advisory refusals, patched solve output and optional metadata.
The component PR/lifecycle owner attaches that packet and final-head CI/review
links before merging to `release/v0.2.0`. No main merge, tag or publication is
included in this component.

## v0.3.0 core 0.28 addendum

Companion v0.3.0 (recorded 2026-09-30) admits core `^0.28` alongside `^0.27` on the
same Laravel AI 1.x line. This is an additive dependency-compatibility change: no
production runtime, migration, configuration, public reader signature, or embedder
change. The production `composer.json` core constraint is `^0.27 || ^0.28`.

- Core 0.28 candidate: `269f749102f8d4c525c12e5486c3f57893d78d6b`
  (release/v0.28.0 HEAD). CI-only package metadata assigns 0.28.0 to that exact
  official source/archive. Its `require` block (PHP `^8.4`, `laravel/ai ^1.0`) is
  byte-identical to the 0.27 candidate, so minimum/current resolution is unchanged.
- CI adds two `adoption-028` lanes to each job: PHP 8.4/8.5 scan (four) and PHP 8.4
  real PostgreSQL17/pgvector (two), for twelve meaningful lanes overall. The
  dependency guard self-test now covers four positive lane models and 282 negative
  controls, including a discriminating control that rejects a v0.27 core on the
  v0.28 lane.
- Local validation on the companion branch: guard self-test, `composer lint`,
  `composer analyse`, and the 47-test scan suite pass against published core 0.27.0
  / AI 1.0.1; the core-0.28 install proof is the `adoption-028` CI lanes. Final-head
  hosted runs and independent review remain required before merge.

## v0.4.0 core 0.29 addendum

Companion v0.4.0 admits core `^0.29` alongside `^0.27` and `^0.28` on the same
Laravel AI 1.x line. This is an additive dependency-compatibility change: no
production runtime, migration, configuration, public reader signature, or embedder
change. The production `composer.json` core constraint is `^0.27 || ^0.28 || ^0.29`.

- Core 0.29 candidate: `4bb1dc38ea39ce1f78a56220e4693359613fe281`
  (release/v0.29.0). CI-only package metadata assigns 0.29.0 to that exact
  official source/archive. That candidate requires `illuminate/concurrency
  ^13.46.0`, the floor the candidate manifest check enforces.
- The core symbols this package uses (`MemoryStore`, `SwarmMemory`,
  `DatabaseMemoryStore`, `RedactingMemoryStore`, `AgentVisibleMemoryView`,
  `MemoryEntry`, `MemoryScope`, the capture and propagation policies,
  `ActiveRunContext`, `RunContext`, `SwarmCapture`, `Recall`) change only
  additively between core v0.28.1 and the candidate: `ActiveRunContext::exit()`
  gains an optional run id, and `ActiveRunContext`, `ActiveRunRecord` and
  `SwarmCapture` gain new members. The durable outbox and store signature changes
  in core 0.29 are outside this package.
- CI adds two `adoption-029` lanes to each job: PHP 8.4/8.5 scan (four) and PHP 8.4
  real PostgreSQL17/pgvector (two), for eighteen meaningful lanes overall. The
  dependency guard self-test now covers six positive lane models and 426 negative
  controls, including discriminating controls that reject a v0.28 or v0.27 core
  on the v0.29 lane. On the v0.29 lanes the guard also requires the candidate
  manifest to carry core's `illuminate/concurrency ^13.46.0` floor and the
  installed Laravel to be 13.46.0 or newer. The self-test keeps its own
  lane-to-candidate table, independent of the guard's mapping, and checks that
  the workflow's `core_ref` pins in both jobs match the guard's candidate
  constants.
- Local validation before the floor change (PHP 8.5, sqlite scan): the
  `adoption-029-current` lane (core 0.29.0 candidate, AI 1.6.0, Laravel 13.46.0)
  passed the guard self-test, `verify`, the 47-test suite, `composer analyse` and
  `composer lint`; the `adoption-029-minimum` lane (AI 1.0.0, Laravel 13.44.1)
  passed the guard self-test, `verify` and the 47-test suite. The real-pgvector
  lanes are proven by CI only. Final-head hosted runs and independent review
  remain required before merge.

## v0.5.0 core 0.30 addendum

Companion v0.5.0 admits core `^0.30` alongside `^0.27`, `^0.28` and `^0.29`. There is no
production runtime, migration, configuration or public signature change. Core 0.30
requires `laravel/ai ^1.3.0`; this package's own `^1.0` range is unchanged.

- The two `published-0.30` lanes install the published core v0.30.0
  (`5016a82c6f86f6c3df8f0401114b952e5d2d721a`) from Packagist, with no injected package
  metadata. Each runs on PHP 8.4/8.5 scan (four) and PHP 8.4 real PostgreSQL 17/pgvector
  (two), for twenty-four lanes overall.
- The dependency guard self-test covers eight positive lane models and 570 negative
  controls, including ones that reject core v0.29, `laravel/ai` 1.2.3 and Laravel 13.45.0
  on the 0.30 lanes.
- Local validation (PHP 8.5, sqlite scan): `published-0.30-minimum` (AI 1.3.0, Laravel
  13.46.0) and `published-0.30-current` (AI 1.7.0, Laravel 13.49.0) passed `verify` and
  the 47-test suite; the current lane also passed `composer analyse` and `composer lint`.
  The real-pgvector lanes run in CI only.

## Minimum AI pin after v0.5.0

By default, Composer no longer resolves to `laravel/ai` 0.11.2 and earlier, or 1.0.0 through
1.2.3, because of security advisories.
The three `adoption` minimum lanes moved from AI 1.0.0 to 1.3.0, the lowest 1.x release it
still resolves to. The package's own `^1.0` range is unchanged. The results above are the earlier
runs and were not repeated.

On PHP 8.5 (sqlite scan) the core 0.27, 0.28 and 0.29 minimum lanes passed `verify` and the
47-test suite with AI 1.3.0 and Laravel 13.46.0. The guard self-test covers eight positive
lane models and 574 negative controls. The real-pgvector lanes run in CI only.
