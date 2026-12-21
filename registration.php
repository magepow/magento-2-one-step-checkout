<?php
/**
 * Copyright © 2020 Magepow. All rights reserved.
 * See LICENSE for license details.
 */
declare(strict_types=1);

use Magento\Framework\Component\ComponentRegistrar;

ComponentRegistrar::register(
    ComponentRegistrar::MODULE,
    'Magepow_OnestepCheckout',
    __DIR__
);
