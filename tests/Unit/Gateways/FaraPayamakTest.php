<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\FaraPayamak;

class FaraPayamakTest extends PayamakPanelTestCase
{
    protected function gateway(): FaraPayamak
    {
        return new FaraPayamak('user', '30001234', 'password');
    }
}
