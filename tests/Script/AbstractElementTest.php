<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Script;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractElementTest
 *
 * @see AbstractElement
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractElementTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractElement::class), 'Failed to load class ' . AbstractElement::class . '.');
    }
}