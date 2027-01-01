<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use OverflowException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\FarahTesting\TestUtils;
use Slothsoft\Savegame\Editor;
use Slothsoft\Savegame\EditorConfig;
use Slothsoft\Savegame\Node\ArchiveParser\TestArchiveExtractor;

/**
 * FileContainerTest
 *
 * @see FileContainer
 */
final class FileContainerTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileContainer::class), "Failed to load class 'Slothsoft\Savegame\Node\FileContainer'!");
    }
    
    public function testEvaluateHexadecimalIntegerLimits(): void {
        $file = new FileContainer();
        self::assertSame(0, $file->evaluate('0x0000'));
        self::assertSame(PHP_INT_MAX, $file->evaluate('0x' . dechex(PHP_INT_MAX)));
        self::assertSame(PHP_INT_MIN, $file->evaluate('-0x00' . strtoupper(dechex(PHP_INT_MIN))));
    }
    
    #[DataProvider('overflowingExpressionProvider')]
    #[RunInSeparateProcess]
    public function testEvaluateRejectsOverflow(string $expression): void {
        $file = new FileContainer();
        $this->expectException(OverflowException::class);
        $file->evaluate($expression);
    }
    
    /**
     * @return iterable<string, array{string}>
     */
    public static function overflowingExpressionProvider(): iterable {
        yield 'positive hex outside the range' => ['0x' . dechex(PHP_INT_MIN)];
        yield 'negative hex outside the range' => ['-0x' . dechex(PHP_INT_MIN | 1)];
        yield 'more digits than an integer' => ['0x1' . dechex(PHP_INT_MIN)];
        yield 'negated minimum integer' => ['-(PHP_INT_MIN)'];
    }
    
    #[DataProvider('ownerArchiveProvider')]
    #[RunInSeparateProcess]
    public function testGetOwnerArchive(string $fileStructure): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
        $document = (new DOMHelper())->parseDocument(
            '<savegame xmlns="http://schema.slothsoft.net/savegame/editor" version="0.4">'
            . '<archive path="archive.txt" type="test">' . $fileStructure . '</archive></savegame>'
        );
        $config = new EditorConfig(
            FileInfoFactory::createFromPath('test-files'),
            FileInfoFactory::createFromPath(ServerEnvironment::getDataDirectory()),
            FileInfoFactory::createFromPath(ServerEnvironment::getCacheDirectory()),
            FileInfoFactory::createFromDocument($document),
            ['test' => new TestArchiveExtractor()],
            []
        );
        $archive = (new Editor($config))->loadArchive('archive.txt', true);
        
        $files = [];
        /** @var FileContainer $file */
        foreach ($archive->getFileNodes() as $file) {
            $this->assertSame($archive, $file->getOwnerArchive());
            $files[] = $file->getFileName();
        }
        $this->assertSame(['001'], $files);
    }
    
    /**
     * @return array<string, array{string}>
     */
    public static function ownerArchiveProvider(): array {
        return [
            'direct file' => ['<file file-name="001"/>'],
            'for-each-file' => ['<for-each-file list="001"/>']
        ];
    }
}
