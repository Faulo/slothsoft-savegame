<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * BinaryValueTest
 *
 * @see BinaryValue
 *
 * @internal
 *
 * @todo auto-generated
 */
final class BinaryValueTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(BinaryValue::class), 'Failed to load class ' . BinaryValue::class . '.');
    }
}