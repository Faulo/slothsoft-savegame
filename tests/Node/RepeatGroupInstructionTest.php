<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RepeatGroupInstructionTest
 *
 * @see RepeatGroupInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class RepeatGroupInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RepeatGroupInstruction::class), 'Failed to load class ' . RepeatGroupInstruction::class . '.');
    }
}