<?php
declare(strict_types = 1);

namespace Slothsoft\Savegame\Build;

use Closure;
use Generator;
use RuntimeException;
use Slothsoft\Core\FileSystem;

/** @internal */
final class DatasetCache {
    private const BUFFER_SIZE = 65536;
    
    /**
     * Publish a complete snapshot or extraction with an atomic rename.
     *
     * @param Closure(string): void $build
     */
    public static function publishDirectory(string $directory, Closure $build): void {
        if (is_dir($directory)) {
            return;
        }
        $parent = dirname($directory);
        if (! is_dir($parent) && ! @mkdir($parent, 0700, true) && ! is_dir($parent)) {
            throw new RuntimeException("Cannot create dataset cache directory '$parent'.");
        }
        $lock = fopen($directory . '.lock', 'cb');
        if ($lock === false) {
            throw new RuntimeException("Cannot open cache lock for '$directory'.");
        }
        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException("Cannot acquire cache lock for '$directory'.");
            }
            clearstatcache(true, $directory);
            if (is_dir($directory)) {
                return;
            }
            $temporary = $directory . '-' . bin2hex(random_bytes(8)) . '.tmp';
            if (! mkdir($temporary, 0700)) {
                throw new RuntimeException("Cannot create temporary dataset directory '$temporary'.");
            }
            try {
                $build($temporary);
                if (! rename($temporary, $directory)) {
                    throw new RuntimeException("Cannot publish dataset cache directory '$directory'.");
                }
            } finally {
                if (is_dir($temporary)) {
                    FileSystem::removeDir($temporary);
                }
            }
        } finally {
            fclose($lock);
        }
    }
    
    /**
     * Write a fragment into an unpublished snapshot directory.
     *
     * @param iterable<string> $chunks
     */
    public static function writeFragment(string $path, iterable $chunks): void {
        $output = fopen($path, 'xb');
        if ($output === false) {
            throw new RuntimeException("Cannot create dataset fragment '$path'.");
        }
        try {
            $buffer = '';
            foreach ($chunks as $chunk) {
                $buffer .= $chunk;
                if (strlen($buffer) >= self::BUFFER_SIZE) {
                    self::write($output, $buffer, $path);
                    $buffer = '';
                }
            }
            self::write($output, $buffer, $path);
            if (! fflush($output)) {
                throw new RuntimeException("Cannot flush dataset fragment '$path'.");
            }
        } finally {
            fclose($output);
        }
    }
    
    /** @param resource $output */
    private static function write($output, string $contents, string $path): void {
        if ($contents !== '' && fwrite($output, $contents) !== strlen($contents)) {
            throw new RuntimeException("Cannot write dataset fragment '$path'.");
        }
    }
    
    /**
     * Stream an XML fragment from a published snapshot.
     *
     * @return Generator<int, string>
     */
    public static function readFragment(string $path): Generator {
        $input = fopen($path, 'rb');
        if ($input === false) {
            throw new RuntimeException("Cannot open dataset fragment '$path'.");
        }
        try {
            while (! feof($input)) {
                $chunk = fread($input, self::BUFFER_SIZE);
                if ($chunk === false) {
                    throw new RuntimeException("Cannot read dataset fragment '$path'.");
                }
                if ($chunk !== '') {
                    yield $chunk;
                }
            }
        } finally {
            fclose($input);
        }
    }
}
