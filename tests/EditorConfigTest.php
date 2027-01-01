<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EditorConfigTest
 *
 * @see EditorConfig
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EditorConfigTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EditorConfig::class), 'Failed to load class ' . EditorConfig::class . '.');
    }
}