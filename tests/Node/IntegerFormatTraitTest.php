<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * IntegerFormatTraitTest
 *
 * @see IntegerFormatTrait
 *
 * @internal
 *
 * @todo auto-generated
 */
final class IntegerFormatTraitTest extends TestCase {
    
    #[Test]
    public function testTraitExists(): void {
        $this->assertTrue(trait_exists(IntegerFormatTrait::class), 'Failed to load trait ' . IntegerFormatTrait::class . '.');
    }
}