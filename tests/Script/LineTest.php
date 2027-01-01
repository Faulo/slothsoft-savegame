<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Script;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LineTest
 *
 * @see Line
 *
 * @internal
 *
 * @todo auto-generated
 */
final class LineTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Line::class), 'Failed to load class ' . Line::class . '.');
    }
}