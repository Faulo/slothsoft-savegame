<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node\ArchiveParser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ArchiveExtractorInterfaceTest
 *
 * @see ArchiveExtractorInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ArchiveExtractorInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ArchiveExtractorInterface::class), 'Failed to load interface ' . ArchiveExtractorInterface::class . '.');
    }
}