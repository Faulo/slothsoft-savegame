<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\FileSystem;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\FarahTesting\TestUtils;
use Slothsoft\Savegame\Editor;
use Slothsoft\Savegame\EditorConfig;
use Slothsoft\Savegame\Node\ArchiveParser\CopyArchiveBuilder;
use Slothsoft\Savegame\Node\ArchiveParser\CopyArchiveExtractor;

/**
 * AbstractContentNodeTest
 *
 * @see AbstractContentNode
 */
final class AbstractContentNodeTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractContentNode::class), "Failed to load class 'Slothsoft\Savegame\Node\AbstractContentNode'!");
    }
    
    #[RunInSeparateProcess]
    public function testImageFileName(): void {
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="DATA-101" type="COPY">
        <for-each-file>
            <image name="image" width="8" height="1" bitplanes="1" size="1" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        $archive = $savegame->getArchiveByPath('DATA-101');
        $archive->load(true);
        $file = $archive->getFileNodeByName('1');
        $image = $file->getImageNodeById(0);
        
        $this->assertSame('1', $image->toFileName());
        $this->assertSame($file->getContent(), $image->toString());
        $this->assertSame([$image], [...$file->getImageNodes()]);
        $this->expectException(InvalidArgumentException::class);
        $file->getImageNodeById(1);
    }
    
    #[RunInSeparateProcess]
    public function testEvaluateValueReference(): void {
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="DATA-101" type="COPY">
        <for-each-file>
            <integer name="counter" size="1" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        $archive = $savegame->getArchiveByPath('DATA-101');
        $archive->load(true);
        $file = $archive->getFileNodeByName('1');
        $file->getValueByName('counter')->setValue(42);
        
        $this->assertSame(43, $file->evaluate('$counter + 1'));
    }
    
    protected function setUp(): void {
        parent::setUp();
        TestUtils::changeWorkingDirectoryToComposerRoot();
    }
    
    private function createSavegame(string $xml): SavegameNode {
        $dataDirectory = FileInfoFactory::createFromPath('test-files');
        
        $file = FileInfoFactory::createFromString($xml);
        
        $cacheDirectory = temp_dir(__CLASS__);
        FileSystem::ensureDirectory($cacheDirectory);
        $cacheDirectory = FileInfoFactory::createFromPath($cacheDirectory);
        
        $extractors = [
            'COPY' => new CopyArchiveExtractor()
        ];
        
        $builders = [
            'COPY' => new CopyArchiveBuilder()
        ];
        
        $config = new EditorConfig($dataDirectory, $cacheDirectory, $cacheDirectory, $file, $extractors, $builders);
        $editor = new Editor($config);
        
        return $editor->getSavegameNode();
    }
    
    #[DataProvider('positionAtStringProvider')]
    public function test_position(string $file, string $search, int $position): void {
        $size = strlen($search);
        
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="$file" type="COPY">
        <for-each-file>
            <string name="search" position="$position" size="$size" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        
        $archive = $savegame->getArchiveByPath($file);
        $archive->load(true);
        
        $file = $archive->getFileNodeByName('1');
        $this->assertThat($file->findStringAtOrAfter($search), new IsEqual($position));
        
        $value = $file->getValueByName('search');
        
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
    }
    
    #[DataProvider('positionAtStringProvider')]
    public function test_positionAtString(string $file, string $search, int $position): void {
        $size = strlen($search);
        
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="$file" type="COPY">
        <for-each-file>
            <string name="search" position-at-string="$search" size="$size" />
            <group position-at-string="$search">
                <group position="16">
                    <string name="negative-1" position="-16" size="$size" />
                    <string name="negative-2" position="-0x10" size="$size" />
                </group>          
            </group>
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        
        $archive = $savegame->getArchiveByPath($file);
        $archive->load(true);
        
        $file = $archive->getFileNodeByName('1');
        $value = $file->getValueByName('search');
        
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
        
        $value = $file->getValueByName('negative-1');
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
        
        $value = $file->getValueByName('negative-2');
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
    }
    
    /**
     * @return iterable<string, array{string, string, int}>
     */
    public static function positionAtStringProvider(): iterable {
        yield 'AM2 Server 105' => [
            'DATA-105',
            'AM2 - Copper server',
            0x478A
        ];
        
        yield 'AM2 Server 101' => [
            'DATA-101',
            'AM2 - Copper server',
            0x4796
        ];
    }
    
    #[DataProvider('positionAtStringProvider')]
    public function test_positionFromSibling_string(string $file, string $search, int $position): void {
        $size = strlen($search);
        
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="$file" type="COPY">
        <for-each-file>
            <string position-at-string="$search" size="$size" />
            <string name="search" position-from="sibling" position="-$size" size="$size" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        
        $archive = $savegame->getArchiveByPath($file);
        $archive->load(true);
        
        $file = $archive->getFileNodeByName('1');
        
        $value = $file->getValueByName("search");
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
    }
    
    #[DataProvider('positionAtStringProvider')]
    public function test_positionFromSibling_dictionary(string $file, string $search, int $position): void {
        $size = strlen($search);
        
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="$file" type="COPY">
        <for-each-file>
            <string-dictionary type="null-delimited" position-at-string="$search" string-count="1" />
            <string name="search" position-from="sibling" position="-$size" size="$size" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        
        $archive = $savegame->getArchiveByPath($file);
        $archive->load(true);
        
        $file = $archive->getFileNodeByName('1');
        
        $value = $file->getValueByName("search");
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
    }
    
    #[DataProvider('positionAtStringProvider')]
    public function test_positionFromSibling_null(string $file, string $search, int $position): void {
        $size = strlen($search);
        
        $xml = <<<EOT
<savegame version="0.4" xmlns="http://schema.slothsoft.net/savegame/editor">
    <archive path="$file" type="COPY">
        <for-each-file>
            <string type="null-delimited" position-at-string="$search" />
            <string name="search" position-from="sibling" position="-$size" size="$size" />
        </for-each-file>
    </archive>
</savegame>
EOT;
        $savegame = $this->createSavegame($xml);
        
        $archive = $savegame->getArchiveByPath($file);
        $archive->load(true);
        
        $file = $archive->getFileNodeByName('1');
        
        $value = $file->getValueByName("search");
        $this->assertThat($value->getContentOffset(), new IsEqual($position));
        $this->assertThat($value->getValue(), new IsEqual($search));
    }
}
