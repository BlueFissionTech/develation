<?php

namespace BlueFission\Services;

use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Obj;
use BlueFission\Val;

class Credentials extends Obj
{
    use Configurable;

    /**
     * Error message for an empty username
     */
    public const FAILED_USERNAME_EMPTY = 'Username cannot be empty';

    /**
     * Error message for an empty password
     */
    public const FAILED_PASSWORD_EMPTY = 'Password cannot be empty';

    /**
     * The data containing the username and password
     *
     * @var array
     */
    protected $_data = [
        'username' => '',
        'password' => '',
    ];

    public function __construct()
    {
        parent::__construct(data: [
            'username' => '',
            'password' => '',
        ]);
        $this->initializeConfigurable();
    }

    /**
     * Validates the username and password
     *
     * @return bool
     */
    public function validate()
    {
        $valid = false;

        if (Val::isEmpty($this->field('username'))) {
            $this->status(self::FAILED_USERNAME_EMPTY);
        } elseif (Val::isEmpty($this->field('password'))) {
            $this->status(self::FAILED_PASSWORD_EMPTY);
        } else {
            $valid = true;
        }

        if ($valid == true) {
            $this->dispatch(Event::SUCCESS);
        }

        return $valid;
    }
}
