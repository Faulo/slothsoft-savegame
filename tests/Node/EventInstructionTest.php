<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EventInstructionTest
 *
 * @see EventInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EventInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EventInstruction::class), 'Failed to load class ' . EventInstruction::class . '.');
    }
}