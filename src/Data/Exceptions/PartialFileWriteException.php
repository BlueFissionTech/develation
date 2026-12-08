<?php

namespace BlueFission\\Data\\Exceptions;

/** A write did not complete with the full requested byte sequence. */
class PartialFileWriteException extends FilePersistenceException
{
}
