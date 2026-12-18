<?php

namespace BlueFission\Cli\Output\Traits;	

trait Renders {

	public function __toString()
	{
		return $this->render();
	}
}