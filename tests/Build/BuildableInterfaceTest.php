<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * BuildableInterfaceTest
 *
 * @see BuildableInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class BuildableInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(BuildableInterface::class), 'Failed to load interface ' . BuildableInterface::class . '.');
    }
}