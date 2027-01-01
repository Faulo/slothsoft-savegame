<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node\ArchiveParser;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ArchiveBuilderInterfaceTest
 *
 * @see ArchiveBuilderInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ArchiveBuilderInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ArchiveBuilderInterface::class), 'Failed to load interface ' . ArchiveBuilderInterface::class . '.');
    }
}