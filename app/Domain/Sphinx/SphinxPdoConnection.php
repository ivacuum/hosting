<?php

namespace App\Domain\Sphinx;

use Foolz\SphinxQL\Drivers\Pdo\Connection;
use Foolz\SphinxQL\Exception\DatabaseException;
use Illuminate\Database\DetectsLostConnections;

class SphinxPdoConnection extends Connection
{
    use DetectsLostConnections;

    #[\Override]
    public function query($query)
    {
        try {
            return parent::query($query);
        } catch (DatabaseException $e) {
            if ($this->causedByLostConnection($e)) {
                $this->connect();

                return parent::query($query);
            }

            throw $e;
        }
    }
}
