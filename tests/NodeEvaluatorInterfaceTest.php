<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NodeEvaluatorInterfaceTest
 *
 * @see NodeEvaluatorInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NodeEvaluatorInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(NodeEvaluatorInterface::class), 'Failed to load interface ' . NodeEvaluatorInterface::class . '.');
    }
}