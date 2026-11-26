<?php

MLSetting::gi()->get('configuration');//throws exception if not exists
MLSetting::gi()->add('configuration', array(
    'orderimport' => array(
        'fields' => array(
            array(
                'name' => 'general.order.invoice',
                'type' => 'bool',
                'default' => 1
            ),
            array(
                'name' => 'general.order.shipping',
                'type' => 'bool',
                'default' => 1
            ),
        ),
    )
), true);