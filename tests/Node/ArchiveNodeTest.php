<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use DomainException;
use Ds\Set;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Savegame\Editor;
use Slothsoft\Savegame\Node\ArchiveParser\ArchiveExtractorInterface;
use SplFileInfo;

/**
 * ArchiveNodeTest
 *
 * @see ArchiveNode
 */
class ArchiveNodeTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ArchiveNode::class), "Failed to load class 'Slothsoft\Savegame\Node\ArchiveNode'!");
    }
    
    private string $extractedFileName = 'test-file';
    
    private string $extractedFileContents = 'test-file-content';
    
    private ArchiveNode $sut;
    
    private function init(string $contents = ''): void {
        $archiveFile = FileInfoFactory::createFromString($contents);
        
        $extractor = $this->createStub(ArchiveExtractorInterface::class);
        $extractor->method('extractArchive')->willReturnCallback(function (SplFileInfo $archivePath, SplFileInfo $targetDirectory): bool {
            $target = (string) $targetDirectory;
            if (is_dir($target) or mkdir($target, 0777, true)) {
                file_put_contents($target . DIRECTORY_SEPARATOR . $this->extractedFileName, $this->extractedFileContents);
            }
            return true;
        });
        
        $editor = $this->createMock(Editor::class);
        $editor->expects(self::once())
            ->method('findGameFile')
            ->with('test-path')
            ->willReturn($archiveFile);
        
        $editor->expects(self::atMost(1))
            ->method('getArchiveExtractor')
            ->with('test-type')
            ->willReturn($extractor);
        
        $savegame = $this->createStub(SavegameNode::class);
        $savegame->method('getOwnerEditor')->willReturn($editor);
        
        $archive = LeanElement::createOneFromArray(NodeFactory::TAG_ARCHIVE, [
            'path' => 'test-path',
            'type' => 'test-type'
        ]);
        
        $this->sut = new ArchiveNode();
        $this->sut->init($archive, $savegame);
    }
    
    public function testGetFileNames(): void {
        $this->init();
        
        $this->sut->load();
        
        $actual = $this->sut->getFileNames();
        
        $this->assertThat($actual, new IsEqual(new Set([
            $this->extractedFileName
        ])));
    }
    
    public function testGetFileNamesIntegers(): void {
        $this->extractedFileName = '100';
        
        $this->init('integers');
        
        $this->sut->load();
        
        $actual = $this->sut->getFileNames();
        
        $this->assertThat($actual, new IsEqual(new Set([
            $this->extractedFileName
        ])));
    }
    
    public function testGetFileByNameMissing(): void {
        $this->init();
        
        $this->sut->load();
        
        $this->expectException(DomainException::class);
        
        $this->sut->getFileByName('missing');
    }
    
    public function testGetFileByName(): void {
        $this->init();
        
        $this->sut->load();
        
        $actual = $this->sut->getFileByName($this->extractedFileName);
        
        $this->assertFileExists((string) $actual);
        $this->assertEquals($this->extractedFileContents, file_get_contents((string) $actual));
    }
}
