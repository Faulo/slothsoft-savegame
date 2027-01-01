<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StringDictionaryInstructionTest
 *
 * @see StringDictionaryInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class StringDictionaryInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StringDictionaryInstruction::class), 'Failed to load class ' . StringDictionaryInstruction::class . '.');
    }
}