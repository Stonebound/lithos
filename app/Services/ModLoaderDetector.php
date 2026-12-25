<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Release;
use App\Utils\ValueNormalizer;
use Illuminate\Support\Facades\Storage;

class ModLoaderDetector
{
    /**
     * Detect the modloader name and version for a release.
     *
     * @return array{name: string, version: string}|null
     */
    public function detectForRelease(Release $release): ?array
    {
        $candidates = [];

        if (is_string($release->extracted_path) && $release->extracted_path !== '') {
            $candidates[] = $release->extracted_path;
        }

        if (is_string($release->prepared_path) && $release->prepared_path !== '' && ! in_array($release->prepared_path, $candidates, true)) {
            $candidates[] = $release->prepared_path;
        }

        foreach ($candidates as $directory) {
            $detected = $this->detectInDirectory($directory);
            if ($detected !== null) {
                return $detected;
            }
        }

        return null;
    }

    /**
     * Detect the modloader name and version from an FTB, CurseForge, or Modrinth manifest.
     *
     * @return array{name: string, version: string}|null
     */
    public function detectInDirectory(string $directory): ?array
    {
        $dir = trim($directory, '/');
        if ($dir === '') {
            return null;
        }

        return $this->detectFromFtbManifest($dir)
            ?? $this->detectFromCurseForgeManifest($dir)
            ?? $this->detectFromModrinthIndex($dir);
    }

    /**
     * @return array{name: string, version: string}|null
     */
    private function detectFromFtbManifest(string $dir): ?array
    {
        $data = $this->readJson($dir.'/.manifest.json');
        if ($data === null) {
            return null;
        }

        $targets = $data['modPackTargets'] ?? null;
        if (is_array($targets) && isset($targets['modLoader']) && is_array($targets['modLoader'])) {
            $result = $this->buildResult(
                ValueNormalizer::nullableString($targets['modLoader']['name'] ?? null, trim: true),
                ValueNormalizer::nullableString($targets['modLoader']['version'] ?? null, trim: true),
            );
            if ($result !== null) {
                return $result;
            }
        }

        $targetList = $data['targets'] ?? null;
        if (is_array($targetList)) {
            foreach ($targetList as $target) {
                if (! is_array($target)) {
                    continue;
                }

                if (strtolower(ValueNormalizer::nullableString($target['type'] ?? null, trim: true) ?? '') !== 'modloader') {
                    continue;
                }

                $result = $this->buildResult(
                    ValueNormalizer::nullableString($target['name'] ?? null, trim: true),
                    ValueNormalizer::nullableString($target['version'] ?? null, trim: true),
                );
                if ($result !== null) {
                    return $result;
                }
            }
        }

        return null;
    }

    /**
     * @return array{name: string, version: string}|null
     */
    private function detectFromCurseForgeManifest(string $dir): ?array
    {
        $data = $this->readJson($dir.'/manifest.json');
        if ($data === null) {
            return null;
        }

        $minecraft = $data['minecraft'] ?? null;
        if (! is_array($minecraft) || ! isset($minecraft['modLoaders']) || ! is_array($minecraft['modLoaders'])) {
            return null;
        }

        $primaryId = null;
        $fallbackId = null;

        foreach ($minecraft['modLoaders'] as $loader) {
            if (! is_array($loader)) {
                continue;
            }

            $id = ValueNormalizer::nullableString($loader['id'] ?? null, trim: true);
            if ($id === null) {
                continue;
            }

            if (($loader['primary'] ?? false) === true) {
                $primaryId = $id;
                break;
            }

            $fallbackId ??= $id;
        }

        $selectedId = $primaryId ?? $fallbackId;
        if ($selectedId === null) {
            return null;
        }

        if (preg_match('/^([a-zA-Z0-9_]+)-(.+)$/', $selectedId, $matches) === 1) {
            return $this->buildResult($matches[1], $matches[2]);
        }

        return null;
    }

    /**
     * @return array{name: string, version: string}|null
     */
    private function detectFromModrinthIndex(string $dir): ?array
    {
        $data = $this->readJson($dir.'/modrinth.index.json');
        if ($data === null) {
            return null;
        }

        $dependencies = $data['dependencies'] ?? null;
        if (! is_array($dependencies)) {
            return null;
        }

        foreach (['neoforge', 'forge', 'fabric-loader', 'quilt-loader'] as $key) {
            $version = ValueNormalizer::nullableString($dependencies[$key] ?? null, trim: true);
            if ($version !== null) {
                return $this->buildResult($key, $version);
            }
        }

        return null;
    }

    /**
     * @return array{name: string, version: string}|null
     */
    private function buildResult(?string $name, ?string $version): ?array
    {
        if ($name === null || $version === null) {
            return null;
        }

        $trimmedName = trim($name);
        $trimmedVersion = trim($version);

        if ($trimmedName === '' || $trimmedVersion === '') {
            return null;
        }

        return [
            'name' => $this->normalizeLoaderName($trimmedName),
            'version' => $trimmedVersion,
        ];
    }

    private function normalizeLoaderName(string $name): string
    {
        return match (strtolower($name)) {
            'neoforge' => 'NeoForge',
            'forge' => 'Forge',
            'fabric', 'fabric-loader' => 'Fabric',
            'quilt', 'quilt-loader' => 'Quilt',
            default => ctype_lower($name) ? ucfirst($name) : $name,
        };
    }

    /**
     * @return array<array-key, mixed>|null
     */
    private function readJson(string $path): ?array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        $contents = $disk->get($path);
        if (! is_string($contents) || $contents === '') {
            return null;
        }

        $decoded = json_decode($contents, true);

        return is_array($decoded) ? $decoded : null;
    }
}
