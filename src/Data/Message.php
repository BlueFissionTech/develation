<?php

namespace BlueFission\Data;

class Message
{
    public function __construct(
        public string $channel = '',
        public mixed $content = null
    ) {}
}