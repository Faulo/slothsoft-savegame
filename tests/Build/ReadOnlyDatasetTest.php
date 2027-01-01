<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Core\Calendar\DateTimeFormatter;
use Slothsoft\Core\FileSystem;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Savegame\Editor;
use Slothsoft\Savegame\EditorConfig;
use Slothsoft\Savegame\Node\ArchiveParser\ArchiveExtractorInterface;
use Slothsoft\Savegame\Node\ArchiveParser\CopyArchiveExtractor;
use SplFileInfo;

#[RunTestsInSeparateProcesses]
final class ReadOnlyDatasetTest extends TestCase {
    private string $directory;
    
    private string $infoset;
    
    private DatasetFixtureExtractor $extractor;
    
    protected function setUp(): void {
        $this->directory = temp_dir('savegame-dataset-test');
        $this->infoset = $this->directory . '/infoset.xml';
        $this->extractor = new DatasetFixtureExtractor();
        ServerEnvironment::setCacheDirectory($this->directory . '/cache');
        mkdir($this->directory . '/base');
        mkdir($this->directory . '/user');
        file_put_contents($this->directory . '/base/game.bin', "\x2a");
        file_put_contents($this->directory . '/field.xml', '<integer xmlns="http://schema.slothsoft.net/savegame/editor" name="counter" position="0"/>');
        $this->writeInfoset('game.bin');
    }
    
    protected function tearDown(): void {
        FileSystem::removeDir($this->directory);
    }
    
    public function testIdenticalBytesReuseFragmentsAndRenderCurrentMetadata(): void {
        $one = $this->directory . '/base/game.bin';
        $two = $this->directory . '/different-name.bin';
        copy($one, $two);
        touch($one, 1600000000);
        touch($two, 1700000000);
        $cold = $this->fromFile($one, 'first');
        self::assertSame(0, $this->extractor->calls);
        $first = $this->xml($cold);
        self::assertSame(1, $this->extractor->calls);
        self::assertStringContainsString('value="42"', $first);
        
        FileSystem::removeDir($this->directory . '/cache/slothsoft/savegame/dataset-archives-v2');
        $this->extractor->fail = true;
        $warm = $this->fromFile($two, 'second');
        self::assertSame($cold->getFingerprint(), $warm->getFingerprint());
        $second = $this->xml($warm);
        self::assertSame(str_replace(['save-id="first"', date(DateTimeFormatter::FORMAT_DATETIME, 1600000000)],
            ['save-id="second"', date(DateTimeFormatter::FORMAT_DATETIME, 1700000000)], $first), $second);
    }
    
    public function testWholeArchiveAndFileExportsMatchEditorAndPreserveValueOrder(): void {
        $this->writeInfoset('game.bin', 'second.bin');
        file_put_contents($this->directory . '/base/second.bin', "\x2b");
        foreach ([[null, null], ['second.bin', null], ['second.bin', '1']] as [$archive, $file]) {
            $dataset = ReadOnlyDataset::fromRepository($this->config(), $archive, $file, ['position']);
            self::assertNotNull($dataset);
            $editor = new Editor($this->config());
            $root = match (true) {
                $archive === null => $editor->loadSavegame(true, true),
                $file === null => $editor->loadArchive($archive, true),
                default => $editor->loadFile($archive, $file)
            };
            $builder = new XmlBuilder($root);
            $builder->registerAttributeBlacklist(['position']);
            $builder->setCacheDirectory($this->directory . '/legacy');
            self::assertSame($this->xml($builder), $this->xml($dataset));
        }
        $whole = ReadOnlyDataset::fromRepository($this->config());
        self::assertNotNull($whole);
        self::assertMatchesRegularExpression('/value-id="1"[^>]+value="42".*value-id="2"[^>]+value="43"/s', $this->xml($whole));
    }
    
    public function testCacheIdentityIncludesArchiveBytesInfosetDependenciesAndOutputOptions(): void {
        $source = $this->directory . '/base/game.bin';
        $first = $this->fromFile($source, excluded: ['position', 'bit']);
        self::assertSame($first->getFingerprint(), $this->fromFile($source, excluded: ['bit', 'position'])->getFingerprint());
        self::assertStringContainsString('value="42"', $this->xml($first));
        $mtime = filemtime($source);
        self::assertIsInt($mtime);
        file_put_contents($source, "\x2b");
        touch($source, $mtime);
        $changed = $this->fromFile($source, excluded: ['position', 'bit']);
        self::assertNotSame($first->getFingerprint(), $changed->getFingerprint());
        self::assertStringContainsString('value="43"', $this->xml($changed));
        file_put_contents($this->directory . '/field.xml', '<integer xmlns="http://schema.slothsoft.net/savegame/editor" name="changed" position="0"/>');
        $withInclude = $this->fromFile($source, excluded: ['position', 'bit']);
        self::assertNotSame($changed->getFingerprint(), $withInclude->getFingerprint());
        self::assertStringContainsString('name="changed"', $this->xml($withInclude));
        $withOptions = $this->fromFile($source, excluded: ['name']);
        self::assertNotSame($withInclude->getFingerprint(), $withOptions->getFingerprint());
        self::assertStringNotContainsString('name="changed"', $this->xml($withOptions));
    }
    
