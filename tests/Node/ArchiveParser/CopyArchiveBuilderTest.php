<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node\ArchiveParser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CopyArchiveBuilderTest
 *
 * @see CopyArchiveBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CopyArchiveBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CopyArchiveBuilder::class), 'Failed to load class ' . CopyArchiveBuilder::class . '.');
    }
}