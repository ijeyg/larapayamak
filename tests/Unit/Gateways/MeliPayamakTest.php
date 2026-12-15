<?php

namespace Ijeyg\Larapayamak\Tests\Unit\Gateways;

use Ijeyg\Larapayamak\Gateways\MeliPayamak;

class MeliPayamakTest extends PayamakPanelTestCase
{
    protected function gateway(): MeliPayamak
    {
        return new MeliPayamak('user', '30001234', 'password');
    }
}
