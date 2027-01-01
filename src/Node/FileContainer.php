<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Node;

use Ds\Seq;
use InvalidArgumentException;
use LogicException;
use OverflowException;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Savegame\Build\BuildableInterface;
use Slothsoft\Savegame\Build\BuilderInterface;
use Slothsoft\Savegame\NodeEvaluatorInterface;
use SplFileInfo;

final class FileContainer extends AbstractNode implements NodeEvaluatorInterface, BuildableInterface, FileWriterInterface {
    
    private string $filePath;
    
    private string $fileName;
    
    private ?string $fileHash = null;
    
    private ?string $content = null;
    
    /** @var Seq<AbstractValueContent> */
    private Seq $valueList;
    
    /** @var list<ImageValue> */
    private array $imageList = [];
    
    /** @var array<string, int> */
    private array $evaluateCache;
    
    private SavegameNode $ownerSavegame;
    
    private LeanElement $strucElement;
    
    /**
     * Return the XML tag name for a file.
     */
    public function getBuildTag(): string {
        return 'file';
    }
    
    /**
     * Return the archive entry name as an XML attribute.
     */
    public function getBuildAttributes(BuilderInterface $builder): array {
        return [
            'file-name' => $this->fileName
        ];
    }
    
    protected function loadStruc(LeanElement $strucElement): void {
        parent::loadStruc($strucElement);
        
        $archive = $this->getOwnerArchive();
        
        $this->ownerSavegame = $archive->getOwnerSavegame();
        
        $this->strucElement = $strucElement;
        
        $this->fileName = (string) $strucElement->getAttribute('file-name');
        $this->filePath = (string) $archive->getFileByName($this->fileName);
        
        $this->valueList = new Seq();
        $this->imageList = [];
        $this->evaluateCache = [];
    }
    
    protected function loadChildren(LeanElement $strucElement): void {
    }
    
    /**
     * Load the file's child nodes from its saved structure.
     */
    public function load(): void {
        parent::loadChildren($this->strucElement);
    }
    
    protected function loadNode(LeanElement $strucElement): void {
        assert(file_exists($this->filePath), '$this->filePath must exist');
        
        $content = file_get_contents($this->filePath);
        if ($content === false) {
            throw new \RuntimeException("Cannot read file: $this->filePath");
        }
        $this->setContent($content);
    }
    
    /**
     * Read a fixed number of bytes, or pass 'auto' as the length to read up to a null byte.
     */
    public function extractContent(int $offset, int|string $length): string {
        switch ($length) {
            case 'auto':
                $ret = '';
                for ($i = $offset, $j = strlen($this->getContent()); $i < $j; $i++) {
                    $char = $this->getContent()[$i];
                    if ($char === "\0") {
                        break;
                    } else {
                        $ret .= $char;
                    }
                }
                break;
            default:
                if (! is_int($length)) {
                    throw new InvalidArgumentException('Content length must be an integer or auto.');
                }
                $ret = substr($this->getContent(), $offset, $length);
                $ret = str_pad($ret, $length, "\0");
                break;
        }
        return $ret;
    }
    
    /**
     * Replace a byte range in the file with the supplied bytes.
     */
    public function insertContent(int $offset, int $length, string $value): void {
        $this->setContent(substr_replace($this->getContent(), $value, $offset, $length));
    }
    
    /**
     * Set or clear the specified bit mask in the byte at the given offset.
     */
    public function insertContentBit(int $offset, int $bit, bool $value): void {
        // echo "setting bit $bit at position $offset to " . ($value?'ON':'OFF') . PHP_EOL;
        $byte = $this->extractContent($offset, 1);
        $byte = hexdec(bin2hex($byte));
        if ($value) {
            $byte |= $bit;
        } else {
            $byte &= ~$bit;
        }
        $byte = substr(pack('N', $byte), -1);
        $this->insertContent($offset, 1, $byte);
    }
    
