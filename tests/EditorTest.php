<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EditorTest
 *
 * @see Editor
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EditorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Editor::class), 'Failed to load class ' . Editor::class . '.');
    }
}