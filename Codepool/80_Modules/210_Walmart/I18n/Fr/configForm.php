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

MLI18n::gi()->walmart_config_account_title = 'Compte';
MLI18n::gi()->add('walmart_config_account', array(
    'field' => array(
        'oauth.token' => array('label' => 'Connexion Walmart'),
        'lang' => array('label' => 'Langue'),
    ),
), false);
MLI18n::gi()->walmart_config_prepare_title = 'Préparer';
MLI18n::gi()->walmart_config_pricestock_title = 'Prix et stock';
MLI18n::gi()->walmart_config_order_title = 'Commandes';
// Config-tab field labels resolve from this namespace, not from formfields_walmart
// (a flat formfields key carries no ['label'], so the form falls through to here).
MLI18n::gi()->add('walmart_config_order', array(
    'field' => array(
        'orderstatus.open' => array(
            'label' => 'Statut de commande (Boutique)',
            'help' => '<p>Le statut qu\'une commande Walmart importée reçoit dans votre boutique.</p><p>Walmart a déjà encaissé le paiement, la commande peut donc être expédiée.</p><p>WooCommerce : une commande payée ne peut pas rester "En attente de paiement" - une commande importée avec ce statut reçoit "En cours".</p>',
        ),
        'orderimport.paymentmethod' => array(
            'label' => 'Mode de paiement des commandes',
            'help' => '<p>Le mode de paiement que reçoivent dans votre boutique les commandes Walmart importées : un mode de paiement de votre boutique ou un nom libre (par défaut : "Walmart").</p><p>Walmart a déjà encaissé le paiement. Le mode de paiement figure sur les factures et lorsque la commande est modifiée plus tard dans la boutique ou un ERP.</p>',
        ),
        'orderimport.shippingmethod' => array(
            'label' => 'Mode de livraison des commandes',
            'help' => '<p>Le mode de livraison que reçoivent dans votre boutique les commandes Walmart importées : un mode de livraison de votre boutique ou un nom libre (par défaut : "Walmart").</p><p>Il figure sur les factures et les bons de livraison et lorsque la commande est modifiée plus tard dans la boutique ou un ERP. Le transporteur communiqué à Walmart est défini par "Transporteur" dans la synchronisation du statut de commande.</p>',
        ),
        'orderimport.walmartpromotionsdiscount' => array(
            'label' => 'Promotion Walmart',
            'help' => '<p>Si un produit est vendu sur Walmart avec une remise - un coupon financ&eacute; par Walmart ou une remise que vous financez vous-m&ecirc;me (remise vendeur) -, magnalister en tient compte lors de l\'importation de la commande :</p>
                <p>Dans le cadre de l\'importation de la commande, la remise Walmart et la remise vendeur sont enregistr&eacute;es dans la boutique en ligne en tant que positions de produit distinctes.</p>
                <p>Pour cela, magnalister cr&eacute;e la position de commande avec le num&eacute;ro d\'article pr&eacute;d&eacute;fini (SKU), qui est enregistr&eacute; ici dans le champ de saisie de droite. Par d&eacute;faut, nous avons pr&eacute;d&eacute;fini les SKU suivants :</p>
                <ul>
                    <li>Remise Walmart : "__WALMART_COUPON__"</li>
                    <li>Remise vendeur : "__WALMART_DISCOUNT__"</li>
                </ul>
                <p>Vous pouvez &agrave; tout moment remplacer ces SKU et enregistrer vos propres d&eacute;signations.</p>
                <p><strong>Remarque importante</strong> : lors de l\'attribution de vos propres SKU, assurez-vous qu\'ils ne sont pas identiques aux SKU des produits existants de la boutique, sinon le stock de ces produits sera involontairement r&eacute;duit lors de l\'importation de la commande d\'une promotion.</p>',
        ),
        'orderimport.walmartpromotionsdiscount.walmart_sku' => array(
            'label' => 'R&eacute;f&eacute;rence pour remise Walmart',
        ),
        'orderimport.walmartpromotionsdiscount.seller_sku' => array(
            'label' => 'R&eacute;f&eacute;rence pour remise vendeur',
        ),
    ),
), false);

// Price & Stock tab: the shared price fields (formgroups__genericprice) read these per-module
// keys - Otto and Temu define their own. Without them the tab showed "MLI18n: missing value"
// for the price row and another marketplace's name in the decimal-amount help.
MLI18n::gi()->{'formfields__price__label'} = 'Prix';
MLI18n::gi()->{'formfields__price__help'} = 'Indiquez une majoration ou une réduction du prix, en pourcentage ou en montant fixe. Pour une réduction, ajoutez un signe moins devant la valeur.';
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = 'Décimale après la virgule';
MLI18n::gi()->{'formfields__price.signal__hint'} = 'Décimale après la virgule';
MLI18n::gi()->{'formfields__price.signal__help'} = 'Cette zone de texte sera utilisée dans les transmissions de données vers Walmart (prix après la virgule).<br/><br/><strong>Par exemple :</strong><br/>Valeur dans la zone de texte : 99<br/>Prix d\'origine : 5.58<br/>Prix final : 5.99<br/><br/>La fonction aide en particulier pour les majorations ou les rabais en pourcentage sur les prix.<br/>Laissez le champ vide si vous ne souhaitez pas transmettre de décimales.<br/>Le format d\'entrée est un nombre entier de 2 chiffres maximum.';
