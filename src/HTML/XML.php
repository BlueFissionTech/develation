<?php

namespace BlueFission\HTML;

use BlueFission\Val;
use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\IObj;
use BlueFission\Behavioral\Configurable;

class XML extends Obj
{
    use Configurable;

    private $_filename;
    private $_parser;
    protected $_defaults = [];

    const STATUS_SUCCESS = 'Success';
    const STATUS_FAILED = 'Failed';
    const STATUS_ERROR = 'Error';
    const STATUS_OPEN_FAILED = 'Failed to open xml path';

    public function __construct($file = null)
    {
        parent::__construct();
        $this->initializeConfigurable();
        $this->_parser = xml_parser_create();
        xml_parser_set_option($this->_parser, XML_OPTION_CASE_FOLDING, true);
        xml_set_object($this->_parser, $this);
        xml_set_element_handler($this->_parser, [$this, 'startHandler'], [$this, 'endHandler']);
        xml_set_character_data_handler($this->_parser, [$this, 'dataHandler']);

        if (Val::isNotNull($file)) {
            $this->file($file);
            $this->parseXML($file);
        }
    }

    public function file($file = null)
    {
        if (Val::isNull($file)) {
            return $this->_filename;
        }

        $this->_filename = $file;
    }

    public function parseXML($file = null): IObj
    {
        if (Val::isNull($file)) {
            $file = $this->file();
        }

        if ($stream = @fopen($file, 'r')) {
            while ($data = fread($stream, 4096)) {
                if (!xml_parse($this->_parser, $data, feof($stream))) {
                    $this->status(sprintf(
                        'XML error: %s at line %d',
                        xml_error_string(xml_get_error_code($this->_parser)),
                        xml_get_current_line_number($this->_parser)
                    ));
                    fclose($stream);
                    return $this;
                }
            }
            fclose($stream);
        } else {
            $this->status(self::STATUS_OPEN_FAILED);
            return $this;
        }

        $this->status(self::STATUS_SUCCESS);
        return $this;
    }

    public function startHandler($parser, $name = null, $attributes = null): void
    {
        $node = ['name' => $name];
        if (!empty($attributes)) {
            $node['attributes'] = $attributes;
        }

        $this->_data[] = $node;
    }

    public function dataHandler($parser, $data = null): void
    {
        $content = trim((string)$data);
        if ($content === '') {
            return;
        }

        $index = $this->_data->size() - 1;
        if ($index < 0) {
            return;
        }

        $node = $this->_data[$index] ?? [];
        $node['content'] = ($node['content'] ?? '') . $content;
        $this->_data[$index] = $node;
    }

    public function endHandler($parser, $name = null): void
    {
        if ($this->_data->size() <= 1) {
            return;
        }

        $node = $this->_data->pop();
        $index = $this->_data->size() - 1;
        $parent = $this->_data[$index] ?? [];
        $parent['child'] = $parent['child'] ?? [];
        $parent['child'][] = $node;
        $this->_data[$index] = $parent;
    }

    public function buildXML($data = null, $indent = 0): string
    {
        if ($data instanceof Arr) {
            $data = $data->toArray();
        } elseif ($data === null) {
            $data = $this->_data->toArray();
        }

        $tabs = str_repeat("\t", max(0, (int)$indent));
        $xml = '';

        if (!is_array($data)) {
            return $xml;
        }

        foreach ($data as $node) {
            if (!is_array($node) || !isset($node['name'])) {
                continue;
            }

            $attributes = '';
            foreach (($node['attributes'] ?? []) as $key => $value) {
                $attributes .= sprintf(' %s="%s"', $key, htmlspecialchars((string)$value, ENT_QUOTES | ENT_XML1));
            }

            $children = $node['child'] ?? [];
            if (!empty($children)) {
                $inner = $this->buildXML($children, $indent + 1);
                $xml .= $tabs . '<' . $node['name'] . $attributes . ">" . PHP_EOL
                    . $inner . $tabs . '</' . $node['name'] . '>' . PHP_EOL;
            } else {
                $content = htmlspecialchars((string)($node['content'] ?? ''), ENT_NOQUOTES | ENT_XML1);
                $xml .= $tabs . '<' . $node['name'] . $attributes . '>' . $content
                    . '</' . $node['name'] . '>' . PHP_EOL;
            }
        }

        return $xml;
    }

    public function status($status = null)
    {
        if (Val::isNull($status)) {
            return $this->_status;
        }

        $this->_status = $status;
    }

    public function data(): mixed
    {
        return $this->_data;
    }

    public function outputXML($data = null): void
    {
        header('Content-Type: application/xml');
        echo $this->buildXML($data);
    }
}
