<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Script;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ParserTest
 *
 * @see Parser
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ParserTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Parser::class), 'Failed to load class ' . Parser::class . '.');
    }
}