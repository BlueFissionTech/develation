<?php

namespace BlueFission\Tests\Data\Storage;

use BlueFission\Data\Asset;

/**
 * Shared assertions for built-in IMountable provider contract tests.
 */
trait MountableStorageContract
{
    protected function assertMountDescriptorContract(iterable $items): void
    {
        foreach ($items as $item) {
            if ($item instanceof Asset) {
                continue;
            }

            self::assertIsArray($item);
            foreach (['id', 'name', 'type', 'path', 'payload'] as $field) {
                self::assertArrayHasKey($field, $item);
            }

            self::assertIsString($item['id']);
            self::assertIsString($item['name']);
            self::assertIsString($item['type']);
            self::assertNotSame('', $item['type']);
            self::assertIsString($item['path']);
        }
    }
}
