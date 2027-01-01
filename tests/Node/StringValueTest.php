<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StringValueTest
 *
 * @see StringValue
 *
 * @internal
 *
 * @todo auto-generated
 */
final class StringValueTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StringValue::class), 'Failed to load class ' . StringValue::class . '.');
    }
}