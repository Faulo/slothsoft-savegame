<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DatasetCacheTest
 *
 * @see DatasetCache
 *
 * @internal
 *
 * @todo auto-generated
 */
final class DatasetCacheTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DatasetCache::class), 'Failed to load class ' . DatasetCache::class . '.');
    }
}