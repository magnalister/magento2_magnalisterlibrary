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

MLI18n::gi()->add('formfields_temu', array(
    'vat' => array(
        'label' => 'TVA',
        'hint' => ''
    ),
    'lang' => array(
        'label' => 'Langue',
        'hint' => ''
    ),
    'imagesize' => array(
        'label' => 'Taille de l\'image',
        'hint' => ''
    ),
    'provider' => array(
        'label' => 'Fournisseur'
    ),
    'prepare_title' => array(
        'label' => 'Titre',
        'hint' => '',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Toujours utiliser la derni&egrave;re version de la boutique en ligne',
            ),
        )
    ),
    'prepare_description' => array(
        'label' => 'Description<span class="bull">•</span>',
        'hint' => 'Description d&eacute;taill&eacute;e et informative du produit avec ses sp&eacute;cifications et propri&eacute;t&eacute;s. Les d&eacute;tails de l\'offre, les informations de livraison ou de boutique telles que les prix, les conditions de livraison, etc. ne sont pas autoris&eacute;s. Veuillez noter qu\'il n\'existe qu\'une seule page de d&eacute;tail produit par produit, partag&eacute;e par tous les vendeurs proposant ce produit. N\'ajoutez pas de liens hypertexte, d\'images ou de vid&eacute;os.<br><br>Peut contenir des &eacute;l&eacute;ments HTML<br><br>Maximum 2&nbsp;000 caract&egrave;res',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Toujours utiliser la derni&egrave;re version de la boutique en ligne',
            ),
        )
    ),
    'prepare_image' => array(
        'label' => 'Images du produit<span class="bull">•</span>',
        'hint' => 'Minimum 1 image de produit requise',
        'optional' => array(
            'checkbox' => array(
                'labelNegativ' => 'Toujours utiliser la derni&egrave;re version de la boutique en ligne',
            ),
        )
    ),
    'processingtime' => array(
        'label' => 'D&eacute;lai de traitement en jours ouvrables',
        'hint' => 'Indiquez ici le nombre de jours ouvrables n&eacute;cessaires pour traiter la commande (de la r&eacute;ception de la commande &agrave; l\'exp&eacute;dition des marchandises).',
    ),
    'shippingtype' => array(
        'label' => 'Type de livraison',
        'help' => 'Indiquez le type de livraison. Valeurs disponibles : PARCEL et FORWARDER',
    ),
    'freightforwarding' => array(
        'label' => 'Livraison par transporteur',
        'hint' => 'Pr&eacute;cisez si votre produit est exp&eacute;di&eacute; par transporteur.',
    ),
    'orderstatus.open' => array(
        'label' => 'Statut de commande (Boutique)',
        'help' => '
            <p>Le statut qu\'une commande Temu import&eacute;e doit automatiquement recevoir dans votre boutique.</p>
            <p>magnalister n\'importe que les commandes Temu pay&eacute;es et pr&ecirc;tes &agrave; &ecirc;tre exp&eacute;di&eacute;es, qui peuvent &ecirc;tre envoy&eacute;es sans risque.</p>
        ',
    ),
    'orderimport.blacklisting' => array(
        'label' => 'Supprimer les e-mails clients',
        'help' => 'Activez cette option pour emp&ecirc;cher votre boutique d\'envoyer des e-mails de confirmation de commande et de notification d\'exp&eacute;dition aux clients Temu. Recommand&eacute; pour &eacute;viter les notifications en double, car Temu g&egrave;re toute la communication avec les clients.',
    ),
    'orderstatus.temu.warehouseid' => array(
        'label' => 'ID de l\'entrep&ocirc;t',
        'help' => 'S&eacute;lectionnez l\'entrep&ocirc;t Temu &agrave; utiliser pour les confirmations d\'exp&eacute;dition. Cet ID d\'entrep&ocirc;t sera envoy&eacute; avec chaque confirmation d\'exp&eacute;dition &agrave; Temu.',
    ),
    'orderimport.paymentstatus' => array(
        'label' => 'Statut du paiement (Boutique)',
        'help' => '<p>Temu ne transmet aucun statut de paiement pour les commandes import&eacute;es.</p>
            <p>Veuillez choisir ici le statut de paiement de la boutique en ligne &agrave; enregistrer dans les d&eacute;tails de la commande pour les commandes Temu import&eacute;es.</p>
            <p>Ce param&egrave;tre est important pour les factures et les bons de livraison, le traitement ult&eacute;rieur de la commande dans la boutique et pour certains ERP.</p>'
    ),
    'orderstatus.canceled' => array(
        'label' => 'Commande annul&eacute;e pour rupture de stock avec',
        'help' => '
                <h3>&#x26A0;&#xFE0F; Remarques importantes sur les annulations Temu : </h3>
                <p><strong>Motifs pris en charge :</strong> Magnalister ne prend actuellement en charge que les annulations pour &laquo; Rupture de stock &raquo;. Pour annuler une commande pour cause de fraude ou d\'adresse incorrecte, veuillez la traiter directement dans votre Temu Seller Center, car Temu exige que vous t&eacute;l&eacute;chargiez des preuves.</p>
                <p><strong>Pr&eacute;requis &laquo; Rupture de stock &raquo; :</strong> Avant d\'annuler ici une commande pour &laquo; Rupture de stock &raquo;, Temu exige que l\'article soit retir&eacute; de votre liste de vente active. Nous pr&eacute;voyons d\'automatiser cela dans une future mise &agrave; jour, mais en attendant, veuillez supprimer manuellement le produit de votre liste de vente Temu avant de cliquer sur Annuler. </p>      '
    ),
    'orderstatus.cancelreason' => array(
        'label' => 'Annuler la commande - Motif',
        'help' => 'Pour annuler une commande sur Temu, un motif doit &ecirc;tre fourni',
    ),
    'orderstatus.shipping' => array(
        'label' => 'Confirmer l\'exp&eacute;dition avec',
        'help' => 'D&eacute;finissez ici le statut de la boutique qui fera passer le statut de commande {#setting:currentMarketplaceName#} &agrave; &laquo; commande exp&eacute;di&eacute;e &raquo;.'
    ),
    'orderstatus.standardshipping' => array(
        'label' => 'Transporteur',
        'hint' => 'Temu n\'autorise que certains transporteurs. Assurez-vous de fournir uniquement des donn&eacute;es valides.'
    ),
    'orderstatus.forwardershipping' => array(
        'label' => 'Option de transporteur de fret',
        'hint' => 'Temu n\'autorise que certains transporteurs. Assurez-vous de fournir uniquement des donn&eacute;es valides.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress' => array(
        'label' => 'Confirmer l\'exp&eacute;dition et l\'adresse d\'exp&eacute;diteur',
        'help' => 'Confirmez le statut d\'exp&eacute;dition et l\'entrep&ocirc;t ou le lieu depuis lequel le colis sera enl&egrave;v&eacute; pour la livraison finale.'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.city' => array(
        'label' => 'Ville'
    ),
    'orderstatus.shippedaddress.code' => array(
        'label' => 'Code pays'
    ),
    //Do not change translation keys
    'orderstatus.shippedaddress.zip' => array(
        'label' => 'Code postal'
    ),
    'orderstatus.shippedaddress.status' => array(
        'label' => 'Statut de la commande'
    ),
    'orderstatus.carrier' => array(
        'label' => 'Transporteur',
        'help' => 'Transporteur pr&eacute;s&eacute;lectionn&eacute; pour confirmer l\'exp&eacute;dition &agrave; Temu.',
    ),
    'customfield.carrier' => array(
        'label' => 'Transporteur'
    ),
    'return.carrier' => array(
        'label' => 'Option de transporteur de retour',
        'hint' => 'Temu n\'autorise que certains transporteurs. Assurez-vous de fournir uniquement des donn&eacute;es valides.'
    ),
    'return.trackingkey' => array(
        'label' => 'Option de cl&eacute; de suivi de retour',
    ),
    'trackingkey' => array(
        'label' => 'Option d\'envoi de la cl&eacute; de suivi',
    ),
    'customfield.trackingnumber' => array(
        'label' => 'Num&eacute;ro de suivi'
    ),
    'orderstatus.return' => array(
        'label' => 'Confirmer le retour avec',
    ),
));

MLI18n::gi()->add('temu_prepare_form', array(
    'field' => array(
        'variationgroups' => array(
            'label' => 'Cat&eacute;gorie du marketplace<span class="bull">•</span>',
            'hint' => '',
        ),
        'variationgroups.value' => array(
            'label' => 'Cat&eacute;gorie du marketplace :',
        ),
    ),
), false);
