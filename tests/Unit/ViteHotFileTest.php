<?php

use App\Support\ViteHotFile;

test('a loopback dev server is reachable from a loopback request', function (string $host) {
    expect(ViteHotFile::isReachableFrom($host, 'http://127.0.0.1:5173'))->toBeTrue();
})->with(['127.0.0.1', 'localhost', '::1', '[::1]']);

test('a loopback dev server is unreachable from a tunnel or LAN request', function (string $host) {
    expect(ViteHotFile::isReachableFrom($host, 'http://127.0.0.1:5173'))->toBeFalse();
})->with([
    'demo.trycloudflare.com',
    'abc123.ngrok-free.app',
    '192.168.1.20',
    '10.0.0.5',
]);

test('an unreachable wildcard bind address is never used for remote requests', function (string $hotUrl) {
    expect(ViteHotFile::isReachableFrom('demo.trycloudflare.com', $hotUrl))->toBeFalse();
})->with([
    'http://[::]:5173',
    'http://0.0.0.0:5173',
]);

test('a publicly reachable dev server is used for remote requests', function () {
    expect(ViteHotFile::isReachableFrom('demo.trycloudflare.com', 'https://demo.trycloudflare.com'))
        ->toBeTrue();
});

test('an unreadable hot url is treated as unusable', function (string $hotUrl) {
    expect(ViteHotFile::isReachableFrom('127.0.0.1', $hotUrl))->toBeFalse();
})->with(['', 'not-a-url']);

test('local only hosts are detected with brackets, ports and case', function (string $host, bool $expected) {
    expect(ViteHotFile::isLocalOnlyHost($host))->toBe($expected);
})->with([
    ['127.0.0.1', true],
    ['127.1.2.3', true],
    ['LOCALHOST', true],
    ['[::1]', true],
    ['::', true],
    ['0.0.0.0', true],
    ['192.168.1.20', false],
    ['demo.trycloudflare.com', false],
]);
