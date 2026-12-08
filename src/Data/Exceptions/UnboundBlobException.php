<?php

namespace BlueFission\\Data\\Exceptions;

/** A persistence operation was requested from a buffer-only IBlob. */
class UnboundBlobException extends \\LogicException
{
}
