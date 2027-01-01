<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractValueContentTest
 *
 * @see AbstractValueContent
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractValueContentTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractValueContent::class), 'Failed to load class ' . AbstractValueContent::class . '.');
    }
}