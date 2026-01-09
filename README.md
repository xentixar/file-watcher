# File Watcher

A php library that watches the files and folders and call a callback bound with it.

### Installation
```shell
composer require xentixar/file-watcher
```

### Usage
```php
$watcher = new Watcher();

$watcher->watch(__DIR__ . '/data', function ($file, $event) {
    echo "[$event] : $file\n";
});

$watcher->watch(__DIR__ . '/data/test.txt', function ($file, $event){
    echo "$event : $file\n";
});

$watcher->run();
```

### License
This package is developed under the [MIT License](LICENSE).