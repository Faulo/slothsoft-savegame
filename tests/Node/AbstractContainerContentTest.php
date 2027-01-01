<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractContainerContentTest
 *
 * @see AbstractContainerContent
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractContainerContentTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractContainerContent::class), 'Failed to load class ' . AbstractContainerContent::class . '.');
    }
}