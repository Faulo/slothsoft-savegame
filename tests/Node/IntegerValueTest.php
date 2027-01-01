<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * IntegerValueTest
 *
 * @see IntegerValue
 *
 * @internal
 *
 * @todo auto-generated
 */
final class IntegerValueTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(IntegerValue::class), 'Failed to load class ' . IntegerValue::class . '.');
    }
}