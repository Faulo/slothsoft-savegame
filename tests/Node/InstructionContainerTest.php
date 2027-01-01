<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * InstructionContainerTest
 *
 * @see InstructionContainer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class InstructionContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(InstructionContainer::class), 'Failed to load class ' . InstructionContainer::class . '.');
    }
}