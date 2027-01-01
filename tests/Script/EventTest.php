<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Script;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EventTest
 *
 * @see Event
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EventTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Event::class), 'Failed to load class ' . Event::class . '.');
    }
}