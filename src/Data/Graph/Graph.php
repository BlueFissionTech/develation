<?php

namespace BlueFission\Data\Graph;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\DataTypes;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Data\Graph\Traits\HasGraphNodes;
use BlueFission\Data\Graph\Traits\HasGraphEdges;
use BlueFission\Data\Graph\Traits\HasGraphTraversal;
use BlueFission\Data\Graph\Traits\LoadsGraph;

class Graph extends Obj
{
    use HasGraphNodes;
    use HasGraphEdges;
    use HasGraphTraversal;
    use LoadsGraph;

    public function __construct(array $graph = [], bool $directed = true)
    {
        parent::__construct(
            data: [
                'nodes' => [],
                'edges' => [],
                'directed' => true,
                'meta' => [],
            ],
            types: [
                'nodes' => DataTypes::ARRAY,
                'edges' => DataTypes::ARRAY,
                'directed' => DataTypes::BOOLEAN,
                'meta' => DataTypes::ARRAY,
            ],
            lockDataType: true
        );

        $this->exposeValueObject(true);
        $this->nodes->constraint(function (&$value): bool {
            $value = Arr::toArray($value);
            return true;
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

        $this->nodes = [];
        $this->edges = [];
        $this->directed = $directed;
        $this->meta = [];

        $this->echo($this->nodeMap(), [Event::CHANGE]);
        $this->echo($this->edgeMap(), [Event::CHANGE]);

        $this->when(Event::CHANGE, function (): void {
            if (!($this->_data['nodes'] ?? null) instanceof Arr) {
                $this->_data['nodes'] = new Arr([]);
            }
            if (!($this->_data['edges'] ?? null) instanceof Arr) {
                $this->_data['edges'] = new Arr([]);
            }
            if (!Arr::is($this->meta)) {
                $this->meta = [];
            }
        });

        if (Arr::isNotEmpty($graph)) {
            $this->load($graph);
        }
    }
}
