<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * GroupContainerTest
 *
 * @see GroupContainer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class GroupContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(GroupContainer::class), 'Failed to load class ' . GroupContainer::class . '.');
    }
}