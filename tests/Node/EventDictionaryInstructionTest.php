<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EventDictionaryInstructionTest
 *
 * @see EventDictionaryInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EventDictionaryInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EventDictionaryInstruction::class), 'Failed to load class ' . EventDictionaryInstruction::class . '.');
    }
}