<?php

namespace BlueFission\Cli\Output\Support;

interface IDisplayDriver {
	public function handle( $data, $type = null, $style = null );
	public function send( $data );
}