<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * UseGlobalInstructionTest
 *
 * @see UseGlobalInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class UseGlobalInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(UseGlobalInstruction::class), 'Failed to load class ' . UseGlobalInstruction::class . '.');
    }
}