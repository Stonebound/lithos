<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Models\Release;
use App\Services\ModLoaderDetector;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ModLoaderDetectorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_detects_modloader_from_ftb_manifest(): void
    {
        Storage::disk('local')->put('pack/.manifest.json', json_encode([
            'id' => 128,
            'name' => 'FTB OceanBlock 2',
            'modPackTargets' => [
                'modLoader' => [
                    'name' => 'neoforge',
                    'version' => '21.1.216',
                ],
                'mcVersion' => '1.21.1',
            ],
        ], JSON_THROW_ON_ERROR));

        $result = (new ModLoaderDetector)->detectInDirectory('pack');

        $this->assertSame(['name' => 'NeoForge', 'version' => '21.1.216'], $result);
    }

    public function test_detects_modloader_from_ftb_targets_manifest(): void
    {
        Storage::disk('local')->put('pack/.manifest.json', json_encode([
            'targets' => [
                ['type' => 'game', 'name' => 'minecraft', 'version' => '1.20.1'],
                ['type' => 'modloader', 'name' => 'forge', 'version' => '47.2.20'],
            ],
        ], JSON_THROW_ON_ERROR));

        $result = (new ModLoaderDetector)->detectInDirectory('pack');

        $this->assertSame(['name' => 'Forge', 'version' => '47.2.20'], $result);
    }

    public function test_detects_primary_modloader_from_curseforge_manifest(): void
    {
        Storage::disk('local')->put('pack/manifest.json', json_encode([
            'minecraft' => [
                'version' => '1.21.1',
                'modLoaders' => [
                    ['id' => 'forge-52.0.1', 'primary' => false],
                    ['id' => 'neoforge-21.1.211', 'primary' => true],
                ],
            ],
        ], JSON_THROW_ON_ERROR));

        $result = (new ModLoaderDetector)->detectInDirectory('pack');

        $this->assertSame(['name' => 'NeoForge', 'version' => '21.1.211'], $result);
    }

    public function test_detects_modloader_from_modrinth_index(): void
    {
        Storage::disk('local')->put('pack/modrinth.index.json', json_encode([
            'dependencies' => [
                'minecraft' => '1.21.1',
                'fabric-loader' => '0.16.9',
            ],
        ], JSON_THROW_ON_ERROR));

        $result = (new ModLoaderDetector)->detectInDirectory('pack');

        $this->assertSame(['name' => 'Fabric', 'version' => '0.16.9'], $result);
    }

    public function test_prefers_extracted_path_and_falls_back_to_prepared_path(): void
    {
        $detector = new ModLoaderDetector;

        Storage::disk('local')->put('modpacks/1/new/.manifest.json', json_encode([
            'modPackTargets' => [
                'modLoader' => [
                    'name' => 'neoforge',
                    'version' => '21.1.216',
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        Storage::disk('local')->put('modpacks/1/prepared/mods/example.jar', 'jar');

        $releaseWithExtracted = new Release([
            'extracted_path' => 'modpacks/1/new',
            'prepared_path' => 'modpacks/1/prepared',
        ]);
        $this->assertSame(['name' => 'NeoForge', 'version' => '21.1.216'], $detector->detectForRelease($releaseWithExtracted));

        Storage::disk('local')->put('modpacks/2/prepared/manifest.json', json_encode([
            'minecraft' => [
                'modLoaders' => [
                    ['id' => 'neoforge-21.1.211', 'primary' => true],
                ],
            ],
        ], JSON_THROW_ON_ERROR));
        $releasePreparedOnly = new Release([
            'extracted_path' => null,
            'prepared_path' => 'modpacks/2/prepared',
        ]);
        $this->assertSame(['name' => 'NeoForge', 'version' => '21.1.211'], $detector->detectForRelease($releasePreparedOnly));
    }

    public function test_returns_null_when_manifests_are_missing_or_malformed(): void
    {
        Storage::disk('local')->put('pack/.manifest.json', '{invalid json');
        Storage::disk('local')->put('pack/mods/example.jar', 'jar');

        $result = (new ModLoaderDetector)->detectInDirectory('pack');

        $this->assertNull($result);
    }
}
