<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ImageValueTest
 *
 * @see ImageValue
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ImageValueTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ImageValue::class), 'Failed to load class ' . ImageValue::class . '.');
    }
}