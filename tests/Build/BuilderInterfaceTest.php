<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * BuilderInterfaceTest
 *
 * @see BuilderInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class BuilderInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(BuilderInterface::class), 'Failed to load interface ' . BuilderInterface::class . '.');
    }
}