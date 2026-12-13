<?php

namespace BlueFission\Data\Graph;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Obj;
use BlueFission\DataTypes;
use BlueFission\DevElation as Dev;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Data\Graph\Traits\HasNodeIdentity;
use BlueFission\Data\Graph\Traits\HasNodeEdges;

class Node extends Obj
{
    use HasNodeIdentity;
    use HasNodeEdges;

    protected $_data = [
        'id' => '',
        'edges' => [],
        'data' => null,
        'meta' => [],
    ];

    protected $_types = [
        'id' => DataTypes::STRING,
        'edges' => DataTypes::ARRAY,
        'data' => DataTypes::GENERIC,
        'meta' => DataTypes::ARRAY,
    ];

    protected $_lockDataType = true;

    public function __construct(string $id, $data = null, array $edges = [], array $meta = [])
    {
        parent::__construct();

        $this->exposeValueObject(true);
        $this->id->constraint(function (&$value): bool {
            $value = Str::trim((string) $value);
            return $value !== '';
        });
        $this->edges->constraint(function (&$value): bool {
            $value = Arr::toArray($value);
            return true;
        });
        $this->meta->constraint(function (&$value): bool {
            $value = Arr::toArray($value);
            return true;
        });
        $this->exposeValueObject(false);

        $this->id = $id;
        $this->data = Dev::apply('_in', $data);
        $this->edges = $edges;
        $this->meta = $meta;

        $this->when(Event::CHANGE, function (): void {
            if (!($this->_data['edges'] ?? null) instanceof Arr) {
                $this->_data['edges'] = new Arr([]);
            }
            if (!Arr::is($this->meta)) {
                $this->meta = [];
            }
        });
    }
}