    public function testPrivateOverridesStayInTheEditorAndFailedExtractionCanRetry(): void {
        $source = $this->directory . '/base/game.bin';
        $this->extractor->fail = true;
        try {
            $this->xml($this->fromFile($source));
            self::fail('Expected extraction to fail.');
        } catch (RuntimeException $error) {
            self::assertStringContainsString('Cannot extract dataset archive', $error->getMessage());
        }
        self::assertSame([], glob($this->directory . '/cache/slothsoft/savegame/datasets-v2/*/0.xml'));
        $this->extractor->fail = false;
        self::assertStringContainsString('value="42"', $this->xml($this->fromFile($source)));
        
        file_put_contents($this->directory . '/user/game.bin', "\x63");
        self::assertNull(ReadOnlyDataset::fromRepository($this->config()));
        $editor = new Editor($this->config());
        self::assertSame(99, $editor->loadSavegame(true, true)->getValueMap()[1]->getValue());
    }
    
    public function testConcurrentReadersReceiveOneCompleteSnapshot(): void {
        $worker = <<<'PHP'
require $argv[1];
$directory = $argv[2];
touch("$directory/started-$argv[3]");
Slothsoft\Savegame\Build\DatasetCache::publishDirectory("$directory/snapshot", static function (string $temporary) use ($directory): void {
    file_put_contents("$directory/builds", "1\n", FILE_APPEND | LOCK_EX);
    file_put_contents("$temporary/0.xml", '<file>');
    touch("$directory/writing");
    $deadline = microtime(true) + 10;
    while (! is_file("$directory/release")) {
        if (microtime(true) > $deadline) {
            throw new RuntimeException('Timed out waiting to finish the snapshot.');
        }
        usleep(10000);
    }
    file_put_contents("$temporary/0.xml", '</file>', FILE_APPEND);
});
echo file_get_contents("$directory/snapshot/0.xml");
PHP;
        $workers = [];
        try {
            foreach (['first', 'second'] as $name) {
                $command = [PHP_BINARY, '-r', $worker, dirname(__DIR__, 2) . '/vendor/autoload.php', $this->directory, $name];
                $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
                self::assertIsResource($process);
                $workers[$name] = [$process, $pipes];
                $this->waitForFile($this->directory . ($name === 'first'
                        ? '/writing'
                        : '/started-second'));
            }
            self::assertDirectoryDoesNotExist($this->directory . '/snapshot');
            touch($this->directory . '/release');
            foreach ($workers as $name => [$process, $pipes]) {
                $output = stream_get_contents($pipes[1]);
                $errors = stream_get_contents($pipes[2]);
                fclose($pipes[1]);
                fclose($pipes[2]);
                $exit = proc_close($process);
                unset($workers[$name]);
                self::assertSame('', $errors);
                self::assertSame(0, $exit);
                self::assertSame('<file></file>', $output);
            }
            self::assertSame("1\n", file_get_contents($this->directory . '/builds'));
        } finally {
            touch($this->directory . '/release');
            foreach ($workers as [$process, $pipes]) {
                fclose($pipes[1]);
                fclose($pipes[2]);
                proc_close($process);
            }
        }
    }
    
    private function waitForFile(string $path): void {
        $deadline = microtime(true) + 5;
        do {
            clearstatcache(true, $path);
            if (is_file($path)) {
                return;
            }
            usleep(10000);
        } while (microtime(true) < $deadline);
        self::fail("Worker did not create $path.");
    }
    
    private function writeInfoset(string ...$paths): void {
        $archives = array_map(static fn(string $path): string => '<archive path="' . $path . '" type="Raw"><file file-name="1"><xi:include href="field.xml"/></file></archive>', $paths);
        file_put_contents($this->infoset, '<savegame xmlns="http://schema.slothsoft.net/savegame/editor" xmlns:xi="http://www.w3.org/2001/XInclude" version="0.4">' . implode('', $archives) . '</savegame>');
    }
    
    private function config(): EditorConfig {
        return new EditorConfig(new SplFileInfo($this->directory . '/base'), new SplFileInfo($this->directory . '/user'), new SplFileInfo($this->directory . '/cache'),
            new SplFileInfo($this->infoset), ['Raw' => $this->extractor], []);
    }
    
    /** @param list<string> $excluded */
    private function fromFile(string $path, string $saveId = '', array $excluded = []): ReadOnlyDataset {
        return ReadOnlyDataset::fromFile(new SplFileInfo($this->infoset), 'game.bin', new SplFileInfo($path), 'Raw', $this->extractor, $saveId, excludedAttributes: $excluded);
    }
    
    private function xml(ChunkWriterInterface $writer): string {
        return implode('', iterator_to_array($writer->toChunks(), false));
    }
}

final class DatasetFixtureExtractor implements ArchiveExtractorInterface {
    public int $calls = 0;
    
    public bool $fail = false;
    
    public function extractArchive(SplFileInfo $archivePath, SplFileInfo $targetDirectory): bool {
        $this->calls++;
        if ($this->fail) {
            file_put_contents($targetDirectory . '/1', 'incomplete');
            return false;
        }
        return (new CopyArchiveExtractor())->extractArchive($archivePath, $targetDirectory);
    }
}
