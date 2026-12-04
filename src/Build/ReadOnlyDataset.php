<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use Composer\InstalledVersions;
use Generator;
use InvalidArgumentException;
use ReflectionClass;
use RuntimeException;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Savegame\Editor;
use Slothsoft\Savegame\EditorConfig;
use Slothsoft\Savegame\Node\ArchiveNode;
use Slothsoft\Savegame\Node\ArchiveParser\ArchiveExtractorInterface;
use Slothsoft\Savegame\Node\SavegameNode;
use SplFileInfo;

/** An XML export of trusted, immutable game data. */
final class ReadOnlyDataset implements ChunkWriterInterface {
    private const FORMAT_VERSION = 1;
    
    /** @var list<array{ArchiveNode, ArchiveExtractorInterface, string, string}> */
    private array $archives = [];
    
    private string $fingerprint;
    
    private XmlBuilder $xml;
    
    /**
     * Open a repository export, returning null when any selected source is a user override.
     *
     * @param list<string> $excludedAttributes
     */
    public static function fromRepository(EditorConfig $config, ?string $archivePath = null, ?string $fileName = null, array $excludedAttributes = []): ?self {
        $editor = new Editor($config);
        $savegame = $editor->getSavegameNode();
        $root = $archivePath === null ? $savegame : $savegame->getArchiveByPath($archivePath);
        $archives = $root instanceof ArchiveNode ? [$root] : array_values([...$savegame->getArchiveNodes()]);
        foreach ($archives as $archive) {
            $path = $archive->getArchivePath();
            if ((string) $archive->toFile() !== $config->sourceDirectory . DIRECTORY_SEPARATOR . $path
                || is_file($config->userDirectory . DIRECTORY_SEPARATOR . $path)) {
                return null;
            }
        }
        return new self($editor, $root, $archives, $fileName, $excludedAttributes);
    }
    
    /**
     * Open a single-archive infoset using a trusted file at any physical path.
     *
     * @param list<string> $excludedAttributes
     */
    public static function fromFile(SplFileInfo $infoset, string $archivePath, SplFileInfo $source, string $archiveType, ArchiveExtractorInterface $extractor, string $saveId = '', ?string $fileName = null, array $excludedAttributes = []): self {
        $directory = new SplFileInfo($source->getPath());
        $config = new EditorConfig($directory, $directory, $directory, $infoset, [$archiveType => $extractor], []);
        $editor = new class($config, $archivePath, $source) extends Editor {
            public function __construct(EditorConfig $config, private readonly string $archivePath, private readonly SplFileInfo $source) {
                parent::__construct($config);
            }
            
            public function findGameFile(string $path): SplFileInfo {
                if ($path !== $this->archivePath) {
                    throw new InvalidArgumentException("No dataset source supplied for archive '$path'.");
                }
                return $this->source;
            }
        };
        $savegame = $editor->getSavegameNode();
        $savegame->setSaveId($saveId);
        $archives = array_values([...$savegame->getArchiveNodes()]);
        if (count($archives) !== 1 || $archives[0]->getArchivePath() !== $archivePath) {
            throw new InvalidArgumentException('A single-file dataset requires exactly one matching archive.');
        }
        $root = $fileName === null ? $savegame : $archives[0];
        return new self($editor, $root, $archives, $fileName, $excludedAttributes);
    }
    
    /**
     * @param list<ArchiveNode> $archives
     * @param list<string> $excludedAttributes
     */
    private function __construct(Editor $editor, private readonly SavegameNode|ArchiveNode $root, array $archives, private readonly ?string $fileName, array $excludedAttributes) {
        if ($fileName !== null && ! $root instanceof ArchiveNode) {
            throw new InvalidArgumentException('A file export requires an archive.');
        }
        $excludedAttributes = array_values(array_unique($excludedAttributes));
        sort($excludedAttributes, SORT_STRING);
        $this->xml = new XmlBuilder($root);
        $this->xml->registerAttributeBlacklist($excludedAttributes);
        $revision = [self::FORMAT_VERSION, InstalledVersions::getReference('slothsoft/savegame'), InstalledVersions::getReference('slothsoft/core')];
        $extractorKeys = [];
        $archiveKeys = [];
        foreach ($archives as $archive) {
            $type = $archive->getArchiveType();
            $extractor = $editor->getArchiveExtractor($type);
            if (! isset($extractorKeys[$type])) {
                $implementation = (new ReflectionClass($extractor))->getFileName();
                $implementationHash = $implementation !== false && is_file($implementation) ? hash_file('sha256', $implementation) : false;
                $extractorKeys[$type] = [$extractor::class, $implementationHash];
            }
            $sourceHash = hash_file('sha256', (string) $archive->toFile());
            if ($sourceHash === false) {
                throw new RuntimeException('Cannot hash dataset archive: ' . $archive->getArchivePath());
            }
            $archiveKey = hash('sha256', serialize([$revision, $archive->getArchivePath(), $sourceHash, $type, $extractorKeys[$type]]));
            $archiveKeys[] = $archiveKey;
            $this->archives[] = [$archive, $extractor, $sourceHash, $archiveKey];
        }
        $this->fingerprint = hash('sha256', serialize([$revision, $editor->getInfosetHash(), $root->getBuildTag(), $fileName, $archiveKeys, $excludedAttributes]));
    }
    
    /** Return the content identity for derived outputs that do not depend on request metadata. */
    public function getFingerprint(): string {
        return $this->fingerprint;
    }
    
    /**
     * Stream cached XML with this request's save ID and archive timestamps.
     *
     * @return Generator<int, string>
     */
    public function toChunks(): Generator {
        $cache = ServerEnvironment::getCacheDirectory() . '/slothsoft/savegame';
        $snapshot = $cache . '/datasets-v2/' . $this->fingerprint;
        DatasetCache::publishDirectory($snapshot, function (string $temporary) use ($cache): void {
            foreach ($this->archives as $index => [$archive, $extractor, $sourceHash, $key]) {
                $archive->loadDataset($cache . '/dataset-archives-v2/' . $key, $sourceHash, $extractor, $this->fileName === null);
                if (hash_file('sha256', (string) $archive->toFile()) !== $sourceHash) {
                    throw new RuntimeException('Dataset source changed during loading: ' . $archive->getArchivePath());
                }
                $chunks = $this->fileName === null
                    ? $this->chunkArchiveContents($archive)
                    : $this->xml->chunkBuildableXml($archive->getFileNodeByName($this->fileName), true);
                DatasetCache::writeFragment("$temporary/$index.xml", $chunks);
            }
        });
        if ($this->fileName !== null) {
            yield from DatasetCache::readFragment("$snapshot/0.xml");
            return;
        }
        $wholeSavegame = $this->root instanceof SavegameNode;
        if ($wholeSavegame) {
            yield from $this->xml->openElement($this->root, 'savegame', true);
            if ($this->archives === []) {
                yield '/>';
                return;
            }
            yield '>';
        }
        foreach ($this->archives as $index => [$archive]) {
            $fragment = "$snapshot/$index.xml";
            yield from $this->xml->openElement($archive, 'archive', ! $wholeSavegame);
            if (filesize($fragment) === 0) {
                yield '/>';
            } else {
                yield '>';
                yield from DatasetCache::readFragment($fragment);
                yield '</archive>';
            }
        }
        if ($wholeSavegame) {
            yield '</savegame>';
        }
    }
    
    /** @return Generator<int, string> */
    private function chunkArchiveContents(ArchiveNode $archive): Generator {
        foreach ($archive->getFileNodes() as $file) {
            yield from $this->xml->chunkBuildableXml($file);
        }
    }
}
