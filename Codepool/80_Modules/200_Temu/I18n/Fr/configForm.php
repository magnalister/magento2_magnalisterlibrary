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

MLI18n::gi()->temu_config_account_title = 'Donn&eacute;es d\'acc&egrave;s';
MLI18n::gi()->add('temu_config_account', array(
    'legend' => array(
        'account' => 'Donn&eacute;es d\'acc&egrave;s',
        'tabident' => 'Tab',
    ),
    'field' => array(
        'tabident' => array(
            'label' => '{#i18n:ML_LABEL_TAB_IDENT#}',
            'help' => '{#i18n:ML_TEXT_TAB_IDENT#}'
        ),
        'oauth.token' => array(
            'label' => 'Acc&egrave;s Temu',
            'help' => '
                <p>Cliquez sur le bouton pour connecter votre compte vendeur Temu &agrave; magnalister.</p>
                <p>Vous serez redirig&eacute; vers le Temu Seller Central o&ugrave; vous pourrez autoriser magnalister &agrave; acc&eacute;der &agrave; votre compte vendeur.</p>
                <strong>Important :</strong>
                <ul>
                    <li>S&eacute;lectionnez votre r&eacute;gion/pays avant la connexion - cela d&eacute;termine le point de terminaison de l\'API et la devise</li>
                    <li>Vous devez &ecirc;tre enregistr&eacute; en tant que vendeur Temu avant de vous connecter</li>
                    <li>L\'autorisation est valable un an et sera automatiquement renouvel&eacute;e</li>
                </ul>
                <p><strong>Statut de la connexion :</strong></p>
                <ul>
                    <li><span style="color: green;">Vert</span> = Connect&eacute; avec succ&egrave;s</li>
                    <li><span style="color: orange;">Orange</span> = Jeton bient&ocirc;t expir&eacute; - veuillez vous reconnecter</li>
                    <li><span style="color: red;">Rouge</span> = Jeton expir&eacute; - reconnexion requise</li>
                </ul>
            ',
        ),
    ),
), false);
MLI18n::gi()->add('temu_config_prepare__field__vat', array(
    'label' => 'TVA',
    'help' => 'Vous devez avoir au moins une TVA d&eacute;finie dans le syst&egrave;me de la boutique',
    'hint' => '',
    'matching' => array(
        'titlesrc' => 'Classes de taxe de la boutique',
        'titledst' => 'Codes de taxe Temu',
    )
));
MLI18n::gi()->temu_config_account_prepare = 'Pr&eacute;paration des articles';
MLI18n::gi()->add('temu_config_prepare', array(
    'legend' => array(
        'prepare' => 'Pr&eacute;paration des articles',
        'pictures' => 'Param&egrave;tres des images',
        'shipping' => 'Livraison',
        'upload' => 'Mise en ligne des articles',
    ),
    'field' => array(
        'freightforwarding' => array(
            'label' => 'Livraison par transporteur',
            'help' => '',
        ),
        'processingtime' => array(
            'label' => 'D&eacute;lai de traitement',
            'help' => 'Indiquez ici combien de jours ouvrables s\'&eacute;coulent entre la commande du client et la r&eacute;ception du colis',
        ),
        'shippingtype' => array(
            'label' => 'Type de livraison',
            'help' => 'Indiquez le type de livraison. Valeurs disponibles : PARCEL et FORWARDER',
        ),
    )
), false);

MLI18n::gi()->temu_config_account_sync = 'Prix et stock';
MLI18n::gi()->temu_config_account_orderimport = 'Commandes';
MLI18n::gi()->temu_config_account_fulfillment = 'Fulfillment';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_title = 'Cl&eacute; de suivi du retour';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group'} = 'Champs de texte libre';
MLI18n::gi()->{'temu_config_free_text_attributes_opt_group_value'} = 'Associer au champ de texte libre magnalister pour une commande sp&eacute;cifique';
MLI18n::gi()->temu_config_account_orderimport_returntrackingkey_info = 'Pour le service de livraison standard, la "Cl&eacute; de suivi du retour" est un champ obligatoire sur le marketplace Temu. &Eacute;tant donn&eacute; que le syst&egrave;me de la boutique ne propose pas ce type de champ en option standard, nous devons l\'associer &agrave; un champ personnalis&eacute;.';

