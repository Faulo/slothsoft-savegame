<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EventStepInstructionTest
 *
 * @see EventStepInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EventStepInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EventStepInstruction::class), 'Failed to load class ' . EventStepInstruction::class . '.');
    }
}