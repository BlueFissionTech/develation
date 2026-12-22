<?php

namespace BlueFission\HTML;

use BlueFission\Val;
use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Net\HTTP;
use BlueFission\Behavioral\Configurable;

/**
 * Class Table
 *
 * This class extends the Configurable class and outputs a standard HTML content box
 *
 * @package BlueFission\HTML
 */
class Table extends Obj
{
    use Configurable;


    /**
     * @var array $_content Stores the content of the table
     */
    protected $_content;

    /**
     * @var array $_default The default configuration options for the table
     */
    protected $_defaults = [
        'columns' => '',
        'href' => '',
        'query' => '',
        'highlight' => '#efefef',
        'headers' => [],
        'link_style' => '',
        'show_image' => false,
        'img_dir' => 'images/',
        'document_dir' => 'documents/',
        'icon' => '',
        'truncate' => '',
        'fields' => [],
    ];

    /**
     * Table constructor
     *
     * @param null $config Configuration options for the table
     */
    public function __construct($config = null)
    {
        parent::__construct();
        $this->initializeConfigurable($config);
    }

    /**
     * Get or set the content of the table
     *
     * @param null $content The new content of the table
     *
     * @return mixed The content of the table
     */
    public function content($content = null)
    {
        if (Val::isNotNull($content)) {
            $content = Arr::toArray($content);
            $this->_content = $content;
        }
        return $this->_content;
    }

    /**
     * Render the HTML table
     *
     * @return string The HTML content of the table
     */
    public function render(): string
    {
        $config = $this->config();
        $header = $config['headers'] ?? [];
        $trunc = $config['truncate'] ?? '';
        $fileDir = $config['document_dir'] ?? 'documents/';
        $query = $config['query'] ?? [];
        $linkStyle = $config['link_style'] ?? '';
        $icon = $config['icon'] ?? '';
        $showImage = (bool)($config['show_image'] ?? false);
        $imageDir = $config['img_dir'] ?? 'images/';
        $fieldsLimit = $config['fields'] ?? null;
        $href = HTML::href($config['href'] ?? '');

        $configuredColumns = $config['columns'] ?? '';
        $columnCount = is_numeric($configuredColumns) && (int)$configuredColumns > 0
            ? (int)$configuredColumns
            : max(1, Arr::size($header));
        $lastColumn = $columnCount - 1;

        $content = $this->content() ?? [];
        $horizontal = 0;
        $output = '<table class="dev_table"' . (($header === false) ? '' : ' id="anyid"') . '>';
        $count = 0;

        foreach ($content as $row) {
            $rowSize = Arr::size($row);
            $fields = is_numeric($fieldsLimit) && (int)$fieldsLimit >= 0 && (int)$fieldsLimit < $rowSize
                ? (int)$fieldsLimit
                : $rowSize;

            if ($count === 0 && $header !== false) {
                $rowHeader = (Arr::is($header) && Arr::size($header) === $rowSize) ? $header : $row;
                if (Arr::isAssoc($rowHeader)) {
                    $rowHeader = Arr::make($rowHeader)->keys()->val();
                }

                $output .= '<tr>';
                foreach ($rowHeader as $index => $label) {
                    if ($index > 0 || ($linkStyle !== 1 && $linkStyle !== 0)) {
                        $output .= '<th>' . $label . '</th>';
                    }
                    if ($index + 1 > $fields) {
                        break;
                    }
                }
                $output .= '</tr>';
            }

            if ($horizontal === 0) {
                $output .= '<tr>';
            }

            $index = 0;
            $varName = null;
            $value = null;

            foreach ($row as $key => $cell) {
                if ($index === 0 && ((int)$linkStyle === 2 || (int)$linkStyle === 3)) {
                    $output .= '<td>';
                    if ((int)$linkStyle === 2) {
                        $output .= Form::open($href)
                            . Form::field('hidden', $key, '', $cell)
                            . Form::field('submit', 'submit', '', 'Go');
                    } else {
                        $output .= Form::field('checkbox', $key . '[]', '', $cell);
                    }

                    if (is_array($query) && Arr::isAssoc($query)) {
                        foreach ($query as $queryKey => $queryValue) {
                            $output .= Form::field('hidden', $queryKey, '', $queryValue);
                        }
                    }
                    if ((int)$linkStyle === 2) {
                        $output .= Form::close();
                    }
                    $output .= '</td>';
                    $index++;
                    if ($index > $fields) {
                        break;
                    }
                    continue;
                }

                if ($index === 0) {
                    $varName = $key;
                    $value = $cell;
                }

                if ($index > 0 || ($linkStyle !== 1 && $linkStyle !== 0)) {
                    if (!($icon !== '' && $fields === 2 && $index === 2)) {
                        $output .= '<td>';
                    }

                    if (($index === 1 || ($icon !== '' && $index === 2)) && (int)$linkStyle === 1) {
                        $output .= '<a class="contentBox" href="' . $href . '?' . $varName . '=' . $value
                            . ((is_array($query) && Arr::isAssoc($query)) ? ('&' . HTTP::query($query)) : '') . '">';
                    }

                    $data = (!$showImage || $trunc !== '')
                        ? HTML::format($cell, '', $trunc)
                        : $cell;

                    if ($index !== 1) {
                        $data = HTML::file($data, $fileDir);
                    }

                    if ($icon !== '' && $index === 1) {
                        $data = HTML::image(($data === '' ? $icon : $data), $imageDir, '', '50', '', '', '', '', '', $icon)
                            . ($fields === 1 ? '<br />' . $data : '');
                    } elseif ($showImage) {
                        $data = HTML::image($data, $imageDir, $data, '100', '', true, '', false);
                    }

                    $output .= $data;

                    if ($index === 1 && (int)$linkStyle === 1) {
                        $output .= '</a>';
                    }

                    if (!($icon !== '' && $fields === 2 && $index === 1)) {
                        $output .= '</td>';
                    }
                }

                $index++;
                if ($index > $fields) {
                    break;
                }
            }

            $horizontal = $index;
            if ($horizontal < $lastColumn) {
                $horizontal++;
            } else {
                $output .= '</tr>';
                $horizontal = 0;
            }
            $count++;
        }

        if ($horizontal !== 0) {
            $output .= '</tr>';
        }

        return $output . '</table>';
    }
}