    /**
     * Replace the in-memory file contents and invalidate build hashes if the bytes changed.
     */
    public function setContent(string $content): void {
        if ($this->content !== $content) {
            $this->content = $content;
            $this->setDirty();
        }
    }
    
    /**
     * Return the in-memory file bytes or throw if they have yet to be loaded.
     */
    public function getContent(): string {
        return $this->content ?? throw new LogicException('File content has not been loaded.');
    }
    
    /**
     * Return the file's name within its archive.
     */
    public function getFileName(): string {
        return $this->fileName;
    }
    
    /**
     * Return the first registered value with the given name.
     */
    public function getValueByName(string $name): AbstractValueContent {
        foreach ($this->valueList as $node) {
            if ($node->getName() === $name) {
                return $node;
            }
        }
        throw new InvalidArgumentException("Not a value: $name");
    }
    
    /**
     * Return the registered value with the given savegame value ID.
     */
    public function getValueById(int $id): AbstractValueContent {
        foreach ($this->valueList as $node) {
            if ($node->getValueId() === $id) {
                return $node;
            }
        }
        throw new InvalidArgumentException("Not a value: $id");
    }
    
    /**
     * Return the registered values in the order they were added.
     *
     * @return Seq<AbstractValueContent>
     */
    public function getValueList(): Seq {
        return $this->valueList;
    }
    
    /**
     * Find the first byte offset of a string at or after the starting offset, or return null.
     */
    public function findStringAtOrAfter(string $search, int $offset = 0): ?int {
        $index = strpos($this->getContent(), $search, $offset);
        return $index === false
            ? null
            : $index;
    }
    
    /**
     * Evaluate an expression using the first registered value with each matching name in the file.
     *
     * @throws OverflowException If a hexadecimal value or sign adjustment exceeds the integer range.
     */
    public function evaluate(string|int $expression): int {
        return $this->evaluateInContext($expression, null);
    }
    
    /**
     * Resolve initialized values in the nearest enclosing subtree, up to this file.
     * Variable-dependent results are not cached: both context and values can change.
     *
     * @throws OverflowException If a hexadecimal value or sign adjustment exceeds the integer range.
     */
    public function evaluateScoped(string|int $expression, AbstractContentNode $context): int {
        $file = $context->getParentNode();
        while ($file instanceof AbstractContentNode) {
            $file = $file->getParentNode();
        }
        if ($file !== $this) {
            throw new InvalidArgumentException('The expression context must belong to this file.');
        }
        return $this->evaluateInContext($expression, $context);
    }
    
    private function getScopedValueByName(string $name, AbstractContentNode $context): AbstractValueContent {
        for ($scope = $context; $scope !== null; $scope = $scope->getParentNode()) {
            foreach ($this->valueList as $value) {
                if ($value->getName() !== $name || $value->getValue() === null) {
                    continue;
                }
                // Search descendants, not the scope node itself; registration order is document order.
                for ($ancestor = $value->getParentNode(); $ancestor !== null; $ancestor = $ancestor->getParentNode()) {
                    if ($ancestor === $scope) {
                        return $value;
                    }
                    if ($ancestor === $this) {
                        break;
                    }
                }
            }
            if ($scope === $this) {
                break;
            }
        }
        throw new InvalidArgumentException("Not a value in scope: $name");
    }
    
