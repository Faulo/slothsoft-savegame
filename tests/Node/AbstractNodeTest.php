<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AbstractNodeTest
 *
 * @see AbstractNode
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AbstractNodeTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractNode::class), 'Failed to load class ' . AbstractNode::class . '.');
    }
}