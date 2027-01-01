<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Script;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ScriptTest
 *
 * @see Script
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ScriptTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Script::class), 'Failed to load class ' . Script::class . '.');
    }
}