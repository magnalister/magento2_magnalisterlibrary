<?php
/*
 * 888888ba                 dP  .88888.                    dP
 * 88    `8b                88 d8'   `88                   88
 * 88aaaa8P' .d8888b. .d888b88 88        .d8888b. .d8888b. 88  .dP  .d8888b.
 * 88   `8b. 88ooood8 88'  `88 88   YP88 88ooood8 88'  `"" 88888"   88'  `88
 * 88     88 88.  ... 88.  .88 Y8.   .88 88.  ... 88.  ... 88  `8b. 88.  .88
 * dP     dP `88888P' `88888P8  `88888'  `88888P' `88888P' dP   `YP `88888P'
 *
 *                          m a g n a l i s t e r
 *                                      boost your Online-Shop
 *
 * -----------------------------------------------------------------------------
 * (c) 2010 - 2026 RedGecko GmbH -- http://www.redgecko.de
 *     Released under the MIT License (Expat)
 * -----------------------------------------------------------------------------
 */
// "Walmart Promotion": one labelled item number field per discount line (same layout as Temu's)
?>
<table style="width:100%;">
    <?php
    foreach ($aField['subfields'] as $aCurrentField) {
        ?>
        <tr>
            <td style="border:none; width:15%; vertical-align:middle"><?php echo $aCurrentField['i18n']['label']; ?>:</td>
            <td style="border:none; width:85%"><?php $this->includeType($aCurrentField); ?></td>
        </tr>
        <?php
    }
    ?>
</table>