MLI18n::gi()->{'temu_config_carrier_option_group_marketplace_carrier'} = 'S&eacute;lectionnez le transporteur pris en charge par le marketplace :';
MLI18n::gi()->{'temu_config_carrier_option_group_additional_option'} = 'Option suppl&eacute;mentaire :';
MLI18n::gi()->{'temu_config_carrier_option_matching_option'} = 'Associer le transporteur pris en charge par le marketplace aux transporteurs d&eacute;finis dans le syst&egrave;me de la boutique';
MLI18n::gi()->{'temu_config_carrier_matching_title_marketplace_carrier'} = 'Transporteurs pris en charge par le marketplace';
MLI18n::gi()->{'temu_config_carrier_matching_title_shop_carrier'} = 'Transporteurs d&eacute;finis dans le syst&egrave;me de la boutique (module de livraison)';

MLI18n::gi()->{'formgroups_legend_quantity'} = 'Stock';
MLI18n::gi()->{'formfields__price__label'} = 'Prix';

// added labels because of warning on WooCommerce
MLI18n::gi()->{'formfields__price.addkind__label'} = '';
MLI18n::gi()->{'formfields__price.factor__label'} = '';
MLI18n::gi()->{'formfields__price.signal__label'} = '';

MLI18n::gi()->{'formfields__price__hint'} = '<span style="color: red">La majoration de livraison s&eacute;lectionn&eacute;e dans "Pr&eacute;paration des articles" est ajout&eacute;e au prix d&eacute;fini ici</span>';
MLI18n::gi()->{'formfields__price__help'} = 'Saisissez une majoration ou une remise en pourcentage ou en prix fixe. Remise avec un signe moins devant.<br><br><span style="color: red">La majoration de livraison s&eacute;lectionn&eacute;e dans "Pr&eacute;paration des articles" est ajout&eacute;e au prix d&eacute;fini ici</span>';
MLI18n::gi()->{'formfields__stocksync.tomarketplace__help'} = '
            Remarque : Temu ne prend en charge que "disponible" et "non disponible" pour vos offres.<br />
            <br />
            Stock boutique &gt; 0 = disponible sur {#i18n:sModuleNameTemu#}<br />
            Stock boutique &lt; 1 = non disponible sur {#i18n:sModuleNameTemu#}<br />
            <br />
            <br />
            Fonction :<br />
            Synchronisation automatique par CronJob (recommand&eacute;)<br />
            <br />
            <br />
            La fonction "Synchronisation automatique par CronJob" v&eacute;rifie le stock de la boutique toutes les 4 heures*<br />
            <br />
            <br />
            Gr&acirc;ce &agrave; cette proc&eacute;dure, les valeurs de la base de donn&eacute;es sont v&eacute;rifi&eacute;es pour d&eacute;tecter les modifications. Les nouvelles donn&eacute;es seront transmises, m&ecirc;me si les modifications ont &eacute;t&eacute; effectu&eacute;es par un syst&egrave;me de gestion des stocks.<br />
            <br />
            Vous pouvez synchroniser manuellement les modifications de stock en cliquant sur le bouton correspondant dans l\'en-t&ecirc;te de magnalister, &agrave; c&ocirc;t&eacute; du logo de la fourmi.<br />
            <br />
            De plus, vous pouvez synchroniser les modifications de stock en configurant votre propre cronjob vers le lien de boutique suivant :<br />
            <i>{#setting:sSyncInventoryUrl#}</i><br />
            <br />
            Les appels de cronjob propres d&eacute;passant un quart d\'heure seront bloqu&eacute;s.<br />
            <br />
            <br />
            Remarque : la valeur de configuration "Configuration" &rarr; "Pr&eacute;r&eacute;glages" ...<br />
            <br />
            &rarr; "Limite de commandes pour un jour" et<br />
            &rarr; "Stock de la boutique"<br />
            seront pris en compte.
';

MLI18n::gi()->add('temu_config_order', array(
    'legend' => array(
        'orderimport' => 'Param&egrave;tres de base des commandes',
        'mwst' => 'TVA',
        'orderstatusimport' => 'Statut de la commande : Importation (Marketplace vers Boutique)',
        'orderstatus' => 'Statut de la commande : Synchronisation (Boutique vers Marketplace)',
        'paymentandshipping' => 'Service de paiement et de livraison des commandes',
    ),
    'field' => array(
        'importactive' => array(
            'label' => 'Activer l\'importation',
        ),
        'orderimport.blacklisting' => array(
            'label' => 'Supprimer les e-mails clients',
            'help' => 'Activez cette option pour emp&ecirc;cher votre boutique d\'envoyer des e-mails de confirmation de commande et de notification d\'exp&eacute;dition aux clients Temu. Recommand&eacute; pour &eacute;viter les notifications en double, Temu g&eacute;rant toute la communication avec les clients.',
        ),
        'orderimport.temupromotionsdiscount' => array(
            'label' => 'Promotion Temu',
            'help' => '<p>Dans Temu Seller Center, vous avez la possibilit&eacute; de cr&eacute;er des promotions sous forme de remises Temu ou de remises vendeur. Si un produit est vendu sur Temu avec une remise correspondante, magnalister en tient compte lors de l\'importation de la commande :</p>
                <p>Dans le cadre de l\'importation de la commande, la remise Temu et la remise vendeur sont enregistr&eacute;es dans la boutique en ligne en tant que positions de produit distinctes.</p>
                <p>Pour cela, magnalister cr&eacute;e la position de commande avec le num&eacute;ro d\'article pr&eacute;d&eacute;fini (SKU), qui est enregistr&eacute; ici dans le champ de saisie de droite. Par d&eacute;faut, nous avons pr&eacute;d&eacute;fini les SKU suivants :</p>
                <ul>
                    <li>Remise Temu : "__TEMU_DISCOUNT__"</li>
                    <li>Remise vendeur : "__SELLER_DISCOUNT__"</li>
                </ul>
                <p>Vous pouvez &agrave; tout moment remplacer ces SKU et enregistrer vos propres d&eacute;signations.</p>
                <p><strong>Remarque importante</strong> : lors de l\'attribution de vos propres SKU, assurez-vous qu\'ils ne sont pas identiques aux SKU des produits existants de la boutique, sinon le stock de ces produits sera involontairement r&eacute;duit lors de l\'importation de la commande d\'une promotion.</p>',
        ),
        'orderimport.temupromotionsdiscount.temu_sku' => array(
            'label' => 'R&eacute;f&eacute;rence pour remise Temu',
        ),
        'orderimport.temupromotionsdiscount.seller_sku' => array(
            'label' => 'R&eacute;f&eacute;rence pour remise vendeur',
        ),
        'orderstatus.temu.usebuyshipping' => array(
            'label' => 'Utiliser Buy Shipping lorsque Temu l\'attribue',
            'help'  => 'Temu attribue automatiquement un type d\'ex&eacute;cution &agrave; chaque commande : <b>Buy Shipping</b> ou <b>Self-Fulfilled</b>.<br><br>Si cette option est <b>coch&eacute;e</b>, magnalister traite chaque commande selon le type d\'ex&eacute;cution attribu&eacute; par Temu. Pour les commandes Buy Shipping, Temu g&eacute;n&egrave;re l\'&eacute;tiquette de livraison en utilisant ses <b>tarifs de transport n&eacute;goci&eacute;s, g&eacute;n&eacute;ralement moins chers que l\'achat de l\'&eacute;tiquette par vos propres moyens</b>. Vous pouvez acheter l\'&eacute;tiquette directement dans magnalister via l\'onglet <b>{#i18n:ML_Temu_Shippinglabel#}</b>, ou dans le Temu Seller Center. Les frais d\'&eacute;tiquette sont factur&eacute;s au compte Temu du vendeur.<br><br>Si cette option est <b>non coch&eacute;e</b> (par d&eacute;faut), magnalister force toutes les commandes en exp&eacute;dition autonome, ind&eacute;pendamment de l\'attribution de Temu. Vous devez fournir votre propre num&eacute;ro de suivi et transporteur pour chaque commande, et organiser (et payer) la livraison en dehors de Temu.',
        ),
        'orderstatus.temu.buyshipping.weight' => array(
            'label' => 'Poids du colis par d&eacute;faut',
            'help' => 'Poids par d&eacute;faut pour l\'achat de l\'&eacute;tiquette Buy Shipping. Saisissez la valeur du poids et s&eacute;lectionnez l\'unit&eacute;.',
        ),
        'orderstatus.temu.buyshipping.weightunit' => array(
            'label' => 'Unit&eacute;',
        ),
        'orderstatus.temu.buyshipping.weightamount' => array(
            'label' => 'Poids',
        ),
        'orderstatus.temu.buyshipping.dimensions' => array(
            'label' => 'Dimensions du colis par d&eacute;faut (L &times; l &times; H)',
            'help' => 'Dimensions du colis par d&eacute;faut (Longueur &times; Largeur &times; Hauteur) pour l\'achat de l\'&eacute;tiquette Buy Shipping.',
        ),
        'orderstatus.temu.buyshipping.length' => array(
            'label' => 'Longueur',
        ),
        'orderstatus.temu.buyshipping.width' => array(
            'label' => 'Largeur',
        ),
        'orderstatus.temu.buyshipping.height' => array(
            'label' => 'Hauteur',
        ),
        'orderstatus.temu.buyshipping.dimensionunit' => array(
            'label' => 'Unit&eacute;',
        ),
        'orderstatus.temu.buyshipping.shiplater' => array(
            'label' => 'Exp&eacute;dier plus tard',
            'help' => 'Lorsque cette option est activ&eacute;e, l\'&eacute;tiquette de livraison est achet&eacute;e mais le colis n\'est pas imm&eacute;diatement marqu&eacute; comme exp&eacute;di&eacute;. Vous devez confirmer l\'exp&eacute;dition s&eacute;par&eacute;ment. Si elle n\'est pas confirm&eacute;e, Temu confirme automatiquement apr&egrave;s 48 heures.',
        ),
        'orderstatus.temu.buyshipping.logisticstype' => array(
            'label' => 'Type de logistique pr&eacute;f&eacute;r&eacute;',
            'help' => 'S&eacute;lectionnez le type de service logistique pr&eacute;f&eacute;r&eacute; pour les commandes Buy Shipping.',
        ),
        'orderstatus.temu.warehouseid' => array(
            'label' => 'ID de l\'entrep&ocirc;t',
            'help' => 'S&eacute;lectionnez l\'entrep&ocirc;t Temu &agrave; utiliser pour les confirmations d\'exp&eacute;dition. Cet ID d\'entrep&ocirc;t sera envoy&eacute; avec chaque confirmation d\'exp&eacute;dition &agrave; Temu.',
        ),
    )
));

MLI18n::gi()->{'temu_config_order__legend__orderstatusimport'} = 'Statut de la commande : Importation (Marketplace vers Boutique)';
MLI18n::gi()->{'temu_config_order__legend__paymentandshipping'} = 'Service de paiement et de livraison des commandes';
MLI18n::gi()->{'temu_config_order__legend__orderstatus'} = 'Statut de la commande : Synchronisation (Boutique vers Marketplace)';

MLI18n::gi()->{'formgroups_temu__orderstatusimport'} = 'Statut de la commande : Importation (Marketplace vers Boutique)';
MLI18n::gi()->{'formgroups_temu__paymentandshipping'} = 'Service de paiement et de livraison des commandes';
MLI18n::gi()->{'formgroups_temu__orderstatus'} = 'Statut de la commande : Synchronisation (Boutique vers Marketplace)';
MLI18n::gi()->{'formgroups_temu__fulfillment'} = 'Utiliser Buy Shipping';
MLI18n::gi()->{'formgroups_temu__shipment_general'} = 'Param&egrave;tres g&eacute;n&eacute;raux de livraison';
MLI18n::gi()->{'formgroups_temu__selffulfilled_settings'} = 'Param&egrave;tres d\'exp&eacute;dition autonome';
MLI18n::gi()->{'formgroups_temu__buyshipping_defaults'} = 'Param&egrave;tres par d&eacute;faut Buy Shipping';
MLI18n::gi()->{'sTemu_automatically'} = '-- attribuer automatiquement --';

MLI18n::gi()->{'temu_config_matching_options'} = 'Options d\'association';
MLI18n::gi()->{'temu_config_matching_shop_values'} = 'Valeurs de la boutique';
MLI18n::gi()->{'temu_config_matching_temu_values'} = 'Valeurs Temu';

/*----- Remove below -------*/
MLI18n::gi()->temu_config_general_autosync = 'Synchronisation automatique par CronJob (recommand&eacute;)';
MLI18n::gi()->temu_config_general_nosync = 'Pas de synchronisation';
MLI18n::gi()->temu_config_account_price = 'Calcul du prix';
MLI18n::gi()->temu_config_account_emailtemplate = 'Mod&egrave;le d\'e-mail promotionnel';
MLI18n::gi()->temu_config_account_producttemplate = 'Mod&egrave;le de produit';
MLI18n::gi()->temu_configform_orderstatus_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_sync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_stocksync_values = array(
    'rel' => 'La commande r&eacute;duit le stock de la boutique (recommand&eacute;)',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricesync_values = array(
    'auto' => '{#i18n:temu_config_general_autosync#}',
    'no' => '{#i18n:temu_config_general_nosync#}',
);
MLI18n::gi()->temu_configform_pricaandstock_deliverytime = 'Pas de correspondance';
MLI18n::gi()->temu_configform_orderstatus_cancelreason = array(
    '1' => 'Rupture de stock',
    '2' => 'Remboursement group&eacute; suspect&eacute;',
    '3' => 'Adresse incorrecte',
);
MLI18n::gi()->temu_configform_orderimport_payment_values = array(
    'textfield' => array(
        'title' => 'Depuis le champ de texte',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Utiliser le mode de paiement de {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_configform_orderimport_shipping_values = array(
    'textfield' => array(
        'title' => 'Depuis le champ de texte',
        'textoption' => true
    ),
    'matching' => array(
        'title' => 'Utiliser le mode de livraison de {#setting:currentMarketplaceName#}',
    ),
);

MLI18n::gi()->temu_config_sync_inventory_import = array(
    'true' => 'Oui',
    'false' => 'Non'
);

MLI18n::gi()->temu_config_account_emailtemplate_sender = 'Boutique exemple';
MLI18n::gi()->temu_config_account_emailtemplate_sender_email = 'example@onlineshop.com';
MLI18n::gi()->temu_config_account_emailtemplate_subject = 'Votre commande chez #SHOPURL#';
MLI18n::gi()->temu_config_producttemplate_content = '<p>#TITLE#</p>'.
    '<p>#ARTNR#</p>'.
    '<p>#SHORTDESCRIPTION#</p>'.
    '<p>#PICTURE1#</p>'.
    '<p>#PICTURE2#</p>'.
    '<p>#PICTURE3#</p>'.
    '<p>#DESCRIPTION#</p>';
MLI18n::gi()->temu_config_emailtemplate_content = '
 <style><!--
body {
    font: 12px sans-serif;
}
table.ordersummary {
	width: 100%;
	border: 1px solid #e8e8e8;
}
table.ordersummary td {
	padding: 3px 5px;
}
table.ordersummary thead td {
	background: #cfcfcf;
	color: #000;
	font-weight: bold;
	text-align: center;
}
table.ordersummary thead td.name {
	text-align: left;
}
table.ordersummary tbody tr.even td {
	background: #e8e8e8;
	color: #000;
}
table.ordersummary tbody tr.odd td {
	background: #f8f8f8;
	color: #000;
}
table.ordersummary td.price,
table.ordersummary td.fprice {
	text-align: right;
	white-space: nowrap;
}
table.ordersummary tbody td.qty {
	text-align: center;
}
--></style>
<p>Bonjour #FIRSTNAME# #LASTNAME#,</p>
<p>Merci pour votre commande ! Vous avez command&eacute; les articles suivants dans notre boutique via #MARKETPLACE# :</p>
#ORDERSUMMARY#
<p>Frais de livraison en sus le cas &eacute;ch&eacute;ant.</p>
<p>&nbsp;</p>
<p>Cordialement,</p>
<p>L\'&eacute;quipe de la boutique en ligne</p>';

// ==================== P11: Shipping Settings ====================

MLI18n::gi()->{'formgroups_temu__shipping'} = 'Param&egrave;tres de livraison';

MLI18n::gi()->add('temu_config_prepare__field__upload.costtemplateid', array(
    'label' => 'Mod&egrave;le de frais de livraison',
    'help' => 'S&eacute;lectionnez le mod&egrave;le de frais de livraison &agrave; utiliser pour les mises en ligne de produits. Les mod&egrave;les sont g&eacute;r&eacute;s dans votre Temu Seller Center.',
));

MLI18n::gi()->add('temu_config_prepare__field__upload.shipmentlimitday', array(
    'label' => 'D&eacute;lai d\'exp&eacute;dition (jours)',
    'help' => 'Nombre maximum de jours entre la passation de la commande et l\'exp&eacute;dition. 0 = jour m&ecirc;me, 1 = jour suivant, 2 = sous 2 jours.',
));

MLI18n::gi()->{'temu_config_upload_shipmentlimitday_0'} = 'Jour m&ecirc;me (0 jours)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_1'} = 'Jour suivant (1 jour)';
MLI18n::gi()->{'temu_config_upload_shipmentlimitday_2'} = 'Sous 2 jours';

MLI18n::gi()->add('temu_config_priceandstock__field__price.alignvariants', array(
    'label' => 'Aligner les prix des variantes d\'une couleur',
    'help' => 'Pour les v&ecirc;tements, Temu exige que toutes les tailles d\'une couleur aient le m&ecirc;me prix ; sinon, Temu refuse l\'envoi (erreur 150010086). Ce param&egrave;tre donne un prix unique &agrave; toutes les tailles d\'une couleur sur Temu. Les prix de votre boutique ne changent pas.<br><br><b>D&eacute;sactiv&eacute;</b> : chaque taille garde son propre prix.<br><b>Prix le plus &eacute;lev&eacute; de la couleur</b> : toutes les tailles re&ccedil;oivent le prix le plus &eacute;lev&eacute; de leur couleur. Les tailles moins ch&egrave;res deviennent plus ch&egrave;res, &eacute;ventuellement au-dessus d\'un PVC associ&eacute; ou du prix sugg&eacute;r&eacute; par Temu.<br><b>Prix le plus bas de la couleur</b> : toutes les tailles re&ccedil;oivent le prix le plus bas de leur couleur. Les tailles plus ch&egrave;res deviennent moins ch&egrave;res, ce qui r&eacute;duit votre marge.<br>Exemple : rouge S 80 &euro;, M 85 &euro;, L 95 &euro; &rarr; le plus &eacute;lev&eacute; : 95 &euro; pour les trois ; le plus bas : 80 &euro; pour les trois.<br><br>Seuls les produits pr&eacute;par&eacute;s dans une cat&eacute;gorie de v&ecirc;tements sont concern&eacute;s ; pr&eacute;parez toutes les variantes d\'un produit dans la m&ecirc;me cat&eacute;gorie. Le prix le plus &eacute;lev&eacute; ou le plus bas est pris parmi les tailles de la couleur qui sont sur Temu ou en cours d\'envoi.<br><br>Les prix sont align&eacute;s lors de l\'envoi et de la synchronisation des prix ; activer ou modifier ce param&egrave;tre met donc &agrave; jour vos offres sur Temu &agrave; la prochaine synchronisation des prix.',
));

MLI18n::gi()->{'temu_config_price_alignvariants_disabled'} = 'D&eacute;sactiv&eacute;';
MLI18n::gi()->{'temu_config_price_alignvariants_highest'} = 'Prix le plus &eacute;lev&eacute; de la couleur';
MLI18n::gi()->{'temu_config_price_alignvariants_lowest'} = 'Prix le plus bas de la couleur';

MLI18n::gi()->{'temu_pricealign_badge'} = 'Prix de la couleur {#price#} ({#mode#})';
MLI18n::gi()->{'temu_pricealign_mode_highest'} = 'le plus &eacute;lev&eacute; de la couleur';
MLI18n::gi()->{'temu_pricealign_mode_lowest'} = 'le plus bas de la couleur';
MLI18n::gi()->{'temu_pricealign_checkin_marker'} = 'Prix de la couleur ({#mode#}) : cette taille est envoy&eacute;e au m&ecirc;me prix que les autres tailles de sa couleur.';
MLI18n::gi()->{'temu_pricealign_upload_mixed_categories'} = 'Les prix par couleur du produit {#product#} n\'ont pas &eacute;t&eacute; align&eacute;s : ses variantes sont pr&eacute;par&eacute;es en partie dans des cat&eacute;gories de v&ecirc;tements et en partie dans d\'autres cat&eacute;gories. Pr&eacute;parez tout le produit dans une seule cat&eacute;gorie.';

MLI18n::gi()->{'formfields__importactive__hint'} = '';

// Shipping Label Status (Order Details) — FEAT-019-P05
MLI18n::gi()->{'ShippingLabel'} = '&Eacute;tiquette de livraison';
MLI18n::gi()->{'temu_order_label_pending'} = 'En attente de Temu...';
MLI18n::gi()->{'temu_order_label_creating'} = 'En cours de g&eacute;n&eacute;ration...';
MLI18n::gi()->{'temu_order_label_ready'} = 'Pr&eacute;paration du t&eacute;l&eacute;chargement...';
MLI18n::gi()->{'temu_order_label_cached'} = 'T&eacute;l&eacute;charger l\'&eacute;tiquette de livraison';
MLI18n::gi()->{'temu_order_label_error'} = 'Erreur';

// Mandatory fulfillment configuration for order status sync
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_CARRIER_REQUIRED = 'La synchronisation du statut des commandes est active : veuillez sélectionner un transporteur (obligatoire dans tous les modes d\'expédition). Sans transporteur, aucune confirmation d\'expédition ne peut être transmise à Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_REQUIRED = 'La synchronisation du statut des commandes est active : veuillez sélectionner un entrepôt. Sans entrepôt, aucune confirmation d\'expédition ne peut être transmise à Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_UNAVAILABLE = 'La liste des entrepôts Temu n\'a pas pu être chargée, aucune sélection n\'est donc possible. Veuillez vérifier la connexion à votre compte Temu et recharger la page. Tant qu\'aucun entrepôt n\'est sélectionné, aucune confirmation d\'expédition n\'est transmise à Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_WAREHOUSE_NONE_IN_ACCOUNT = 'Aucun entrepôt n\'est enregistré dans ce compte Temu. Veuillez d\'abord en créer un dans le Temu Seller Center ; vous pourrez ensuite le sélectionner ici. Tant qu\'aucun entrepôt n\'est sélectionné, aucune confirmation d\'expédition n\'est transmise à Temu.';
MLI18n::gi()->ML_TEMU_CONFIG_ORDERSTATUS_LOGISTICSTYPE_REQUIRED = 'La synchronisation du statut des commandes est active avec Buy Shipping : veuillez sélectionner un type logistique. Sans celui-ci, aucune confirmation d\'expédition ne peut être transmise à Temu.';
