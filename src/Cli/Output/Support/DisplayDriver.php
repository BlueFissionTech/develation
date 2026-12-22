<?php

namespace BlueFission\Cli\Output\Support;

use BlueFission\Cli\Output\Support\Draw;

class DisplayDriver implements IDisplayDriver {
	public function handle( $data, $type = null, $style = null ) {
		
		$style = $this->formatStyle($style);
		
		$this->displayFormatted($data, $type, $style);
	}

	public function send( $data ) {
		Draw::send( $data );
	}

	public function getContent() {
		return Draw::getContent();
	}

	public function flush() {
		return Draw::flush();
	}

	protected function formatStyle( $style = null ) {
		switch ( $style ) {
			case 'black':
			$style = Ansi::color('black');
			break;
			case 'red':
			$style = Ansi::color('red');
			break;
			case 'green':
			$style = Ansi::color('green');
			break;
			case 'yellow':
			$style = Ansi::color('yellow');
			break;
			case 'blue':
			$style = Ansi::color('blue');
			break;
			case 'magenta':
			$style = Ansi::color('magenta');
			break;
			case 'cyan':
			$style = Ansi::color('cyan');
			break;
			case 'white':
			$style = Ansi::color('white');
			break;
			case 'gray':
			$style = Ansi::color('cyan');
			break;
			case 'default':
			default:
			$style = Ansi::color('default');
			break;
		}

		return $style;
	}

	protected function displayFormatted($data, $type = null, $style = null) {
		switch ( $type ) {
			case 'color':
				Draw::colorize( $data, $style );
				break;
			case 'error':
				Draw::colorize( $data, 'red' );
				break;
			case 'warning':
				Draw::colorize( $data, 'yellow' );
				break;
			case 'success':
				Draw::colorize( $data, 'green' );
				break;
			case 'info':
				Draw::colorize( $data, 'blue' );
				break;
			case 'highlight':
				Draw::highlight( $data );
				break;
			case 'underline':
				Draw::underline( $data );
				break;
			case 'bold':
				Draw::bold( $data );
				break;
			case 'italic':
				Draw::italic( $data );
				break;
			default:
				Draw::display( $data );
				break;
		}
	}

	public function getTerminalSize(): array
	{
		return Draw::getTerminalSize();
	}

	public function init() {

	}

	public function update() {
		Draw::update();
	}

	public function draw() {
		Draw::draw();
	}

	public function print() {
		Draw::print();
	}

	public function clear() {
		Draw::clear();
	}

	public function clearScreen() {
		Draw::clearScreen();
	}
}