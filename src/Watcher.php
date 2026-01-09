<?php

namespace Xentixar\FileWatcher;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class Watcher
{
    private int $interval;
    private bool $recursive;
    private array $metadata = [];
    private array $watchFiles = [];

    public function __construct(int $interval = 500, bool $recursive = true)
    {
        $this->interval = $interval * 1000;
        $this->recursive = $recursive;
    }

    public function watch(string $path, callable $callback): void
    {
        $isDir = is_dir($path);
        $files = ($isDir && $this->recursive) ? $this->getAllFilesInDirectory($path) : [$path => $path];

        foreach ($files as $file) {
            $this->watchFiles[$file] = [
                'modified_time' => filemtime($file),
                'callback' => $callback
            ];
        }

        $this->metadata[$path] = $callback;
    }

    public function run()
    {
        echo "Watching files...\n";

        while (true) {
            $files = [];

            foreach ($this->metadata as $path => $callback) {
                $isDir = is_dir($path);
                $allFiles = ($isDir && $this->recursive) ? $this->getAllFilesInDirectory($path) : [$path => $path];
                foreach ($allFiles as $allFile) {
                    $files[$allFile] = [
                        'file' => $allFile,
                        'callback' => $callback
                    ];
                }
            }

            // Deleted
            $filesInWatchOnly = array_diff_key($this->watchFiles, $files);
            foreach ($filesInWatchOnly as $file => $data) {
                $data['callback']($file, 'deleted');
                unset($this->watchFiles[$file]);
            }

            foreach ($files as $data) {
                if (!isset($this->watchFiles[$data['file']])) {
                    // Created
                    $this->watchFiles[$data['file']] = [
                        'modified_time' => filemtime($data['file']),
                        'callback' => $data['callback']
                    ];
                    $this->watchFiles[$data['file']]['callback']($data['file'], 'created');
                } else {
                    $exists = file_exists($data['file']);
                    $lastModifiedTime = $exists ? filemtime($data['file']) : null;

                    // Modified
                    if ($lastModifiedTime > $this->watchFiles[$data['file']]['modified_time']) {
                        $this->watchFiles[$data['file']]['modified_time'] = $lastModifiedTime;
                        $this->watchFiles[$data['file']]['callback']($data['file'], 'modified');
                    }
                }
            }

            clearstatcache();
            usleep($this->interval);
        }

    }

    private function getAllFilesInDirectory(string $path): array
    {
        $files = [];

        $dirIterator = new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS);
        $iterator = new RecursiveIteratorIterator($dirIterator, RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($iterator as $item) {
            if (!$item->isDir()) {
                $files[$item->getPathName()] = $item->getPathName();
            }
        }

        return $files;
    }
}