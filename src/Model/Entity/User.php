<?php
declare(strict_types=1);

namespace CakeStart\Model\Entity;

use Cake\ORM\Entity;
use Authentication\PasswordHasher\DefaultPasswordHasher;

class User extends Entity
{
    protected array $_accessible = [
        'username' => true,
        'role_id' => true,
        'password' => true,
        'is_enabled' => true,
        'created' => true,
        'modified' => true,
    ];

    protected array $_hidden = [
        'password',
        'login_key',
    ];

    protected function _setPassword(string $password): string
    {
        return (new DefaultPasswordHasher())->hash($password);
    }
}
