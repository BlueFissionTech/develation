<?php

use BlueFission\Arr;
use BlueFission\Date;
use BlueFission\Flag;
use BlueFission\Func;
use BlueFission\Num;
use BlueFission\Obj;
use BlueFission\Ref;
use BlueFission\Str;
use BlueFission\Val;
use BlueFission\Inst;
use BlueFission\Collections\Collection;
use BlueFission\Data\Directory;
use BlueFission\Data\File;
use BlueFission\Data\FileSystem;
use BlueFission\Data\IData;

if (!function_exists('val')) {
    function val(mixed $value = null): Val
    {
        return Val::make($value);
    }
}

if (!function_exists('str')) {
    function str(mixed $value = null): Str
    {
        return Str::make($value);
    }
}

if (!function_exists('arr')) {
    function arr(mixed $value = null): Arr
    {
        return Arr::make($value);
    }
}

if (!function_exists('num')) {
    function num(mixed $value = null): Num
    {
        return Num::make($value);
    }
}

if (!function_exists('flag')) {
    function flag(mixed $value = null): Flag
    {
        return Flag::make($value);
    }
}

if (!function_exists('func')) {
    function func(mixed $value = null): Func
    {
        return Func::make($value);
    }
}

if (!function_exists('ref')) {
    function ref(mixed $value = null): Ref
    {
        return Ref::make($value);
    }
}

if (!function_exists('inst')) {
    function inst(mixed $value = null): Inst
    {
        return Inst::make($value);
    }
}

if (!function_exists('obj')) {
    function obj(array|object|null $data = null, array $types = []): Obj
    {
        return new class($data, $types) extends Obj {
            public function __construct(array|object|null $data = null, array $types = [])
            {
                $this->_types = $types;

                if (Val::isNotNull($data)) {
                    $this->_data = new Arr(is_object($data) ? get_object_vars($data) : $data);
                }

                parent::__construct();
            }
        };
    }
}

if (!function_exists('collect')) {
    function collect(mixed $value = null): Collection
    {
        return new Collection($value);
    }
}

if (!function_exists('datetime')) {
    function datetime(mixed $value = null): Date
    {
        return Date::make($value);
    }
}

if (!function_exists('filesystem')) {
    function filesystem(mixed $config = null): FileSystem
    {
        return new FileSystem($config);
    }
}

if (!function_exists('doc')) {
    function doc(): File
    {
        return new File();
    }
}

if (!function_exists('directory')) {
    function directory(?IData $storage = null): Directory
    {
        return new class($storage ?? new FileSystem()) extends Directory {};
    }
}
