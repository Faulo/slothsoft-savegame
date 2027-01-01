<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node\ArchiveParser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CopyArchiveExtractorTest
 *
 * @see CopyArchiveExtractor
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CopyArchiveExtractorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CopyArchiveExtractor::class), 'Failed to load class ' . CopyArchiveExtractor::class . '.');
    }
}