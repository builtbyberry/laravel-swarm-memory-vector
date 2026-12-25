# Upgrading

## 0.4.0 to 0.5.0

Version 0.5.0 admits `builtbyberry/laravel-swarm:^0.30` alongside the existing
`^0.27`, `^0.28` and `^0.29`. Core 0.30 requires `laravel/ai` 1.3.0 or later and
Laravel 13.46.0 or later, and has a migration: follow core's "Upgrading to
v0.30.0" section, including its order of the upgrade. Update core and this
package in the same `composer update`. There is no migration, configuration key,
or public reader-signature change in this package.

## 0.3.0 to 0.4.0

Version 0.4.0 admits `builtbyberry/laravel-swarm:^0.29` alongside the existing
`^0.27` and `^0.28`, on the same `laravel/ai:^1.0` line. This is additive: there
is no dependency break, migration, configuration key, or public reader-signature
change in this package. Core 0.29 requires Laravel 13.46.0 or newer and ships its
own migrations; follow core's own upgrade guide for application changes. No
action is required to stay on core 0.27 or 0.28.

## 0.2.0 to 0.3.0

Version 0.3.0 admits `builtbyberry/laravel-swarm:^0.28` alongside the existing
`^0.27`, on the same `laravel/ai:^1.0` line. This is additive: there is no
dependency break, migration, configuration key, or public reader-signature
change. Core 0.28 adds native Laravel AI feature access through Swarm workflows;
follow core's own upgrade guide for application changes. No action is required to
stay on core 0.27.

## 0.1.x to 0.2.0

Version 0.2.0 requires `builtbyberry/laravel-swarm:^0.27` and `laravel/ai:^1.0`.
It no longer supports core 0.20–0.26 or AI 0.x. Upgrade the application's core
and native AI dependencies together, following core's upgrade guide, before
selecting this companion. Applications retaining older dependencies should
remain on a compatible 0.1.x companion release.

The companion's PHP 8.4+ and Laravel 13 requirements remain. Its public
`Embedder` stays text-only, and `VectorMemoryReader::search(MemoryScope $scope,
string $query, int $limit = 5): string` is unchanged. Existing memory and vector
rows are preserved; this release adds no migration or configuration key.
Retain the configured provider/model and dimensions when upgrading: the
PostgreSQL `vector(N)` column retains its existing width. Changing providers or
vector width needs its own application migration/re-embedding plan.

AWS SDK and Laravel MCP remain optional. HTTP-backed OpenAI/Voyage embeddings
work without them. Native AI 1.0 metadata conflicts with AWS SDK below 3.369.1
and MCP below 1.0; these are native compatibility floors, not advice to install
an old SDK version. Choose a security-patched supported SDK when using Bedrock.
Selecting Bedrock without its SDK returns installation guidance. This release's
wire fixtures do not certify AWS SDK transport or add native MCP behavior.

The old compatibility lanes are intentionally removed because their core
constraints cannot solve with AI 1.x. Six CI lanes retain minimum/current AI1,
PHP 8.4/8.5 scan, and PHP 8.4 real pgvector coverage. Temporary pinned core 0.27
candidate metadata is only used by test fixtures. Do not copy it into application
Composer configuration; published installation is verified separately after
release. See [the evidence and limits](docs/ai-1-compatibility-evidence.md).
