<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NodeFactoryTest
 *
 * @see NodeFactory
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NodeFactoryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NodeFactory::class), 'Failed to load class ' . NodeFactory::class . '.');
    }
}