    private function evaluateInContext(string|int $expression, ?AbstractContentNode $context): int {
        if (is_int($expression)) {
            return $expression;
        }
        $expression = trim($expression);
        if ($expression === '') {
            return 0;
        }
        $negative = false;
        while ($expression[0] === '-') {
            $negative = ! $negative;
            $expression = substr($expression, 1);
        }
        if (is_numeric($expression)) {
            return $this->applyExpressionSign((int) $expression, $negative);
        }
        $match = null;
        if (preg_match('/^0x(\w+)$/', $expression, $match)) {
            // Check the magnitude before hexdec() can lose precision for an unsigned value.
            $digits = ltrim($match[1], '0');
            $limit = dechex(PHP_INT_MIN);
            if ($negative && $digits === $limit) {
                return PHP_INT_MIN;
            }
            if (strlen($digits) > strlen($limit) || (strlen($digits) === strlen($limit) && strcasecmp($digits, $limit) >= 0)) {
                throw new OverflowException('Hexadecimal expression exceeds the integer range.');
            }
            return $this->applyExpressionSign((int) hexdec($digits), $negative);
        }
        
        if ($context === null && isset($this->evaluateCache[$expression])) {
            return $this->applyExpressionSign($this->evaluateCache[$expression], $negative);
        }
        $matches = null;
        preg_match_all('/\$([A-Za-z0-9\-\.]+)/', $expression, $matches);
        $translate = [];
        foreach ($matches[0] as $i => $key) {
            $translate[$key] = ($context === null
                ? $this->getValueByName($matches[1][$i])
                : $this->getScopedValueByName($matches[1][$i], $context))->getValue();
        }
        $code = strtr($expression, $translate);
        $code = trim($code);
        $result = $this->evaluateMath($code);
        if ($context === null) {
            $this->evaluateCache[$expression] = $result;
        }
        return $this->applyExpressionSign($result, $negative);
    }
    
    private function applyExpressionSign(int $value, bool $negative): int {
        if ($negative && $value === PHP_INT_MIN) {
            throw new OverflowException('Expression result exceeds the integer range.');
        }
        return $negative
            ? -$value
            : $value;
    }
    
    /**
     * Evaluate a math expression and return its result as an integer.
     */
    public function evaluateMath(string $code): int {
        static $evalList = [];
        if (! isset($evalList[$code])) {
            $evalList[$code] = eval("return (int) ($code);");
            // echo $code . PHP_EOL . $evalList[$code] . PHP_EOL . PHP_EOL;
        }
        return $evalList[$code];
    }
    
    /**
     * Register a value node and return the next savegame-wide value ID.
     */
    public function registerValue(AbstractValueContent $node): int {
        $this->valueList[] = $node;
        return $this->ownerSavegame->nextValueId();
    }
    
    /**
     * Register an image node and return its zero-based ID within the file.
     */
    public function registerImage(ImageValue $node): int {
        $id = count($this->imageList);
        $this->imageList[] = $node;
        return $id;
    }
    
    /**
     * Return the registered image nodes, or an empty iterable when there are none.
     *
     * @return iterable<ImageValue>
     */
    public function getImageNodes(): iterable {
        return $this->imageList;
    }
    
    /**
     * Return the image node with the given file-local ID.
     */
    public function getImageNodeById(int $id): ImageValue {
        return $this->imageList[$id] ?? throw new InvalidArgumentException("Not an image: $id");
    }
    
    /**
     * Return the root of the savegame that contains this file.
     */
    public function getOwnerSavegame(): SavegameNode {
        return $this->ownerSavegame;
    }
    
    /**
     * Find the archive that contains this file.
     */
    public function getOwnerArchive(): ArchiveNode {
        for ($parent = $this->getParentNode(); $parent; $parent = $parent->getParentNode()) {
            if ($parent instanceof ArchiveNode) {
                return $parent;
            }
        }
        throw new LogicException("Not inside an archive: $this->fileName");
    }
    
    /**
     * Return the extracted backing file on disk.
     */
    public function toFile(): SplFileInfo {
        return FileInfoFactory::createFromPath($this->filePath);
    }
    
    /**
     * Return a cache key based on the file name and current content hash.
     */
    public function getBuildHash(): string {
        $this->fileHash ??= $this->fileName . DIRECTORY_SEPARATOR . ($this->content === null
                ? md5_file($this->filePath)
                : md5($this->content));
        return $this->fileHash;
    }
    
    /**
     * Invalidate the file's cached build hash and propagate the invalidation to its archive.
     */
    public function setDirty(): void {
        $this->fileHash = null;
        $this->getOwnerArchive()->setDirty();
    }
}
