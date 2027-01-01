<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SavegameNodeTest
 *
 * @see SavegameNode
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SavegameNodeTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SavegameNode::class), 'Failed to load class ' . SavegameNode::class . '.');
    }
}