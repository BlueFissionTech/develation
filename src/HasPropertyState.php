<?php

namespace BlueFission;

use BlueFission\Arr;

/**
 * Declares the shared storage state required by HasProperties.
 *
 * This trait owns declarations only. The consuming class remains responsible
 * for initializing its behavioral runtime before calling initializeProperties().
 */
trait HasPropertyState
{
    protected Arr|array $_data = [];
    protected array $_types = [];
    protected string $_type = '';
    protected bool $_exposeValueObject = false;
    protected bool $_lockDataType = false;
    protected bool $_immutable = false;
    protected array $_nullableFields = [];
}
