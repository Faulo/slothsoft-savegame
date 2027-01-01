<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EventScriptValueTest
 *
 * @see EventScriptValue
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EventScriptValueTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EventScriptValue::class), 'Failed to load class ' . EventScriptValue::class . '.');
    }
}