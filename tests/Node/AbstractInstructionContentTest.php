<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractInstructionContentTest
 *
 * @see AbstractInstructionContent
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractInstructionContentTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractInstructionContent::class), 'Failed to load class ' . AbstractInstructionContent::class . '.');
    }
}